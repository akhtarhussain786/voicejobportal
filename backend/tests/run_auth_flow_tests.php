<?php
declare(strict_types=1);

/**
 * Auth Flow Verification Suite:
 * Tests Register, Duplicate Prevention, Password Login, OTP Login, Forgot/Reset Password.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Controllers\AuthController;

echo "=================================================================\n";
echo "   AUTH FLOW & DUPLICATE PREVENTION TEST SUITE\n";
echo "=================================================================\n";

Response::$exitOnResponse = false;

Database::setConfig(['driver' => 'sqlite', 'database' => ':memory:']);
$pdo = Database::getInstance();

$pdo->exec("
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    mobile TEXT NOT NULL UNIQUE,
    email TEXT DEFAULT NULL UNIQUE,
    name TEXT DEFAULT NULL,
    password TEXT DEFAULT NULL,
    role TEXT NOT NULL DEFAULT 'seeker',
    status TEXT NOT NULL DEFAULT 'active',
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE seeker_profiles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE,
    name TEXT DEFAULT NULL,
    age INTEGER DEFAULT NULL,
    gender TEXT DEFAULT NULL,
    mobile TEXT DEFAULT NULL,
    city TEXT DEFAULT NULL,
    district TEXT DEFAULT NULL,
    skill TEXT DEFAULT NULL,
    experience_years REAL DEFAULT 0.0,
    prev_employer TEXT DEFAULT NULL,
    expected_salary INTEGER DEFAULT NULL,
    preferred_location TEXT DEFAULT NULL,
    availability TEXT DEFAULT 'immediate',
    education TEXT DEFAULT NULL,
    has_vehicle_tools TEXT DEFAULT NULL,
    photo TEXT DEFAULT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE recruiter_profiles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE,
    company TEXT NOT NULL,
    contact_person TEXT NOT NULL,
    mobile TEXT NOT NULL,
    email TEXT DEFAULT NULL,
    id_proof TEXT DEFAULT NULL,
    approval_status TEXT NOT NULL DEFAULT 'pending',
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE otps (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    mobile TEXT NOT NULL,
    otp_code TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'seeker',
    expires_at TEXT NOT NULL,
    is_verified INTEGER NOT NULL DEFAULT 0,
    ip_address TEXT DEFAULT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE activity_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER DEFAULT NULL,
    action TEXT NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address TEXT DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
");

// Seed an existing password user and an existing OTP-only user
$pwdHash = password_hash('Secret@123', PASSWORD_BCRYPT);
$pdo->exec("INSERT INTO users (id, mobile, email, name, password, role, status) VALUES
    (10, '9123456780', 'amit@example.com', 'Amit Kumar', '{$pwdHash}', 'seeker', 'active'),
    (11, '9876543210', 'ramesh@biharlogistics.in', 'Ramesh Sharma', '{$pwdHash}', 'recruiter', 'active'),
    (12, '8676875336', NULL, NULL, NULL, 'seeker', 'active')
");
$pdo->exec("INSERT INTO seeker_profiles (user_id, name, mobile, city, skill) VALUES
    (10, 'Amit Kumar', '9123456780', 'Patna', 'Driver'),
    (12, 'Jaffer', '8676875336', 'Patna', 'Driver')
");
$pdo->exec("INSERT INTO recruiter_profiles (user_id, company, contact_person, mobile, email, approval_status) VALUES
    (11, 'Bihar Logistics', 'Ramesh Sharma', '9876543210', 'ramesh@biharlogistics.in', 'approved')
");

$router = new Router('/api/v1');
$router->post('/auth/login', [AuthController::class, 'login']);
$router->post('/auth/register', [AuthController::class, 'register']);
$router->post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
$router->post('/auth/reset-password', [AuthController::class, 'resetPassword']);

$passed = 0;
$failed = 0;

function invokeAuth(Router $router, string $uri, array $body): array {
    ob_start();
    try {
        $req = Request::createMock('POST', $uri, $body, [], []);
        $router->dispatch($req);
    } catch (\Throwable $e) {
        \App\Core\ErrorHandler::handleException($e);
    }
    ob_get_clean();
    return ['code' => Response::$lastStatusCode, 'body' => Response::$lastResponse];
}

function assertCheck(string $label, bool $cond): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
}

// 1. Existing seeker login with mobile + password
$res = invokeAuth($router, '/api/v1/auth/login', [
    'identifier' => '9123456780',
    'password'   => 'Secret@123',
]);
assertCheck('Existing seeker logs in with mobile + password (200)', $res['code'] === 200 && ($res['body']['status'] ?? '') === 'success');
assertCheck('Existing seeker profile fetched automatically', ($res['body']['data']['profile']['name'] ?? '') === 'Amit Kumar');
assertCheck('Existing user ID preserved (10)', (int)($res['body']['data']['user']['id'] ?? 0) === 10);

// 2. Existing recruiter login with email + password
$res = invokeAuth($router, '/api/v1/auth/login', [
    'identifier' => 'ramesh@biharlogistics.in',
    'password'   => 'Secret@123',
]);
assertCheck('Existing recruiter logs in with email + password (200)', $res['code'] === 200 && ($res['body']['data']['user']['role'] ?? '') === 'recruiter');

// 3. Wrong password rejected
$res = invokeAuth($router, '/api/v1/auth/login', [
    'identifier' => '9123456780',
    'password'   => 'WrongPass',
]);
assertCheck('Wrong password rejected (401)', $res['code'] === 401);

// 4. Existing OTP-only user without password gets NO_PASSWORD_SET
$res = invokeAuth($router, '/api/v1/auth/login', [
    'identifier' => '8676875336',
    'password'   => 'anything',
]);
assertCheck('OTP-only user without password gets helpful NO_PASSWORD_SET (400)', $res['code'] === 400 && ($res['body']['data']['code'] ?? '') === 'NO_PASSWORD_SET');

// 5. Duplicate mobile registration blocked
$res = invokeAuth($router, '/api/v1/auth/register', [
    'role'     => 'seeker',
    'name'     => 'Duplicate Amit',
    'mobile'   => '9123456780',
    'password' => 'Pass@123',
    'city'     => 'Patna',
    'skill'    => 'Driver',
]);
assertCheck('Duplicate mobile blocked (409)', $res['code'] === 409 && ($res['body']['message'] ?? '') === 'Your profile already exists. Please log in.');

// 6. Duplicate email registration blocked
$res = invokeAuth($router, '/api/v1/auth/register', [
    'role'     => 'seeker',
    'name'     => 'Duplicate Email',
    'mobile'   => '9911223344',
    'email'    => 'amit@example.com',
    'password' => 'Pass@123',
    'city'     => 'Patna',
    'skill'    => 'Driver',
]);
assertCheck('Duplicate email blocked (409)', $res['code'] === 409 && ($res['body']['message'] ?? '') === 'Your profile already exists. Please log in.');

// 7. New user registration succeeds and returns token + profile
$res = invokeAuth($router, '/api/v1/auth/register', [
    'role'            => 'seeker',
    'name'            => 'Sunil Verma',
    'mobile'          => '9988776655',
    'email'           => 'sunil@example.com',
    'password'        => 'Sunil@123',
    'city'            => 'Gaya',
    'skill'           => 'Electrician',
    'experience_years'=> 3,
    'expected_salary' => 16000,
]);
assertCheck('New user registration succeeds (201)', $res['code'] === 201 && !empty($res['body']['data']['token']));
assertCheck('New user profile returned immediately', ($res['body']['data']['profile']['name'] ?? '') === 'Sunil Verma' && ($res['body']['data']['profile']['city'] ?? '') === 'Gaya');

// 8. Newly registered user can log in with password
$res = invokeAuth($router, '/api/v1/auth/login', [
    'identifier' => 'sunil@example.com',
    'password'   => 'Sunil@123',
]);
assertCheck('Newly registered user logs in with email + password (200)', $res['code'] === 200 && ($res['body']['data']['profile']['skill'] ?? '') === 'Electrician');

// 9. Forgot Password & Reset Password for OTP-only user (8676875336)
$res = invokeAuth($router, '/api/v1/auth/forgot-password', [
    'identifier' => '8676875336',
]);
assertCheck('Forgot password sends OTP (200)', $res['code'] === 200 && !empty($res['body']['data']['dev_otp']));

$res = invokeAuth($router, '/api/v1/auth/reset-password', [
    'identifier'   => '8676875336',
    'otp'          => '123456',
    'new_password' => 'Jaffer@123',
]);
assertCheck('Reset password succeeds (200)', $res['code'] === 200);

$res = invokeAuth($router, '/api/v1/auth/login', [
    'identifier' => '8676875336',
    'password'   => 'Jaffer@123',
]);
assertCheck('Existing user logs in with newly set password & keeps Jaffer profile (200)', $res['code'] === 200 && ($res['body']['data']['profile']['name'] ?? '') === 'Jaffer');

echo "=================================================================\n";
echo "   AUTH FLOW SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "=================================================================\n";
exit($failed > 0 ? 1 : 0);
