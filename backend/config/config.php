<?php
declare(strict_types=1);

/**
 * Voice-First Job Portal - Core Configuration
 * Compatible with cPanel Shared Hosting & PHP 8.x
 */

// Load .env file if exists in backend/ or root
if (!function_exists('loadEnvFile')) {
    function loadEnvFile(string $filePath): void {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                $name = trim($parts[0]);
                $value = trim($parts[1]);

                // Strip quotes if any
                if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                    (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                    $value = substr($value, 1, -1);
                }

                if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                    putenv("{$name}={$value}");
                    $_ENV[$name] = $value;
                    $_SERVER[$name] = $value;
                }
            }
        }
    }
}

// Check backend/.env first, then root .env
$envBackend = dirname(__DIR__) . '/.env';
$envRoot = dirname(__DIR__, 2) . '/.env';
if (file_exists($envBackend)) {
    loadEnvFile($envBackend);
} elseif (file_exists($envRoot)) {
    loadEnvFile($envRoot);
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($val === false || $val === null) {
            return $default;
        }
        $lower = strtolower((string)$val);
        return match ($lower) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $val,
        };
    }
}

// Production hard-guards: in production, debug output and OTP dev-mode are
// forced OFF regardless of the .env values, so a stale flag can never expose
// error traces or turn the OTP check into a constant "123456" bypass.
$appEnv = (string)env('APP_ENV', 'development');
$isProduction = in_array(strtolower($appEnv), ['production', 'prod'], true);

return [
    'app' => [
        'name' => (string)env('APP_NAME', 'Voice Job Portal'),
        'env' => $appEnv,
        'debug' => !$isProduction && (bool)env('APP_DEBUG', true),
        'url' => rtrim((string)env('APP_URL', 'http://localhost/backend'), '/'),
        'base_path' => (string)env('API_BASE_PATH', '/backend/api/v1'),
        'upload_dir' => dirname(__DIR__) . '/' . trim((string)env('UPLOAD_SEEKER_DIR', 'uploads/seekers/'), '/'),
        'upload_url_prefix' => (string)env('APP_URL', 'http://localhost/backend') . '/uploads/seekers/',
    ],

    'db' => [
        'driver' => (string)env('DB_DRIVER', 'mysql'),
        'host' => (string)env('DB_HOST', '127.0.0.1'),
        'port' => (int)env('DB_PORT', 3306),
        'database' => (string)env('DB_NAME', 'voicejobportal'),
        'username' => (string)env('DB_USER', 'root'),
        'password' => (string)env('DB_PASS', ''),
        'charset' => (string)env('DB_CHARSET', 'utf8mb4'),
        'collation' => 'utf8mb4_unicode_ci',
    ],

    'jwt' => [
        'secret' => (string)env('JWT_SECRET', 'VoiceJobPortalStage1SuperSecretKey2026ChangeInProduction!'),
        'algorithm' => (string)env('JWT_ALGORITHM', 'HS256'),
        'expiry' => (int)env('JWT_EXPIRY_SECONDS', 604800), // 7 days
        'issuer' => (string)env('JWT_ISSUER', 'voicejobportal.in'),
    ],

    'sms' => [
        'gateway' => (string)env('SMS_GATEWAY', 'mock'),
        'fast2sms_api_key' => (string)env('FAST2SMS_API_KEY', ''),
        'twilio_sid' => (string)env('TWILIO_SID', ''),
        'twilio_token' => (string)env('TWILIO_TOKEN', ''),
        'twilio_from' => (string)env('TWILIO_FROM', ''),
    ],

    'otp' => [
        'dev_mode' => !$isProduction && (bool)env('OTP_DEV_MODE', true),
        'mock_value' => (string)env('OTP_MOCK_VALUE', '123456'),
        'expiry_minutes' => (int)env('OTP_EXPIRY_MINUTES', 10),
        'rate_limit_max' => (int)env('OTP_RATE_LIMIT_MAX_ATTEMPTS', 5),
        'rate_limit_window' => (int)env('OTP_RATE_LIMIT_WINDOW_SECONDS', 600), // 10 mins
    ],

    'push' => [
        // Firebase Cloud Messaging (HTTP v1). Leave blank to disable push
        // dispatch (in-app notifications still work). Provide the Firebase
        // project id and the absolute path to a service-account JSON file.
        'fcm_project_id' => (string)env('FCM_PROJECT_ID', ''),
        'fcm_credentials' => (string)env('FCM_CREDENTIALS_PATH', ''),
    ],

    'upload' => [
        'max_bytes' => (int)env('UPLOAD_MAX_BYTES', 5242880), // 5MB
        'allowed_mimes' => explode(',', (string)env('UPLOAD_ALLOWED_MIME', 'image/jpeg,image/png,image/webp,image/jpg')),
        'allowed_exts' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    'cors' => [
        'origins' => (string)env('CORS_ALLOWED_ORIGINS', '*'),
        'methods' => (string)env('CORS_ALLOWED_METHODS', 'GET,POST,PUT,DELETE,OPTIONS'),
        'headers' => (string)env('CORS_ALLOWED_HEADERS', 'Content-Type,Authorization,X-Requested-With'),
    ],
];
