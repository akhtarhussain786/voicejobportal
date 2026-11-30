<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\JWTHandler;
use App\Models\DeviceToken;
use App\Models\ActivityLog;

class DeviceController {
    public function saveFcmToken(Request $request): void {
        $validator = Validator::make($request->all(), [
            'fcm_token'   => 'required|string|min:10',
            'device_type' => 'in:android,ios,web',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $fcmToken = trim((string)$request->input('fcm_token'));
        $deviceType = (string)$request->input('device_type', 'android');

        // Optional authenticated user identification
        $userId = null;
        $bearer = $request->bearerToken();
        if ($bearer) {
            try {
                $decoded = JWTHandler::decodeToken($bearer);
                if (!empty($decoded['sub'])) {
                    $userId = (int)$decoded['sub'];
                }
            } catch (\Throwable) {
                // Token expired or invalid; continue storing device token as anonymous device
            }
        }

        DeviceToken::saveToken($userId, $fcmToken, $deviceType);

        ActivityLog::log($userId, 'register_fcm_token', "FCM Token registered ({$deviceType})", $request->ip(), $request->userAgent());

        Response::success([
            'fcm_token'   => $fcmToken,
            'device_type' => $deviceType,
            'user_id'     => $userId,
            'registered'  => true,
        ], "Device token registered successfully.");
    }
}
