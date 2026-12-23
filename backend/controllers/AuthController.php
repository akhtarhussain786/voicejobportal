<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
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

        $profile = null;
        if ($user['role'] === 'seeker') {
            $profile = SeekerProfile::findByUserId((int)$user['id']);
        } elseif ($user['role'] === 'recruiter') {
            $profile = RecruiterProfile::findByUserId((int)$user['id']);
            if ($profile) unset($profile['id_proof']);
        }

        Response::success([
            'token'       => $token,
            'token_type'  => 'Bearer',
            'expires_in'  => $expiresIn,
            'is_new_user' => $isNewUser,
            'user'        => [
                'id'         => (int)$user['id'],
                'mobile'     => $user['mobile'],
                'email'      => $user['email'] ?? null,
                'name'       => $user['name'] ?? null,
                'role'       => $user['role'],
                'status'     => $user['status'],
                'created_at' => $user['created_at'],
            ],
            'profile'     => $profile,
        ], "OTP verified successfully. Login successful.");
    }

    /**
     * Login using registered mobile number or email + password
     */
    public function login(Request $request): void {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string|max:150',
            'password'   => 'required|string|min:1',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $identifier = trim((string)$request->input('identifier'));
        $password = (string)$request->input('password');
        $ip = $request->ip();

        $user = User::findByEmailOrMobile($identifier);
        if (!$user && preg_match('/^[\d\s\+\-]+$/', $identifier)) {
            $digits = preg_replace('/[^\d]/', '', $identifier);
            if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
                $digits = substr($digits, -10);
            }
            if ($digits !== '') {
                $user = User::findByEmailOrMobile($digits);
            }
        }

        if (!$user) {
            ActivityLog::log(null, 'api_login_failed', "Unknown identifier: {$identifier}", $ip, $request->userAgent());
            Response::error("Invalid mobile number/email or password.", 401);
            return;
        }

        if (empty($user['password'])) {
            Response::error(
                "No password is set for this account. Please log in with OTP or use Forgot Password to set one.",
                400,
                ['code' => 'NO_PASSWORD_SET', 'mobile' => $user['mobile']]
            );
            return;
        }

        if (!password_verify($password, (string)$user['password'])) {
            ActivityLog::log((int)$user['id'], 'api_login_failed', "Wrong password for {$identifier}", $ip, $request->userAgent());
            Response::error("Invalid mobile number/email or password.", 401);
            return;
        }

        if ($user['status'] !== 'active') {
            Response::error("Your account has been {$user['status']}. Please contact support.", 403);
            return;
        }

        $userId = (int)$user['id'];
        $token = JWTHandler::generateUserToken($userId, (string)$user['mobile'], (string)$user['role']);
        $config = require dirname(__DIR__) . '/config/config.php';
        $expiresIn = (int)($config['jwt']['expiry'] ?? 604800);

        $profile = null;
        if ($user['role'] === 'seeker') {
            $profile = SeekerProfile::findByUserId($userId);
        } elseif ($user['role'] === 'recruiter') {
            $profile = RecruiterProfile::findByUserId($userId);
            if ($profile) unset($profile['id_proof']);
        }

        ActivityLog::log($userId, 'api_login_success', "User logged in via password ({$user['role']})", $ip, $request->userAgent());

        Response::success([
            'token'       => $token,
            'token_type'  => 'Bearer',
            'expires_in'  => $expiresIn,
            'is_new_user' => false,
            'user'        => [
                'id'         => $userId,
                'mobile'     => $user['mobile'],
                'email'      => $user['email'] ?? null,
                'name'       => $user['name'] ?? null,
                'role'       => $user['role'],
                'status'     => $user['status'],
                'created_at' => $user['created_at'],
            ],
            'profile'     => $profile,
        ], "Login successful.");
    }

    /**
     * Register a new user and create their profile atomically (duplicate-protected)
     */
    public function register(Request $request): void {
        $role = (string)$request->input('role', 'seeker');
        $rules = [
            'role'     => 'in:seeker,recruiter',
            'name'     => 'required|string|min:2|max:100',
            'mobile'   => 'required|phone',
            'email'    => 'email|max:150',
            'password' => 'required|string|min:6|max:100',
        ];

        if ($role === 'seeker') {
            $rules['city']             = 'required|string|min:2|max:100';
            $rules['skill']            = 'required|string|min:2|max:150';
            $rules['district']         = 'string|max:100';
            $rules['experience_years'] = 'numeric|min:0|max:50';
            $rules['expected_salary']  = 'integer|min:0';
        } elseif ($role === 'recruiter') {
            $rules['company'] = 'required|string|min:2|max:150';
        }

        $validator = Validator::make($request->all(), $rules);
        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $mobile = preg_replace('/[^\d]/', '', (string)$request->input('mobile'));
        $email = trim((string)$request->input('email', ''));
        $name = trim((string)$request->input('name'));
        $password = (string)$request->input('password');
        $ip = $request->ip();

        // Duplicate prevention: check mobile and email against existing users
        if (User::findByMobile($mobile)) {
            Response::error("Your profile already exists. Please log in.", 409, ['code' => 'DUPLICATE_ACCOUNT']);
            return;
        }
        if ($email !== '' && User::findByEmailOrMobile($email)) {
            Response::error("Your profile already exists. Please log in.", 409, ['code' => 'DUPLICATE_ACCOUNT']);
            return;
        }

        Database::beginTransaction();
        try {
            $userId = User::createWithPassword([
                'name'     => $name,
                'email'    => $email !== '' ? $email : null,
                'mobile'   => $mobile,
                'password' => $password,
                'role'     => $role,
                'status'   => 'active',
            ]);

            $profile = null;
            if ($role === 'seeker') {
                $profileData = [
                    'name'             => $name,
                    'mobile'           => $mobile,
                    'city'             => trim((string)$request->input('city')),
                    'district'         => trim((string)$request->input('district', (string)$request->input('city'))),
                    'skill'            => trim((string)$request->input('skill')),
                    'experience_years' => (float)$request->input('experience_years', 0),
                ];
                if ($request->input('expected_salary') !== null && $request->input('expected_salary') !== '') {
                    $profileData['expected_salary'] = (int)$request->input('expected_salary');
                }
                $profile = SeekerProfile::saveProfile($userId, $profileData);
            } elseif ($role === 'recruiter') {
                $profile = RecruiterProfile::saveProfile($userId, [
                    'company'         => trim((string)$request->input('company')),
                    'contact_person'  => $name,
                    'mobile'          => $mobile,
                    'email'           => $email !== '' ? $email : null,
                    'approval_status' => 'pending',
                ]);
                if ($profile) unset($profile['id_proof']);
            }

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        $user = User::findById($userId);
        $token = JWTHandler::generateUserToken($userId, $mobile, $role);
        $config = require dirname(__DIR__) . '/config/config.php';
        $expiresIn = (int)($config['jwt']['expiry'] ?? 604800);

        ActivityLog::log($userId, 'api_register_success', "New {$role} registered: {$mobile}", $ip, $request->userAgent());

        Response::success([
            'token'       => $token,
            'token_type'  => 'Bearer',
            'expires_in'  => $expiresIn,
            'is_new_user' => true,
            'user'        => [
                'id'         => $userId,
                'mobile'     => $user['mobile'],
                'email'      => $user['email'] ?? null,
                'name'       => $user['name'] ?? null,
                'role'       => $user['role'],
                'status'     => $user['status'],
                'created_at' => $user['created_at'],
            ],
            'profile'     => $profile,
        ], "Registration successful.", 201);
    }

    /**
     * Request OTP for password reset using registered mobile or email
     */
    public function forgotPassword(Request $request): void {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string|max:150',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $identifier = trim((string)$request->input('identifier'));
        $user = User::findByEmailOrMobile($identifier);
        if (!$user) {
            Response::error("No account found with this mobile number or email.", 404);
            return;
        }

        $config = require dirname(__DIR__) . '/config/config.php';
        $otpConfig = $config['otp'] ?? [];
        $devMode = (bool)($otpConfig['dev_mode'] ?? true);
        $mockValue = (string)($otpConfig['mock_value'] ?? '123456');
        $expiryMinutes = (int)($otpConfig['expiry_minutes'] ?? 10);

        $mobile = (string)$user['mobile'];
        $otpCode = Otp::generate($mobile, (string)$user['role'], $expiryMinutes, $devMode, $mockValue, $request->ip());

        $smsGateway = SmsService::create();
        $smsGateway->sendOtp($mobile, $otpCode);

        ActivityLog::log((int)$user['id'], 'forgot_password_otp', "Password reset OTP sent to {$mobile}", $request->ip(), $request->userAgent());

        $data = [
            'mobile'             => $mobile,
            'expires_in_minutes' => $expiryMinutes,
        ];
        if ($devMode) {
            $data['dev_otp'] = $otpCode;
        }

        Response::success($data, "Password reset OTP sent to your registered mobile number.");
    }

    /**
     * Verify OTP and set a new password
     */
    public function resetPassword(Request $request): void {
        $validator = Validator::make($request->all(), [
            'identifier'   => 'required|string|max:150',
            'otp'          => 'required|string|min:4|max:10',
            'new_password' => 'required|string|min:6|max:100',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $identifier = trim((string)$request->input('identifier'));
        $otpCode = trim((string)$request->input('otp'));
        $newPassword = (string)$request->input('new_password');

        $user = User::findByEmailOrMobile($identifier);
        if (!$user) {
            Response::error("No account found with this mobile number or email.", 404);
            return;
        }

        $otpRecord = Otp::findValidOtp((string)$user['mobile'], $otpCode);
        if (!$otpRecord) {
            Response::error("Invalid or expired OTP. Please request a new one.", 400);
            return;
        }

        Otp::markVerified((int)$otpRecord['id']);
        User::updatePassword((int)$user['id'], $newPassword);

        ActivityLog::log((int)$user['id'], 'password_reset_success', "Password updated via OTP", $request->ip(), $request->userAgent());

        Response::success(null, "Password reset successfully. Please log in.");
    }
}
