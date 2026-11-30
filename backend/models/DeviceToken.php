<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class DeviceToken {
    public static function saveToken(?int $userId, string $fcmToken, string $deviceType = 'android'): bool {
        $existing = Database::fetchOne("SELECT id FROM device_tokens WHERE fcm_token = :token LIMIT 1", [
            ':token' => $fcmToken,
        ]);

        if ($existing) {
            Database::update('device_tokens', [
                'user_id'     => $userId,
                'device_type' => $deviceType,
            ], 'id = :id', [':id' => $existing['id']]);
            return true;
        }

        Database::insert('device_tokens', [
            'user_id'     => $userId,
            'fcm_token'   => $fcmToken,
            'device_type' => $deviceType,
        ]);

        return true;
    }
}
