<?php

use App\Models\PushDevice;
use App\Models\User;
use App\Push\Push;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $key = openssl_pkey_new(['private_key_bits' => 2048]);
    openssl_pkey_export($key, $pem);
    $path = tempnam(sys_get_temp_dir(), 'fcm');
    file_put_contents($path, json_encode([
        'project_id' => 'lifeos-test',
        'client_email' => 'push@lifeos-test.iam.gserviceaccount.com',
        'private_key' => $pem,
        'token_uri' => 'https://oauth2.googleapis.com/token',
    ]));
    config(['lifeos.firebase_credentials' => $path]);
    $this->publicKey = openssl_pkey_get_details($key)['key'];
});

it('registers devices and pushes to them with a signed service-account token', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/api/devices', ['token' => 'phone-1', 'platform' => 'android'])->assertNoContent();
    $this->postJson('/api/devices', ['token' => 'phone-1'])->assertNoContent(); // idempotent

    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test']),
        'fcm.googleapis.com/*' => Http::response(['name' => 'projects/lifeos-test/messages/1']),
    ]);

    $this->artisan('push:test', ['message' => 'Hello'])->expectsOutputToContain('Sent to 1 device')->assertSuccessful();

    Http::assertSent(function (Request $request) {
        if (! str_contains($request->url(), 'oauth2')) {
            return false;
        }
        [$head, $claims, $sig] = explode('.', $request['assertion']);
        $decode = fn ($s) => base64_decode(strtr($s, '-_', '+/'));

        return json_decode($decode($claims), true)['scope'] === 'https://www.googleapis.com/auth/firebase.messaging'
            && openssl_verify("$head.$claims", $decode($sig), $this->publicKey, OPENSSL_ALGO_SHA256) === 1;
    });
    Http::assertSent(fn (Request $request) => $request->url() === 'https://fcm.googleapis.com/v1/projects/lifeos-test/messages:send'
        && $request->hasHeader('Authorization', 'Bearer ya29.test')
        && $request['message']['token'] === 'phone-1'
        && $request['message']['notification']['body'] === 'Hello');
});

it('drops tokens FCM says are gone, and does nothing without credentials', function () {
    PushDevice::create(['token' => 'old-phone']);
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 't']),
        'fcm.googleapis.com/*' => Http::response(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404),
    ]);

    expect(Push::sync())->toBe(0)->and(PushDevice::count())->toBe(0);

    config(['lifeos.firebase_credentials' => '']);
    PushDevice::create(['token' => 'phone']);
    expect(Push::sync())->toBe(0);
});
