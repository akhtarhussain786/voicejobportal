<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Setting {
    public static function get(string $key, mixed $default = null): mixed {
        try {
            $sql = "SELECT setting_value FROM system_settings WHERE setting_key = :k LIMIT 1";
            $val = Database::fetchColumn($sql, [':k' => $key]);
            return ($val !== false && $val !== null) ? $val : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function set(string $key, mixed $value, ?string $description = null): void {
        $existing = Database::fetchOne("SELECT setting_key FROM system_settings WHERE setting_key = :k LIMIT 1", [':k' => $key]);
        if ($existing) {
            Database::update('system_settings', ['setting_value' => (string)$value], 'setting_key = :k', [':k' => $key]);
        } else {
            Database::insert('system_settings', [
                'setting_key'   => $key,
                'setting_value' => (string)$value,
                'description'   => $description,
            ]);
        }
    }

    public static function isJobApprovalRequired(): bool {
        return (string)self::get('job_approval_required', '0') === '1';
    }
}
