<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class SeekerProfile {
    public static function findByUserId(int $userId): ?array {
        $sql = "SELECT sp.*, u.mobile AS user_mobile, u.role, u.status AS user_status 
                FROM seeker_profiles sp
                INNER JOIN users u ON u.id = sp.user_id
                WHERE sp.user_id = :user_id 
                LIMIT 1";

        return Database::fetchOne($sql, [':user_id' => $userId]);
    }

    public static function createDefault(int $userId, string $mobile): int {
        return (int)Database::insert('seeker_profiles', [
            'user_id' => $userId,
            'mobile'  => $mobile,
        ]);
    }

    public static function saveProfile(int $userId, array $data): array {
        $existing = self::findByUserId($userId);

        $allowedFields = [
            'name', 'age', 'gender', 'mobile', 'city', 'district', 'skill',
            'experience_years', 'prev_employer', 'expected_salary',
            'preferred_location', 'availability', 'education',
            'has_vehicle_tools', 'photo'
        ];

        $updateData = [];
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        if ($existing) {
            if (!empty($updateData)) {
                Database::update('seeker_profiles', $updateData, 'user_id = :uid', [':uid' => $userId]);
            }
        } else {
            $updateData['user_id'] = $userId;
            Database::insert('seeker_profiles', $updateData);
        }

        return self::findByUserId($userId) ?: [];
    }

    public static function updatePhoto(int $userId, string $photoFilename): bool {
        $existing = self::findByUserId($userId);
        if (!$existing) {
            Database::insert('seeker_profiles', [
                'user_id' => $userId,
                'photo'   => $photoFilename,
            ]);
            return true;
        }

        return Database::update('seeker_profiles', ['photo' => $photoFilename], 'user_id = :uid', [':uid' => $userId]) >= 0;
    }
}
