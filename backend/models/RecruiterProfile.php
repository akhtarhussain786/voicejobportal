<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class RecruiterProfile {
    public static function findByUserId(int $userId): ?array {
        $sql = "SELECT rp.*, u.mobile AS user_mobile, u.role, u.status AS user_status 
                FROM recruiter_profiles rp
                INNER JOIN users u ON u.id = rp.user_id
                WHERE rp.user_id = :user_id 
                LIMIT 1";

        return Database::fetchOne($sql, [':user_id' => $userId]);
    }

    public static function saveProfile(int $userId, array $data): array {
        $existing = self::findByUserId($userId);

        $allowedFields = ['company', 'contact_person', 'mobile', 'email', 'id_proof', 'approval_status'];
        $saveData = [];
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $saveData[$field] = $data[$field];
            }
        }

        if ($existing) {
            if (!empty($saveData)) {
                Database::update('recruiter_profiles', $saveData, 'user_id = :uid', [':uid' => $userId]);
            }
        } else {
            $saveData['user_id'] = $userId;
            Database::insert('recruiter_profiles', $saveData);
        }

        return self::findByUserId($userId) ?: [];
    }
}
