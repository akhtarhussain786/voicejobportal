<?php
declare(strict_types=1);

namespace App\Core;

class MockSmsGateway implements SmsGatewayInterface {
    public function sendOtp(string $mobile, string $otp): bool {
        $logMessage = sprintf(
            "[%s] [MOCK SMS GATEWAY] To: %s | OTP: %s | Message: Your Voice Job Portal verification code is %s. Valid for 10 minutes.\n",
            date('Y-m-d H:i:s'),
            $mobile,
            $otp,
            $otp
        );

        $logDir = dirname(__DIR__) . '/uploads/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }

        @file_put_contents($logDir . '/mock_sms.log', $logMessage, FILE_APPEND | LOCK_EX);
        error_log(trim($logMessage));

        return true;
    }

    public function getName(): string {
        return 'mock';
    }
}
