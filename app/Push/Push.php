<?php

namespace App\Push;

use App\Models\PushDevice;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * F-06: Firebase Cloud Messaging (HTTP v1), signed with the service-account key. No SDK needed.
 * Does nothing when FIREBASE_CREDENTIALS is empty or missing (tests, local dev without Firebase).
 */
class Push
{
    /**
     * A visible notification on every phone. Returns how many devices accepted it.
     *
     * @param  array<string, scalar>  $data
     */
    public static function notify(string $title, ?string $body = null, array $data = []): int
    {
        return self::send(['notification' => array_filter(['title' => $title, 'body' => $body]), 'data' => $data]);
    }

    /** Silent "something changed, pull now" for the other devices (F-12 push wake-up). */
    public static function sync(): int
    {
        return self::send(['data' => ['type' => 'sync']]);
    }

    /** Fire-and-forget after the HTTP response, so a slow FCM never delays the app. */
    public static function syncLater(): void
    {
        if (self::credentials() !== null) {
            dispatch(fn () => self::sync())->afterResponse();
        }
    }

    /** @param array{notification?: array<string, string>, data?: array<string, mixed>} $message */
    private static function send(array $message): int
    {
        $credentials = self::credentials();
        if ($credentials === null) {
            return 0;
        }

        $sent = 0;
        foreach (PushDevice::pluck('token') as $token) {
            try {
                $response = Http::withToken(self::accessToken($credentials))
                    ->timeout(10)
                    ->post("https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send", [
                        'message' => [
                            'token' => $token,
                            ...array_filter(['notification' => $message['notification'] ?? null]),
                            'data' => array_map('strval', $message['data'] ?? []) ?: (object) [],
                            'android' => ['priority' => 'high', 'notification' => isset($message['notification']) ? ['channel_id' => 'reminders'] : null],
                        ],
                    ]);

                if ($response->successful()) {
                    $sent++;
                } elseif (self::isDeadToken($response)) {
                    PushDevice::where('token', $token)->delete(); // uninstalled or token rotated
                } else {
                    report(new RuntimeException("FCM {$response->status()}: {$response->body()}"));
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $sent;
    }

    private static function isDeadToken(Response $response): bool
    {
        return $response->status() === 404
            || str_contains($response->body(), 'UNREGISTERED')
            || ($response->status() === 400 && str_contains($response->body(), 'registration token'));
    }

    /** @return array{project_id: string, client_email: string, private_key: string, token_uri: string}|null */
    private static function credentials(): ?array
    {
        $path = (string) config('lifeos.firebase_credentials');
        if ($path === '' || ! is_file($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (! is_array($json) || ! isset($json['project_id'], $json['client_email'], $json['private_key'])) {
            return null;
        }

        return [
            'project_id' => (string) $json['project_id'],
            'client_email' => (string) $json['client_email'],
            'private_key' => (string) $json['private_key'],
            'token_uri' => (string) ($json['token_uri'] ?? 'https://oauth2.googleapis.com/token'),
        ];
    }

    /** @param array{client_email: string, private_key: string, token_uri: string} $credentials */
    private static function accessToken(array $credentials): string
    {
        return Cache::remember('fcm-access-token', now()->addMinutes(50), function () use ($credentials) {
            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $now = time();
            $unsigned = $b64((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64((string) json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $credentials['token_uri'],
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            if (! openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Could not sign the Firebase token; check the service-account key.');
            }

            return (string) Http::asForm()->post($credentials['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.$b64($signature),
            ])->throw()->json('access_token');
        });
    }
}
