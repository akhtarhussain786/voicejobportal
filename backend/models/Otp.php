<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Otp {
    public static function generate(
        string $mobile,
        string $role = 'seeker',
        int $expiryMinutes = 10,
        bool $devMode = false,
        string $mockValue = '123456',
        ?string $ip = null
    ): string {
        $code = $devMode ? $mockValue : (string)random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryMinutes * 60));

        Database::insert('otps', [
            'mobile'      => $mobile,
            'otp_code'    => $code,
            'role'        => $role,
            'expires_at'  => $expiresAt,
            'is_verified' => 0,
            'ip_address'  => $ip,
        ]);

        return $code;
    }

    public static function findValidOtp(string $mobile, string $otpCode): ?array {
        $now = date('Y-m-d H:i:s');
        $sql = "SELECT id, mobile, otp_code, role, expires_at, is_verified, created_at 
                FROM otps 
                WHERE mobile = :mobile 
                  AND otp_code = :otp_code 
                  AND is_verified = 0 
                  AND expires_at >= :now 
                ORDER BY id DESC 
                LIMIT 1";

        return Database::fetchOne($sql, [
            ':mobile'   => $mobile,
            ':otp_code' => $otpCode,
            ':now'      => $now,
        ]);
    }

    public static function markVerified(int $id): bool {
        return Database::update('otps', ['is_verified' => 1], 'id = :id', [':id' => $id]) > 0;
    }
}
