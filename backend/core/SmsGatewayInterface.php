<?php
declare(strict_types=1);

namespace App\Core;

interface SmsGatewayInterface {
    /**
     * Send OTP to a recipient's mobile number
     *
     * @param string $mobile 10-digit mobile number
     * @param string $otp 4-6 digit OTP code
     * @return bool True if successfully sent/queued
     */
    public function sendOtp(string $mobile, string $otp): bool;

    /**
     * Get the name or identifier of the gateway
     */
    public function getName(): string;
}
