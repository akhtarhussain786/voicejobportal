<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\RateLimiter;
use App\Core\SmsService;
use App\Core\JWTHandler;
use App\Models\User;
use App\Models\Otp;
use App\Models\SeekerProfile;
use App\Models\RecruiterProfile;
use App\Models\ActivityLog;

class AuthController {
    public function sendOtp(Request $request): void {
        $validator = Validator::make($request->all(), [
            'mobile' => 'required|phone',
            'role'   => 'in:seeker,recruiter,admin,subadmin',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $mobile = preg_replace('/[^\d]/', '', (string)$request->input('mobile'));
        $role = (string)$request->input('role', 'seeker');
        $ip = $request->ip();

        $config = require dirname(__DIR__) . '/config/config.php';
        $otpConfig = $config['otp'] ?? [];

        // Check Rate Limiting
        $rateLimiter = new RateLimiter();
        $rateKey = "otp:{$mobile}";
        $maxAttempts = (int)($otpConfig['rate_limit_max'] ?? 5);
        $window = (int)($otpConfig['rate_limit_window'] ?? 600);

        if ($rateLimiter->tooManyAttempts($rateKey, $maxAttempts, $window)) {
            $wait = $rateLimiter->availableIn($rateKey);
            Response::error("Too many OTP requests. Please wait {$wait} seconds before trying again.", 429, [
                'retry_after_seconds' => $wait,
            ]);
            return;
        }

        $rateLimiter->hit($rateKey, $window);

        // Generate and record OTP
        $devMode = (bool)($otpConfig['dev_mode'] ?? true);
        $mockValue = (string)($otpConfig['mock_value'] ?? '123456');
        $expiryMinutes = (int)($otpConfig['expiry_minutes'] ?? 10);

        $otpCode = Otp::generate($mobile, $role, $expiryMinutes, $devMode, $mockValue, $ip);

        // Send OTP via Pluggable SMS Gateway
        $smsGateway = SmsService::create();
        $smsSent = $smsGateway->sendOtp($mobile, $otpCode);

        // Audit Log
        ActivityLog::log(null, 'send_otp', "OTP sent to {$mobile} via {$smsGateway->getName()}", $ip, $request->userAgent());

        $responseData = [
            'mobile'             => $mobile,
            'role'               => $role,
            'expires_in_minutes' => $expiryMinutes,
            'gateway'            => $smsGateway->getName(),
        ];

        // In dev mode, return OTP for easy testing
        if ($devMode) {
            $responseData['dev_otp'] = $otpCode;
        }

        Response::success($responseData, "OTP sent successfully.");
    }

    public function verifyOtp(Request $request): void {
        $validator = Validator::make($request->all(), [
            'mobile' => 'required|phone',
            'otp'    => 'required|string|min:4|max:10',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $mobile = preg_replace('/[^\d]/', '', (string)$request->input('mobile'));
        $otpCode = trim((string)$request->input('otp'));
        $ip = $request->ip();

        // Check OTP in database
        $otpRecord = Otp::findValidOtp($mobile, $otpCode);
        if (!$otpRecord) {
            ActivityLog::log(null, 'verify_otp_failed', "Invalid or expired OTP for {$mobile}", $ip, $request->userAgent());
            Response::error("Invalid or expired OTP. Please request a new one.", 400);
            return;
        }

        // Mark OTP verified
        Otp::markVerified((int)$otpRecord['id']);

        // Find or create User
        $user = User::findByMobile($mobile);
        $isNewUser = false;

        if (!$user) {
            $isNewUser = true;
            $role = $otpRecord['role'] ?? 'seeker';
            $userId = User::create($mobile, $role, 'active');
            $user = User::findById($userId);

            if ($role === 'seeker') {
                SeekerProfile::createDefault($userId, $mobile);
            } elseif ($role === 'recruiter') {
                RecruiterProfile::saveProfile($userId, [
                    'company'        => 'Company Pending Verification',
                    'contact_person' => 'Recruiter',
                    'mobile'         => $mobile,
                ]);
            }
        }

        if ($user['status'] !== 'active') {
            Response::error("Your account has been {$user['status']}. Please contact support.", 403);
            return;
        }

        // Generate JWT Bearer Token
        $token = JWTHandler::generateUserToken((int)$user['id'], (string)$user['mobile'], (string)$user['role']);
        $config = require dirname(__DIR__) . '/config/config.php';
        $expiresIn = (int)($config['jwt']['expiry'] ?? 604800);

        // Reset Rate Limiter for this mobile
        $rateLimiter = new RateLimiter();
        $rateLimiter->clear("otp:{$mobile}");

        // Audit Log
        ActivityLog::log((int)$user['id'], 'verify_otp_success', "User logged in with mobile {$mobile}", $ip, $request->userAgent());

        Response::success([
            'token'       => $token,
            'token_type'  => 'Bearer',
            'expires_in'  => $expiresIn,
            'is_new_user' => $isNewUser,
            'user'        => [
                'id'         => (int)$user['id'],
                'mobile'     => $user['mobile'],
                'role'       => $user['role'],
                'status'     => $user['status'],
                'created_at' => $user['created_at'],
            ],
        ], "OTP verified successfully. Login successful.");
    }
}
