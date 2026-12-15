<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** H-03 / H-04: export, renames and token rotation. */
class AccountController extends Controller
{
    /** @return array<string, mixed> */
    public function export(): array
    {
        $data = ['exported_at' => now()->toJSON()];

        foreach (config('lifeos.sync_models') as $class) {
            /** @var Model $model */
            $model = new $class;
            $data[$model->getTable()] = $class::query()->get();
        }

        return $data;
    }

    public function transactionsCsv(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['date', 'type', 'amount', 'account', 'category', 'note', 'source']);

            Transaction::with('account', 'category')->orderBy('occurred_at')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $t) {
                    /** @var Transaction $t */
                    fputcsv($out, [$t->occurred_at->format('Y-m-d H:i'), $t->type, $t->amount, $t->account?->name, $t->category?->name, $t->note, $t->source]);
                }
            });
            fclose($out);
        }, 'transactions-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** @return array<string, mixed> */
    public function rename(Request $request): array
    {
        $data = $request->validate([
            'app_name' => ['sometimes', 'string', 'max:40'],
            'assistant_name' => ['sometimes', 'string', 'max:40'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put("lifeos.{$key}", $value);
        }

        return ['app_name' => app_setting('app_name'), 'assistant_name' => app_setting('assistant_name')];
    }

    /**
     * Swap the calling device's token for a fresh one.
     *
     * @return array{token: string}
     */
    public function rotateToken(Request $request): array
    {
        $current = $request->user()->currentAccessToken();
        $token = $request->user()->createToken($current->name)->plainTextToken;
        $current->delete();

        return ['token' => $token];
    }
}
