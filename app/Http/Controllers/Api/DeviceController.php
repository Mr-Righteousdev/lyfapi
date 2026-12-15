<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushDevice;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** F-06: the phone registers its FCM token after sign-in (and whenever Firebase rotates it). */
class DeviceController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['nullable', 'in:android,ios'],
        ]);

        PushDevice::updateOrCreate(['token' => $data['token']], ['platform' => $data['platform'] ?? 'android', 'last_seen_at' => now()]);

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        PushDevice::where('token', $request->validate(['token' => ['required', 'string']])['token'])->delete();

        return response()->noContent();
    }
}
