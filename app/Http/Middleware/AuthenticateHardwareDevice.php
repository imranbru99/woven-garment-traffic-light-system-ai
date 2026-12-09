<?php

namespace App\Http\Middleware;

use App\Models\HardwareDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateHardwareDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?? $request->header('X-Device-Token');
        $deviceUid = $request->header('X-Device-Uid') ?? $request->input('device_uid');

        if (empty($token) || empty($deviceUid)) {
            return response()->json(['message' => 'Missing hardware credentials.'], 401);
        }

        $device = HardwareDevice::withoutGlobalScopes()
            ->where('device_uid', $deviceUid)
            ->first();

        if (! $device || ! $device->matchesToken($token)) {
            return response()->json(['message' => 'Invalid hardware credentials.'], 401);
        }

        $request->attributes->set('hardware_device', $device);

        return $next($request);
    }
}
