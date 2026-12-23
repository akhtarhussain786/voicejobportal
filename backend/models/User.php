<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class User {
    public static function findById(int $id): ?array {
        $sql = "SELECT id, mobile, email, name, role, status, created_at, updated_at FROM users WHERE id = :id LIMIT 1";
        return Database::fetchOne($sql, [':id' => $id]);
    }

    public static function findByMobile(string $mobile): ?array {
        $sql = "SELECT id, mobile, email, name, role, status, created_at, updated_at FROM users WHERE mobile = :mobile LIMIT 1";
        return Database::fetchOne($sql, [':mobile' => $mobile]);
    }

    public static function findByEmailOrMobile(string $identifier): ?array {
        $sql = "SELECT id, mobile, email, name, password, role, status, created_at, updated_at 
                FROM users 
                WHERE (email = :id1 OR mobile = :id2) 
                LIMIT 1";
        return Database::fetchOne($sql, [
            ':id1' => $identifier,
            ':id2' => $identifier,
        ]);
    }

    public static function create(string $mobile, string $role = 'seeker', string $status = 'active'): int {
        return (int)Database::insert('users', [
            'mobile' => $mobile,
            'role'   => $role,
            'status' => $status,
        ]);
    }

    public static function createWithPassword(array $data): int {
        $insertData = [
            'name'     => $data['name'] ?? null,
            'email'    => !empty($data['email']) ? $data['email'] : null,
            'mobile'   => $data['mobile'],
            'password' => !empty($data['password']) ? password_hash($data['password'], PASSWORD_BCRYPT) : null,
            'role'     => $data['role'] ?? 'seeker',
            'status'   => $data['status'] ?? 'active',
        ];
        return (int)Database::insert('users', $insertData);
    }

    public static function createAdminOrSubadmin(array $data): int {
        $insertData = [
            'name'     => $data['name'] ?? null,
            'email'    => $data['email'] ?? null,
            'mobile'   => $data['mobile'],
            'password' => !empty($data['password']) ? password_hash($data['password'], PASSWORD_BCRYPT) : null,
            'role'     => $data['role'] ?? 'subadmin',
            'status'   => $data['status'] ?? 'active',
        ];
        return (int)Database::insert('users', $insertData);
    }

    public static function updateStatus(int $id, string $status): int {
        return Database::update('users', ['status' => $status], 'id = :id', [':id' => $id]);
    }

    public static function updateAdmin(int $id, array $data): int {
        $update = [];
        if (isset($data['name'])) $update['name'] = $data['name'];
        if (isset($data['email'])) $update['email'] = $data['email'];
        if (isset($data['mobile'])) $update['mobile'] = $data['mobile'];
        if (isset($data['status'])) $update['status'] = $data['status'];
        if (!empty($data['password'])) {
            $update['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        if (empty($update)) {
            return 0;
        }

        return Database::update('users', $update, 'id = :id', [':id' => $id]);
    }

    public static function delete(int $id): bool {
        $stmt = Database::run("DELETE FROM users WHERE id = :id", [':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public static function listSubadmins(): array {
        $sql = "SELECT id, name, email, mobile, role, status, created_at, updated_at 
                FROM users 
                WHERE role = 'subadmin' 
                ORDER BY created_at DESC";
        $subadmins = Database::fetchAll($sql);

        foreach ($subadmins as &$sub) {
            $sub['permissions'] = self::getPermissions((int)$sub['id']);
        }

        return $subadmins;
    }

    public static function getPermissions(int $userId): array {
        $sql = "SELECT permission FROM admin_permissions WHERE user_id = :uid";
        $rows = Database::fetchAll($sql, [':uid' => $userId]);
        return array_column($rows, 'permission');
    }

    public static function syncPermissions(int $userId, array $permissions): void {
        Database::run("DELETE FROM admin_permissions WHERE user_id = :uid", [':uid' => $userId]);
        foreach ($permissions as $perm) {
            $perm = trim($perm);
            if ($perm !== '') {
                Database::insert('admin_permissions', [
                    'user_id'    => $userId,
                    'permission' => $perm,
                ]);
            }
        }
    }

    public static function createRecruiter(array $data): int {
        $insertData = [
            'name'     => $data['contact_person'] ?? $data['name'] ?? null,
            'email'    => $data['email'] ?? null,
            'mobile'   => $data['mobile'],
            'password' => !empty($data['password']) ? password_hash($data['password'], PASSWORD_BCRYPT) : null,
            'role'     => 'recruiter',
            'status'   => $data['status'] ?? 'pending',
        ];
        return (int)Database::insert('users', $insertData);
    }

    public static function updatePassword(int $id, string $newPassword): bool {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $res = Database::update('users', ['password' => $hash], 'id = :id', [':id' => $id]);
        return $res > 0;
    }
}
