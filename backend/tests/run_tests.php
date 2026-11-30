<?php
declare(strict_types=1);

/**
 * Voice-First Job Portal - Comprehensive Automated Test Suite
 * Tests every endpoint, validates security rules, and displays sample responses.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\SeekerController;
use App\Controllers\JobController;
use App\Controllers\MetaController;
use App\Controllers\DeviceController;

echo "=================================================================\n";
echo "   VOICE-FIRST JOB PORTAL - STAGE 1 API TEST RUNNER\n";
echo "=================================================================\n\n";

// Disable exit on response for test execution
Response::$exitOnResponse = false;

// 1. Initialize Test Database (In-Memory SQLite)
echo "[1/4] Initializing Test Database (In-Memory SQLite)...\n";
Database::setConfig([
    'driver'   => 'sqlite',
    'database' => ':memory:',
]);

$pdo = Database::getInstance();

// Create SQLite schema mirroring MySQL schema
$pdo->exec("
CREATE TABLE users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  mobile VARCHAR(15) UNIQUE NOT NULL,
  email VARCHAR(150) UNIQUE,
  name VARCHAR(100),
  password VARCHAR(255),
  role TEXT CHECK(role IN ('seeker', 'recruiter', 'admin', 'subadmin')) NOT NULL DEFAULT 'seeker',
  status TEXT CHECK(status IN ('active', 'inactive', 'suspended', 'pending')) NOT NULL DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE seeker_profiles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  name VARCHAR(100),
  age INTEGER,
  gender TEXT CHECK(gender IN ('male', 'female', 'other')),
  mobile VARCHAR(15),
  city VARCHAR(100),
  district VARCHAR(100),
  skill VARCHAR(150),
  experience_years REAL DEFAULT 0.0,
  prev_employer VARCHAR(150),
  expected_salary INTEGER,
  preferred_location VARCHAR(150),
  availability TEXT CHECK(availability IN ('immediate', '15_days', '1_month', 'flexible')) DEFAULT 'immediate',
  education VARCHAR(100),
  has_vehicle_tools VARCHAR(150),
  photo VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE recruiter_profiles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  company VARCHAR(150) NOT NULL,
  contact_person VARCHAR(100) NOT NULL,
  mobile VARCHAR(15) NOT NULL,
  email VARCHAR(150),
  id_proof VARCHAR(255),
  approval_status TEXT CHECK(approval_status IN ('pending', 'approved', 'rejected')) NOT NULL DEFAULT 'pending',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) UNIQUE NOT NULL,
  icon VARCHAR(100),
  status TEXT CHECK(status IN ('active', 'inactive')) NOT NULL DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE cities (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(100) NOT NULL,
  district VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL DEFAULT 'Bihar',
  status TEXT CHECK(status IN ('active', 'inactive')) NOT NULL DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE jobs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  recruiter_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  title VARCHAR(200) NOT NULL,
  category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
  description TEXT NOT NULL,
  vacancies INTEGER NOT NULL DEFAULT 1,
  salary_min INTEGER NOT NULL DEFAULT 0,
  salary_max INTEGER NOT NULL DEFAULT 0,
  city VARCHAR(100) NOT NULL,
  district VARCHAR(100),
  experience_required REAL NOT NULL DEFAULT 0.0,
  shift TEXT CHECK(shift IN ('day', 'night', 'rotational', 'flexible')) NOT NULL DEFAULT 'day',
  last_date DATE,
  status TEXT CHECK(status IN ('pending', 'active', 'paused', 'closed')) NOT NULL DEFAULT 'active',
  featured INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE applications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  job_id INTEGER NOT NULL REFERENCES jobs(id) ON DELETE CASCADE,
  seeker_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  status TEXT CHECK(status IN ('applied', 'shortlisted', 'rejected', 'hired')) NOT NULL DEFAULT 'applied',
  applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (job_id, seeker_id)
);

CREATE TABLE otps (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  mobile VARCHAR(15) NOT NULL,
  otp_code VARCHAR(10) NOT NULL,
  role TEXT CHECK(role IN ('seeker', 'recruiter', 'admin', 'subadmin')) NOT NULL DEFAULT 'seeker',
  expires_at DATETIME NOT NULL,
  is_verified INTEGER NOT NULL DEFAULT 0,
  ip_address VARCHAR(45),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  title VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  type VARCHAR(50) NOT NULL DEFAULT 'system',
  is_read INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE activity_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
  action VARCHAR(100) NOT NULL,
  details TEXT,
  ip_address VARCHAR(45),
  user_agent VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE roles_permissions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  role TEXT CHECK(role IN ('seeker', 'recruiter', 'admin', 'subadmin')) NOT NULL,
  permission VARCHAR(100) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (role, permission)
);

CREATE TABLE device_tokens (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
  fcm_token VARCHAR(255) NOT NULL UNIQUE,
  device_type VARCHAR(50) NOT NULL DEFAULT 'android',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
");
echo "  -> Tables created successfully.\n\n";

// 2. Populate Seed Data
echo "[2/4] Populating Seed Data (1 Admin, 1 Recruiter, 15 Categories, 20 Bihar Cities, 10 Sample Jobs)...\n";
$pdo->exec("
INSERT INTO users (id, mobile, role, status) VALUES 
(1, '9999999999', 'admin', 'active'),
(2, '9876543210', 'recruiter', 'active');

INSERT INTO recruiter_profiles (id, user_id, company, contact_person, mobile, email, id_proof, approval_status) VALUES
(1, 2, 'Bihar Logistics & Services Pvt Ltd', 'Ramesh Sharma', '9876543210', 'ramesh@biharlogistics.in', 'bihar_reg_certificate.pdf', 'approved');

INSERT INTO categories (id, name, slug, icon, status) VALUES
(1, 'Commercial Driver', 'driver', 'icon-truck', 'active'),
(2, 'Certified Welder', 'welder', 'icon-flame', 'active'),
(3, 'Cook / Chef', 'cook', 'icon-utensils', 'active'),
(4, 'Mason / Mistri', 'mason', 'icon-trowel', 'active'),
(5, 'Electrician', 'electrician', 'icon-bolt', 'active'),
(6, 'Security Guard', 'guard', 'icon-shield', 'active'),
(7, 'Plumber', 'plumber', 'icon-wrench', 'active'),
(8, 'Carpenter / Badhai', 'carpenter', 'icon-hammer', 'active'),
(9, 'Painter', 'painter', 'icon-brush', 'active'),
(10, 'Tailor / Darzi', 'tailor', 'icon-scissors', 'active'),
(11, 'Auto / Bike Mechanic', 'mechanic', 'icon-gear', 'active'),
(12, 'Delivery Executive', 'delivery-boy', 'icon-motorcycle', 'active'),
(13, 'Housekeeping & Cleaner', 'cleaner', 'icon-broom', 'active'),
(14, 'Construction Helper', 'helper', 'icon-hardhat', 'active'),
(15, 'Security Supervisor', 'security-supervisor', 'icon-user-check', 'active');

INSERT INTO cities (id, name, district, state, status) VALUES
(1, 'Patna', 'Patna', 'Bihar', 'active'),
(2, 'Gaya', 'Gaya', 'Bihar', 'active'),
(3, 'Bhagalpur', 'Bhagalpur', 'Bihar', 'active'),
(4, 'Muzaffarpur', 'Muzaffarpur', 'Bihar', 'active'),
(5, 'Purnia', 'Purnia', 'Bihar', 'active'),
(6, 'Darbhanga', 'Darbhanga', 'Bihar', 'active'),
(7, 'Bihar Sharif', 'Nalanda', 'Bihar', 'active'),
(8, 'Arrah', 'Bhojpur', 'Bihar', 'active'),
(9, 'Begusarai', 'Begusarai', 'Bihar', 'active'),
(10, 'Katihar', 'Katihar', 'Bihar', 'active'),
(11, 'Munger', 'Munger', 'Bihar', 'active'),
(12, 'Chhapra', 'Saran', 'Bihar', 'active'),
(13, 'Danapur', 'Patna', 'Bihar', 'active'),
(14, 'Saharsa', 'Saharsa', 'Bihar', 'active'),
(15, 'Sasaram', 'Rohtas', 'Bihar', 'active'),
(16, 'Hajipur', 'Vaishali', 'Bihar', 'active'),
(17, 'Dehri', 'Rohtas', 'Bihar', 'active'),
(18, 'Bettiah', 'West Champaran', 'Bihar', 'active'),
(19, 'Motihari', 'East Champaran', 'Bihar', 'active'),
(20, 'Siwan', 'Siwan', 'Bihar', 'active');

INSERT INTO jobs (id, recruiter_id, title, category_id, description, vacancies, salary_min, salary_max, city, district, experience_required, shift, status, featured) VALUES
(1, 2, 'Heavy Commercial Vehicle Driver', 1, 'Looking for experienced heavy commercial truck and delivery van drivers for intrastate routes across Bihar.', 5, 18000, 24000, 'Patna', 'Patna', 3.0, 'day', 'active', 1),
(2, 2, 'Industrial ARC / MIG Welder', 2, 'Urgent requirement for certified welders for steel fabrication unit.', 4, 16000, 22000, 'Begusarai', 'Begusarai', 2.0, 'day', 'active', 1),
(3, 2, 'Residential & Commercial Electrician', 5, 'Require skilled electrician for wiring, panel fitting, and maintenance.', 3, 14000, 19000, 'Muzaffarpur', 'Muzaffarpur', 1.5, 'flexible', 'active', 0),
(4, 2, 'Head Cook for North Indian Cuisine', 3, 'Reputed highway hotel requires an experienced cook for North Indian meals.', 2, 18000, 25000, 'Gaya', 'Gaya', 4.0, 'rotational', 'active', 1),
(5, 2, 'Security Guard for Industrial Warehouse', 6, 'Night shift and day shift security guards needed for logistics warehouse.', 8, 12000, 15000, 'Hajipur', 'Vaishali', 0.0, 'rotational', 'active', 0),
(6, 2, 'Sanitary & Pipe Fitting Plumber', 7, 'Immediate hiring for plumbing technicians for newly constructed apartment complex.', 3, 15000, 20000, 'Bhagalpur', 'Bhagalpur', 2.0, 'day', 'active', 0),
(7, 2, 'Two-Wheeler Delivery Executive', 12, 'Urgent requirement for parcel and food delivery executives. Must own motorcycle.', 15, 15000, 22000, 'Patna', 'Patna', 0.5, 'flexible', 'active', 1),
(8, 2, 'Building Construction Mason (Mistri)', 4, 'Master mason required for brick laying, plaster work, and marble fixing.', 6, 20000, 26000, 'Darbhanga', 'Darbhanga', 5.0, 'day', 'active', 0),
(9, 2, 'Auto Mechanic for 4-Wheeler Workshop', 11, 'Skilled mechanic needed for car servicing, suspension, and brake overhaul.', 2, 17000, 23000, 'Arrah', 'Bhojpur', 3.0, 'day', 'active', 0),
(10, 2, 'Furniture & Interior Carpenter', 8, 'Experienced carpenter for modular kitchen fitting and wardrobe making.', 3, 16000, 21000, 'Purnia', 'Purnia', 2.5, 'day', 'active', 0);
");
echo "  -> Seed data inserted successfully.\n\n";

// 3. Register Routes in Router
echo "[3/4] Registering Router Endpoints...\n";
$router = new Router('/api/v1');

$router->post('/auth/send-otp', [AuthController::class, 'sendOtp']);
$router->post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
$router->get('/seeker/profile', [SeekerController::class, 'getProfile']);
$router->put('/seeker/profile', [SeekerController::class, 'updateProfile']);
$router->post('/seeker/photo', [SeekerController::class, 'uploadPhoto']);
$router->get('/seeker/applications', [SeekerController::class, 'getApplications']);
$router->get('/jobs', [JobController::class, 'index']);
$router->get('/jobs/{id}', [JobController::class, 'show']);
$router->post('/jobs/{id}/apply', [JobController::class, 'apply']);
$router->get('/categories', [MetaController::class, 'categories']);
$router->get('/cities', [MetaController::class, 'cities']);
$router->post('/device/fcm-token', [DeviceController::class, 'saveFcmToken']);

echo "  -> 12 endpoints registered.\n\n";

// Helper function to dispatch and capture response
function callEndpoint(Router $router, string $method, string $uri, array $body = [], array $headers = [], array $files = []): array {
    ob_start();
    try {
        $req = Request::createMock($method, $uri, $body, $headers, $files);
        $router->dispatch($req);
    } catch (\Throwable $e) {
        \App\Core\ErrorHandler::handleException($e);
    }
    $output = ob_get_clean();

    return [
        'code'     => Response::$lastStatusCode,
        'response' => Response::$lastResponse,
        'raw'      => $output,
    ];
}

$passed = 0;
$failed = 0;

function assertTest(string $name, bool $condition, ?array $details = null) {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$name}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$name}\n";
        if ($details) {
            echo "    Details: " . json_encode($details, JSON_PRETTY_PRINT) . "\n";
        }
        $failed++;
    }
}

echo "[4/4] Executing API Endpoints & Verifying Results...\n";
echo "-----------------------------------------------------------------\n";

// -------------------------------------------------------------
// Test 1: POST /auth/send-otp
// -------------------------------------------------------------
echo "\n--- 1. POST /api/v1/auth/send-otp ---\n";
$res1 = callEndpoint($router, 'POST', '/api/v1/auth/send-otp', [
    'mobile' => '9123456789',
    'role'   => 'seeker',
]);
assertTest("Send OTP successfully (Status 200)", $res1['code'] === 200 && ($res1['response']['status'] ?? '') === 'success', $res1);
echo "Sample Response:\n" . json_encode($res1['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
$mockOtp = $res1['response']['data']['dev_otp'] ?? '123456';

// -------------------------------------------------------------
// Test 2: POST /auth/verify-otp
// -------------------------------------------------------------
echo "\n--- 2. POST /api/v1/auth/verify-otp ---\n";
$res2 = callEndpoint($router, 'POST', '/api/v1/auth/verify-otp', [
    'mobile' => '9123456789',
    'otp'    => $mockOtp,
]);
assertTest("Verify OTP successfully & return JWT token (Status 200)", $res2['code'] === 200 && !empty($res2['response']['data']['token']), $res2);
echo "Sample Response:\n" . json_encode($res2['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
$jwtToken = $res2['response']['data']['token'] ?? '';
$authHeaders = ['Authorization' => "Bearer {$jwtToken}"];

// -------------------------------------------------------------
// Test 3: GET /seeker/profile
// -------------------------------------------------------------
echo "\n--- 3. GET /api/v1/seeker/profile (with JWT Bearer) ---\n";
$res3 = callEndpoint($router, 'GET', '/api/v1/seeker/profile', [], $authHeaders);
assertTest("Get seeker profile (Status 200)", $res3['code'] === 200 && ($res3['response']['status'] ?? '') === 'success', $res3);
echo "Sample Response:\n" . json_encode($res3['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 4: PUT /seeker/profile
// -------------------------------------------------------------
echo "\n--- 4. PUT /api/v1/seeker/profile ---\n";
$profileData = [
    'name'               => 'Suresh Kumar Yadav',
    'age'                => 27,
    'gender'             => 'male',
    'mobile'             => '9123456789',
    'city'               => 'Patna',
    'district'           => 'Patna',
    'skill'              => 'Commercial Driver',
    'experience_years'   => 4.5,
    'prev_employer'      => 'Patna Express Cabs',
    'expected_salary'    => 20000,
    'preferred_location' => 'Patna, Danapur, Hajipur',
    'availability'       => 'immediate',
    'education'          => '10th Pass',
    'has_vehicle_tools'  => 'Has Commercial Heavy Driving License & Bike',
];
$res4 = callEndpoint($router, 'PUT', '/api/v1/seeker/profile', $profileData, $authHeaders);
assertTest("Update seeker profile (Status 200)", $res4['code'] === 200 && ($res4['response']['data']['name'] ?? '') === 'Suresh Kumar Yadav', $res4);
echo "Sample Response:\n" . json_encode($res4['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 5: POST /seeker/photo
// -------------------------------------------------------------
echo "\n--- 5. POST /api/v1/seeker/photo ---\n";
// Create temporary test dummy image file
$tempPhotoPath = sys_get_temp_dir() . '/test_seeker_avatar.jpg';
// 1x1 dummy JPEG image binary
$dummyJpeg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
file_put_contents($tempPhotoPath, $dummyJpeg);

$mockFile = [
    'name'     => 'profile_picture.jpg',
    'type'     => 'image/jpeg',
    'tmp_name' => $tempPhotoPath,
    'error'    => UPLOAD_ERR_OK,
    'size'     => strlen($dummyJpeg),
];
$res5 = callEndpoint($router, 'POST', '/api/v1/seeker/photo', [], $authHeaders, ['photo' => $mockFile]);
assertTest("Upload seeker photo (Status 200)", $res5['code'] === 200 && !empty($res5['response']['data']['filename']), $res5);
echo "Sample Response:\n" . json_encode($res5['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 6: GET /jobs (Filtered by skill & city)
// -------------------------------------------------------------
echo "\n--- 6. GET /api/v1/jobs?skill=Driver&city=Patna ---\n";
$res6 = callEndpoint($router, 'GET', '/api/v1/jobs?skill=Driver&city=Patna&page=1&per_page=5');
assertTest("List filtered jobs (Status 200)", $res6['code'] === 200 && count($res6['response']['data']['items'] ?? []) >= 1, $res6);
echo "Sample Response:\n" . json_encode($res6['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 7: GET /jobs/{id}
// -------------------------------------------------------------
echo "\n--- 7. GET /api/v1/jobs/1 ---\n";
$res7 = callEndpoint($router, 'GET', '/api/v1/jobs/1');
assertTest("Get single job detail (Status 200)", $res7['code'] === 200 && ($res7['response']['data']['id'] ?? 0) === 1, $res7);
echo "Sample Response:\n" . json_encode($res7['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 8: POST /jobs/{id}/apply
// -------------------------------------------------------------
echo "\n--- 8. POST /api/v1/jobs/1/apply (with seeker JWT) ---\n";
$res8 = callEndpoint($router, 'POST', '/api/v1/jobs/1/apply', [], $authHeaders);
assertTest("Apply to job successfully (Status 201)", $res8['code'] === 201 && ($res8['response']['data']['status'] ?? '') === 'applied', $res8);
echo "Sample Response:\n" . json_encode($res8['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 9: GET /seeker/applications
// -------------------------------------------------------------
echo "\n--- 9. GET /api/v1/seeker/applications ---\n";
$res9 = callEndpoint($router, 'GET', '/api/v1/seeker/applications', [], $authHeaders);
assertTest("Get seeker applied jobs (Status 200)", $res9['code'] === 200 && ($res9['response']['data']['total'] ?? 0) >= 1, $res9);
echo "Sample Response:\n" . json_encode($res9['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 10: GET /categories
// -------------------------------------------------------------
echo "\n--- 10. GET /api/v1/categories ---\n";
$res10 = callEndpoint($router, 'GET', '/api/v1/categories');
assertTest("Get all 15 categories (Status 200)", $res10['code'] === 200 && ($res10['response']['data']['total'] ?? 0) === 15, $res10);
echo "Sample Response (first 3 shown):\n" . json_encode([
    'status'  => $res10['response']['status'],
    'message' => $res10['response']['message'],
    'data'    => [
        'total'      => $res10['response']['data']['total'],
        'categories' => array_slice($res10['response']['data']['categories'] ?? [], 0, 3),
    ]
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 11: GET /cities
// -------------------------------------------------------------
echo "\n--- 11. GET /api/v1/cities ---\n";
$res11 = callEndpoint($router, 'GET', '/api/v1/cities');
assertTest("Get all 20 Bihar cities (Status 200)", $res11['code'] === 200 && ($res11['response']['data']['total'] ?? 0) === 20, $res11);
echo "Sample Response (first 3 shown):\n" . json_encode([
    'status'  => $res11['response']['status'],
    'message' => $res11['response']['message'],
    'data'    => [
        'total'  => $res11['response']['data']['total'],
        'state'  => $res11['response']['data']['state'],
        'cities' => array_slice($res11['response']['data']['cities'] ?? [], 0, 3),
    ]
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 12: POST /device/fcm-token
// -------------------------------------------------------------
echo "\n--- 12. POST /api/v1/device/fcm-token ---\n";
$res12 = callEndpoint($router, 'POST', '/api/v1/device/fcm-token', [
    'fcm_token'   => 'fcm_sample_token_voice_job_portal_bihar_2026_xyz',
    'device_type' => 'android',
], $authHeaders);
assertTest("Save FCM device token (Status 200)", $res12['code'] === 200 && ($res12['response']['data']['registered'] ?? false) === true, $res12);
echo "Sample Response:\n" . json_encode($res12['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

// -------------------------------------------------------------
// Test 13: Security & Validation Assertions
// -------------------------------------------------------------
echo "\n--- 13. Security & Validation Suite ---\n";

// 13.1 Unauthorized access without token
$sec1 = callEndpoint($router, 'GET', '/api/v1/seeker/profile', [], []);
assertTest("Auth check: Reject missing Bearer token (Status 401)", $sec1['code'] === 401, $sec1);

// 13.2 Duplicate job application prevention
$sec2 = callEndpoint($router, 'POST', '/api/v1/jobs/1/apply', [], $authHeaders);
assertTest("Duplicate check: Prevent duplicate job application (Status 409)", $sec2['code'] === 409, $sec2);

// 13.3 Phone validation
$sec3 = callEndpoint($router, 'POST', '/api/v1/auth/send-otp', ['mobile' => '12345']);
assertTest("Validation check: Reject invalid 5-digit phone (Status 422)", $sec3['code'] === 422, $sec3);

// 13.4 Non-existent job
$sec4 = callEndpoint($router, 'GET', '/api/v1/jobs/9999');
assertTest("404 check: Return 404 for non-existent job ID (Status 404)", $sec4['code'] === 404, $sec4);

// 13.5 Invalid OTP
$sec5 = callEndpoint($router, 'POST', '/api/v1/auth/verify-otp', ['mobile' => '9123456789', 'otp' => '000000']);
assertTest("OTP check: Reject incorrect OTP (Status 400)", $sec5['code'] === 400, $sec5);

echo "\n=================================================================\n";
echo "   TEST SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "=================================================================\n";

if ($failed > 0) {
    exit(1);
}
