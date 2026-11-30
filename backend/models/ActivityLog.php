<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class ActivityLog {
    public static function log(
        ?int $userId,
        string $action,
        ?string $details = null,
        ?string $ip = null,
        ?string $userAgent = null
    ): void {
        try {
            Database::insert('activity_logs', [
                'user_id'    => $userId,
                'action'     => $action,
                'details'    => $details,
                'ip_address' => $ip,
                'user_agent' => $userAgent ? substr($userAgent, 0, 255) : null,
            ]);
        } catch (\Throwable $e) {
            // Logging failure should never break user requests
            error_log("Failed to write activity log: " . $e->getMessage());
        }
    }
}
