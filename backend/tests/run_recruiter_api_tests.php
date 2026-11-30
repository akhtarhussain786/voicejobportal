<?php
declare(strict_types=1);

/**
 * Voice-First Job Portal - Recruiter REST API Test Suite
 * Exercises the mobile recruiter endpoints end-to-end over in-memory SQLite.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\JWTHandler;
use App\Controllers\RecruiterController;

echo "=================================================================\n";
echo "   VOICE-FIRST JOB PORTAL - RECRUITER API TEST RUNNER\n";
echo "=================================================================\n\n";

Response::$exitOnResponse = false;

Database::setConfig(['driver' => 'sqlite', 'database' => ':memory:']);
$pdo = Database::getInstance();

$pdo->exec("
CREATE TABLE users (
  id INTEGER PRIMARY KEY AUTOINCREMENT, mobile VARCHAR(15) UNIQUE NOT NULL,
  role TEXT NOT NULL DEFAULT 'seeker', status TEXT NOT NULL DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE recruiter_profiles (
  id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER UNIQUE NOT NULL,
  company VARCHAR(150) NOT NULL, contact_person VARCHAR(100) NOT NULL, mobile VARCHAR(15) NOT NULL,
  email VARCHAR(150), id_proof VARCHAR(255), approval_status TEXT NOT NULL DEFAULT 'pending',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE seeker_profiles (
  id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER UNIQUE NOT NULL, name VARCHAR(100),
  age INTEGER, gender TEXT, mobile VARCHAR(15), city VARCHAR(100), district VARCHAR(100),
  skill VARCHAR(150), experience_years REAL DEFAULT 0.0, prev_employer VARCHAR(150),
  expected_salary INTEGER, preferred_location VARCHAR(150), availability TEXT DEFAULT 'immediate',
  education VARCHAR(100), has_vehicle_tools VARCHAR(150), photo VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(100) NOT NULL, slug VARCHAR(100) UNIQUE NOT NULL,
  icon VARCHAR(100), status TEXT NOT NULL DEFAULT 'active', created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE jobs (
  id INTEGER PRIMARY KEY AUTOINCREMENT, recruiter_id INTEGER NOT NULL, title VARCHAR(200) NOT NULL,
  category_id INTEGER NOT NULL, description TEXT NOT NULL, vacancies INTEGER NOT NULL DEFAULT 1,
  salary_min INTEGER NOT NULL DEFAULT 0, salary_max INTEGER NOT NULL DEFAULT 0, city VARCHAR(100) NOT NULL,
  district VARCHAR(100), experience_required REAL NOT NULL DEFAULT 0.0, shift TEXT NOT NULL DEFAULT 'day',
  last_date DATE, status TEXT NOT NULL DEFAULT 'active', featured INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE applications (
  id INTEGER PRIMARY KEY AUTOINCREMENT, job_id INTEGER NOT NULL, seeker_id INTEGER NOT NULL,
  status TEXT NOT NULL DEFAULT 'applied', applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE (job_id, seeker_id)
);
CREATE TABLE notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, title VARCHAR(200) NOT NULL,
  message TEXT NOT NULL, type VARCHAR(50) NOT NULL DEFAULT 'system', is_read INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE activity_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, action VARCHAR(100) NOT NULL,
  details TEXT, ip_address VARCHAR(45), user_agent VARCHAR(255), created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE system_settings (
  id INTEGER PRIMARY KEY AUTOINCREMENT, setting_key VARCHAR(100) UNIQUE NOT NULL,
  setting_value TEXT, description TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
");

// Seed: approved recruiter (id 2), pending recruiter (id 3), seeker (id 4)
$pdo->exec("
INSERT INTO users (id, mobile, role, status) VALUES
(2, '9876543210', 'recruiter', 'active'),
(3, '9876500000', 'recruiter', 'active'),
(4, '9123456780', 'seeker', 'active');
INSERT INTO recruiter_profiles (user_id, company, contact_person, mobile, email, approval_status) VALUES
(2, 'Bihar Logistics', 'Ramesh', '9876543210', 'ramesh@bl.in', 'approved'),
(3, 'Pending Corp', 'Suman', '9876500000', 'suman@pc.in', 'pending');
INSERT INTO seeker_profiles (user_id, name, mobile, city, skill, experience_years) VALUES
(4, 'Suresh Kumar', '9123456780', 'Patna', 'Commercial Driver', 4.5);
INSERT INTO categories (id, name, slug, icon, status) VALUES
(1, 'Commercial Driver', 'driver', 'icon-truck', 'active');
INSERT INTO jobs (id, recruiter_id, title, category_id, description, vacancies, salary_min, salary_max, city, status) VALUES
(1, 2, 'Truck Driver', 1, 'Drive heavy vehicles across Bihar.', 2, 15000, 22000, 'Patna', 'active');
INSERT INTO applications (id, job_id, seeker_id, status) VALUES (1, 1, 4, 'applied');
");

$router = new Router('/api/v1');
$router->get('/recruiter/profile', [RecruiterController::class, 'getProfile']);
$router->get('/recruiter/dashboard', [RecruiterController::class, 'dashboard']);
$router->get('/recruiter/jobs', [RecruiterController::class, 'listJobs']);
$router->post('/recruiter/jobs', [RecruiterController::class, 'createJob']);
$router->put('/recruiter/jobs/{id}', [RecruiterController::class, 'updateJob']);
$router->post('/recruiter/jobs/{id}/status', [RecruiterController::class, 'updateJobStatus']);
$router->delete('/recruiter/jobs/{id}', [RecruiterController::class, 'deleteJob']);
$router->get('/recruiter/applicants', [RecruiterController::class, 'listApplicants']);
$router->post('/recruiter/applications/{id}/status', [RecruiterController::class, 'updateApplicationStatus']);

function callEndpoint(Router $router, string $method, string $uri, array $body = [], array $headers = []): array {
    ob_start();
    try {
        $req = Request::createMock($method, $uri, $body, $headers, []);
        $router->dispatch($req);
    } catch (\Throwable $e) {
        \App\Core\ErrorHandler::handleException($e);
    }
    ob_get_clean();
    return ['code' => Response::$lastStatusCode, 'response' => Response::$lastResponse];
}

$passed = 0; $failed = 0;
function check(string $name, bool $ok, ?array $d = null) {
    global $passed, $failed;
    if ($ok) { echo "  [PASS] {$name}\n"; $passed++; }
    else { echo "  [FAIL] {$name}\n"; if ($d) echo "    " . json_encode($d) . "\n"; $failed++; }
}

$approvedToken = JWTHandler::generateUserToken(2, '9876543210', 'recruiter');
$pendingToken  = JWTHandler::generateUserToken(3, '9876500000', 'recruiter');
$seekerToken   = JWTHandler::generateUserToken(4, '9123456780', 'seeker');
$ah = ['Authorization' => "Bearer {$approvedToken}"];

echo "--- Recruiter API Suite ---\n";

// 1. Auth required
$r = callEndpoint($router, 'GET', '/api/v1/recruiter/dashboard');
check("Reject missing token (401)", $r['code'] === 401, $r);

// 2. Seeker cannot access recruiter endpoints
$r = callEndpoint($router, 'GET', '/api/v1/recruiter/dashboard', [], ['Authorization' => "Bearer {$seekerToken}"]);
check("Reject seeker role (403)", $r['code'] === 403, $r);

// 3. Pending recruiter is gated
$r = callEndpoint($router, 'GET', '/api/v1/recruiter/jobs', [], ['Authorization' => "Bearer {$pendingToken}"]);
check("Gate unapproved recruiter (403)", $r['code'] === 403 && ($r['response']['data']['approval_status'] ?? '') === 'pending', $r);

// 4. Profile
$r = callEndpoint($router, 'GET', '/api/v1/recruiter/profile', [], $ah);
check("Get recruiter profile (200)", $r['code'] === 200 && ($r['response']['data']['company'] ?? '') === 'Bihar Logistics', $r);
check("Profile hides id_proof", !array_key_exists('id_proof', $r['response']['data'] ?? []), $r);

// 5. Dashboard
$r = callEndpoint($router, 'GET', '/api/v1/recruiter/dashboard', [], $ah);
check("Dashboard stats (200)", $r['code'] === 200 && (int)($r['response']['data']['jobs']['total_jobs'] ?? 0) === 1, $r);

// 6. List jobs
$r = callEndpoint($router, 'GET', '/api/v1/recruiter/jobs', [], $ah);
check("List recruiter jobs (200)", $r['code'] === 200 && (int)($r['response']['data']['total'] ?? 0) === 1, $r);

// 7. Create job
$r = callEndpoint($router, 'POST', '/api/v1/recruiter/jobs', [
    'title' => 'Welder Needed', 'category_id' => 1, 'description' => 'Welding work in a Patna workshop.',
    'vacancies' => 3, 'salary_min' => 12000, 'salary_max' => 18000, 'city' => 'Patna', 'shift' => 'day',
], $ah);
check("Create job (201, active)", $r['code'] === 201 && ($r['response']['data']['status'] ?? '') === 'active', $r);
$newJobId = $r['response']['data']['job_id'] ?? 0;

// 8. Validation: bad salary range
$r = callEndpoint($router, 'POST', '/api/v1/recruiter/jobs', [
    'title' => 'Bad Job', 'category_id' => 1, 'description' => 'Salary range invalid test.',
    'salary_min' => 20000, 'salary_max' => 10000, 'city' => 'Patna',
], $ah);
check("Reject max<min salary (422)", $r['code'] === 422, $r);

// 9. Validation: missing required fields
$r = callEndpoint($router, 'POST', '/api/v1/recruiter/jobs', ['title' => 'x'], $ah);
check("Reject invalid job payload (422)", $r['code'] === 422, $r);

// 10. Update own job
$r = callEndpoint($router, 'PUT', "/api/v1/recruiter/jobs/{$newJobId}", ['title' => 'Senior Welder', 'vacancies' => 5], $ah);
check("Update own job (200)", $r['code'] === 200 && ($r['response']['data']['job']['title'] ?? '') === 'Senior Welder', $r);

// 11. Status change
$r = callEndpoint($router, 'POST', "/api/v1/recruiter/jobs/{$newJobId}/status", ['status' => 'paused'], $ah);
check("Pause own job (200)", $r['code'] === 200 && ($r['response']['data']['status'] ?? '') === 'paused', $r);

// 12. Cannot touch a job that isn't theirs (job 1 belongs to recruiter 2; use pending recruiter token after... it's gated)
//     Instead verify a non-existent job id is rejected for owner.
$r = callEndpoint($router, 'PUT', "/api/v1/recruiter/jobs/99999", ['title' => 'Ghost'], $ah);
check("Reject editing unknown job (404)", $r['code'] === 404, $r);

// 13. Applicants list
$r = callEndpoint($router, 'GET', '/api/v1/recruiter/applicants', [], $ah);
check("List applicants (200)", $r['code'] === 200 && (int)($r['response']['data']['total'] ?? 0) === 1, $r);
check("Applicant has seeker name", ($r['response']['data']['items'][0]['seeker_name'] ?? '') === 'Suresh Kumar', $r);

// 14. Update applicant status -> notifies seeker
$r = callEndpoint($router, 'POST', '/api/v1/recruiter/applications/1/status', ['status' => 'shortlisted'], $ah);
check("Shortlist applicant (200)", $r['code'] === 200 && ($r['response']['data']['status'] ?? '') === 'shortlisted', $r);
$notif = Database::fetchColumn("SELECT COUNT(*) FROM notifications WHERE user_id = 4");
check("Seeker notified on status change", (int)$notif === 1, ['notifications' => $notif]);

// 15. Invalid applicant status rejected
$r = callEndpoint($router, 'POST', '/api/v1/recruiter/applications/1/status', ['status' => 'bogus'], $ah);
check("Reject invalid applicant status (422)", $r['code'] === 422, $r);

// 16. Delete own job
$r = callEndpoint($router, 'DELETE', "/api/v1/recruiter/jobs/{$newJobId}", [], $ah);
check("Delete own job (200)", $r['code'] === 200, $r);

echo "\n=================================================================\n";
echo "   RECRUITER API TEST SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "=================================================================\n";
exit($failed === 0 ? 0 : 1);
