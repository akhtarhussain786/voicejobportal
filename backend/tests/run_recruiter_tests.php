<?php
declare(strict_types=1);

/**
 * Voice-First Job Portal - Stage 3 Recruiter Panel Automated Test Suite
 * Tests recruiter registration, pending approval screen logic, multi-tenancy data isolation,
 * job posting approval toggling, candidate applicant tracking, click-to-call, status updates,
 * and security controls.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Models\User;
use App\Models\RecruiterProfile;
use App\Models\Job;
use App\Models\Application;
use App\Models\Setting;
use App\Models\ActivityLog;

echo "=================================================================\n";
echo "   VOICE-FIRST JOB PORTAL - STAGE 3 RECRUITER PANEL TEST SUITE   \n";
echo "=================================================================\n\n";

// 1. Setup in-memory SQLite database
Database::setConfig([
    'driver'   => 'sqlite',
    'database' => ':memory:',
]);

$pdo = Database::getInstance();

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
  gender TEXT,
  mobile VARCHAR(15),
  city VARCHAR(100),
  district VARCHAR(100),
  skill VARCHAR(150),
  experience_years REAL DEFAULT 0.0,
  prev_employer VARCHAR(150),
  expected_salary INTEGER,
  preferred_location VARCHAR(150),
  availability TEXT DEFAULT 'immediate',
  education VARCHAR(100),
  has_vehicle_tools VARCHAR(150),
  photo VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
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
  status TEXT DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE cities (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(100) NOT NULL,
  district VARCHAR(100) NOT NULL,
  state VARCHAR(100) DEFAULT 'Bihar',
  status TEXT DEFAULT 'active',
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
  shift TEXT DEFAULT 'day',
  last_date DATE,
  status TEXT DEFAULT 'active',
  featured INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE applications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  job_id INTEGER NOT NULL REFERENCES jobs(id) ON DELETE CASCADE,
  seeker_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  status TEXT DEFAULT 'applied',
  applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (job_id, seeker_id)
);

CREATE TABLE otps (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  mobile VARCHAR(15) NOT NULL,
  otp_code VARCHAR(10) NOT NULL,
  role TEXT DEFAULT 'recruiter',
  expires_at DATETIME NOT NULL,
  is_verified INTEGER DEFAULT 0,
  ip_address VARCHAR(45),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  title VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  type VARCHAR(50) DEFAULT 'broadcast',
  is_read INTEGER DEFAULT 0,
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

CREATE TABLE system_settings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  setting_key VARCHAR(100) UNIQUE NOT NULL,
  setting_value TEXT,
  description VARCHAR(255),
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
");

// 2. Populate Base Categories and Cities
$pdo->exec("
INSERT INTO categories (id, name, slug) VALUES 
(1, 'Commercial Driver', 'driver'),
(2, 'Cook / Chef', 'cook'),
(3, 'Security Guard', 'guard'),
(4, 'Electrician', 'electrician');

INSERT INTO cities (id, name, district) VALUES 
(1, 'Patna', 'Patna'),
(2, 'Gaya', 'Gaya'),
(3, 'Muzaffarpur', 'Muzaffarpur');

INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('job_approval_required', '0', 'Require admin review for new recruiter jobs');
");

$testCount = 0;
$passCount = 0;

function assertTest(string $description, bool $condition): void {
    global $testCount, $passCount;
    $testCount++;
    if ($condition) {
        $passCount++;
        echo "  [PASS] Test {$testCount}: {$description}\n";
    } else {
        echo "  [FAIL] Test {$testCount}: {$description}\n";
    }
}

// =========================================================================
// TEST 1: Recruiter Self-Registration Flow
// =========================================================================
$recruiter1Id = User::createRecruiter([
    'name'     => 'Sunil Kumar',
    'company'  => 'Patna Transports & Cold Storage Ltd',
    'mobile'   => '9800011122',
    'email'    => 'sunil@patnatransports.in',
    'password' => 'secret123',
    'status'   => 'pending',
]);

$profile1 = RecruiterProfile::saveProfile($recruiter1Id, [
    'company'         => 'Patna Transports & Cold Storage Ltd',
    'contact_person'  => 'Sunil Kumar',
    'mobile'          => '9800011122',
    'email'           => 'sunil@patnatransports.in',
    'id_proof'        => 'id_proof_gst_cert.pdf',
    'approval_status' => 'pending',
]);

assertTest('Recruiter self-registers with pending status & profile record', 
    $recruiter1Id > 0 && 
    $profile1['approval_status'] === 'pending' &&
    $profile1['company'] === 'Patna Transports & Cold Storage Ltd'
);

// =========================================================================
// TEST 2: Pending Screen Logic (Unapproved Recruiter Blocked)
// =========================================================================
$retrievedProfile = RecruiterProfile::findByUserId($recruiter1Id);
$isApproved = ($retrievedProfile['approval_status'] ?? '') === 'approved';
assertTest('Unapproved recruiter is detected as pending approval (isApproved === false)', 
    !$isApproved && $retrievedProfile['approval_status'] === 'pending'
);

// =========================================================================
// TEST 3: Admin Approves Recruiter Account
// =========================================================================
Database::update('recruiter_profiles', ['approval_status' => 'approved'], 'user_id = :uid', [':uid' => $recruiter1Id]);
Database::update('users', ['status' => 'active'], 'id = :id', [':id' => $recruiter1Id]);

$approvedProfile = RecruiterProfile::findByUserId($recruiter1Id);
assertTest('Admin approval sets approval_status to approved and user to active',
    $approvedProfile['approval_status'] === 'approved' && $approvedProfile['user_status'] === 'active'
);

// =========================================================================
// TEST 4: Recruiter Credentials Authentication
// =========================================================================
$authRecruiter = User::findByEmailOrMobile('9800011122');
$passwordMatches = password_verify('secret123', $authRecruiter['password']);
assertTest('Recruiter password verification succeeds using password_verify',
    $authRecruiter !== null && 
    $authRecruiter['role'] === 'recruiter' && 
    $passwordMatches
);

// =========================================================================
// TEST 5: Job Posting when Approval Required = 0 (Direct Active)
// =========================================================================
$jobApprovalRequired = Setting::isJobApprovalRequired();
$job1Id = Job::create([
    'recruiter_id'        => $recruiter1Id,
    'title'               => 'Commercial Heavy Truck Driver',
    'category_id'         => 1,
    'description'         => 'Drive container trucks between Patna and Muzaffarpur.',
    'vacancies'           => 5,
    'salary_min'          => 18000,
    'salary_max'          => 24000,
    'city'                => 'Patna',
    'district'            => 'Patna',
    'experience_required' => 3.0,
    'shift'               => 'rotational',
    'status'              => $jobApprovalRequired ? 'pending' : 'active',
]);

$job1 = Job::findById($job1Id);
assertTest('Job posted with default setting (approval required = 0) is immediately active',
    $job1 !== null && 
    $job1['status'] === 'active' && 
    (int)$job1['vacancies'] === 5
);

// =========================================================================
// TEST 6: Admin Toggles Job Approval Requirement ON
// =========================================================================
Setting::set('job_approval_required', '1');
assertTest('Admin successfully enables job_approval_required setting',
    Setting::isJobApprovalRequired() === true
);

// =========================================================================
// TEST 7: Job Posting when Approval Required = 1 (Goes to Pending)
// =========================================================================
$job2Id = Job::create([
    'recruiter_id'        => $recruiter1Id,
    'title'               => 'Warehouse Loading Supervisor',
    'category_id'         => 3,
    'description'         => 'Supervise night loading dock.',
    'vacancies'           => 2,
    'salary_min'          => 16000,
    'salary_max'          => 20000,
    'city'                => 'Patna',
    'status'              => Setting::isJobApprovalRequired() ? 'pending' : 'active',
]);

$job2 = Job::findById($job2Id);
assertTest('New job posted under active approval policy is marked status = pending',
    $job2 !== null && $job2['status'] === 'pending'
);

// Reset policy back to 0
Setting::set('job_approval_required', '0');

// =========================================================================
// TEST 8: Multi-Tenancy Data Isolation (Jobs)
// =========================================================================
// Register Recruiter 2
$recruiter2Id = User::createRecruiter([
    'name'     => 'Vikram Singhania',
    'company'  => 'Maa Sharda Security Services',
    'mobile'   => '9800099988',
    'email'    => 'vikram@maasharda.in',
    'password' => 'pass123',
    'status'   => 'active',
]);
RecruiterProfile::saveProfile($recruiter2Id, [
    'company'         => 'Maa Sharda Security Services',
    'contact_person'  => 'Vikram Singhania',
    'mobile'          => '9800099988',
    'approval_status' => 'approved',
]);

$job3Id = Job::create([
    'recruiter_id'        => $recruiter2Id,
    'title'               => 'Armed Security Guard',
    'category_id'         => 3,
    'description'         => 'Bank ATM security guard.',
    'vacancies'           => 4,
    'city'                => 'Gaya',
    'status'              => 'active',
]);

$recruiter1Jobs = Job::listByRecruiter($recruiter1Id);
$recruiter2Jobs = Job::listByRecruiter($recruiter2Id);

$recruiter1JobIds = array_column($recruiter1Jobs, 'id');
$recruiter2JobIds = array_column($recruiter2Jobs, 'id');

assertTest('Recruiter 1 only sees their own jobs (Job 1 & 2), not Recruiter 2 jobs',
    in_array($job1Id, $recruiter1JobIds) &&
    in_array($job2Id, $recruiter1JobIds) &&
    !in_array($job3Id, $recruiter1JobIds)
);

// =========================================================================
// TEST 9: Multi-Tenancy Edit/Delete Protection
// =========================================================================
// Recruiter 1 attempts to edit Recruiter 2's job
$hackAttempt = Job::updateByRecruiter($job3Id, $recruiter1Id, ['title' => 'Hacked Title']);
$hackDeleteAttempt = Job::deleteByRecruiter($job3Id, $recruiter1Id);
$intactJob3 = Job::findById($job3Id);

assertTest('Recruiter 1 is strictly forbidden from editing or deleting Recruiter 2 jobs',
    $hackAttempt === false &&
    $hackDeleteAttempt === false &&
    $intactJob3['title'] === 'Armed Security Guard'
);

// =========================================================================
// TEST 10: Candidate Application & Multi-Tenancy Applicant Isolation
// =========================================================================
// Create Seeker 1
$seekerId = User::create('9111222333', 'seeker', 'active');
Database::insert('seeker_profiles', [
    'user_id'            => $seekerId,
    'name'               => 'Mohan Paswan',
    'age'                => 29,
    'gender'             => 'male',
    'mobile'             => '9111222333',
    'city'               => 'Patna',
    'district'           => 'Patna',
    'skill'              => 'Commercial Driver',
    'experience_years'   => 4.5,
    'prev_employer'      => 'Ganga Cargo Transports',
    'expected_salary'    => 20000,
    'availability'       => 'immediate',
    'education'          => '10th Pass',
    'has_vehicle_tools'  => 'Commercial Heavy Vehicle Badge, GPS Phone',
]);

// Seeker applies to Job 1 (Recruiter 1's job)
$appId = Application::apply($job1Id, $seekerId);

$recruiter1Applicants = Application::listByRecruiter($recruiter1Id);
$recruiter2Applicants = Application::listByRecruiter($recruiter2Id);

assertTest('Applicant shows up for Recruiter 1 and is isolated from Recruiter 2',
    count($recruiter1Applicants) === 1 &&
    count($recruiter2Applicants) === 0 &&
    $recruiter1Applicants[0]['application_id'] == $appId
);

// =========================================================================
// TEST 11: Candidate Profile Full Inspection
// =========================================================================
$appDetails = $recruiter1Applicants[0];
assertTest('Recruiter 1 retrieves full seeker profile (experience, salary, tools, availability)',
    $appDetails['seeker_name'] === 'Mohan Paswan' &&
    (float)$appDetails['experience_years'] === 4.5 &&
    (int)$appDetails['expected_salary'] === 20000 &&
    str_contains($appDetails['has_vehicle_tools'], 'Commercial Heavy Vehicle Badge')
);

// =========================================================================
// TEST 12: Click-to-Call Contact Readiness
// =========================================================================
$mobileToCall = $appDetails['seeker_profile_mobile'] ?: $appDetails['seeker_user_mobile'];
$telUri = "tel:" . $mobileToCall;
assertTest('Applicant record provides valid mobile contact for click-to-call link',
    $mobileToCall === '9111222333' &&
    $telUri === 'tel:9111222333'
);

// =========================================================================
// TEST 13: Recruiter Multi-Tenancy Application Status Change
// =========================================================================
// Recruiter 2 tries to change status of Recruiter 1's applicant
$unauthorizedChange = Application::updateStatusByRecruiter($appId, $recruiter2Id, 'hired');
// Recruiter 1 changes status to shortlisted
$authorizedChange = Application::updateStatusByRecruiter($appId, $recruiter1Id, 'shortlisted');

$updatedApp = Database::fetchOne("SELECT status FROM applications WHERE id = :id", [':id' => $appId]);

assertTest('Only authorized recruiter can update application status (Shortlist)',
    $unauthorizedChange === false &&
    $authorizedChange === true &&
    $updatedApp['status'] === 'shortlisted'
);

// =========================================================================
// TEST 14: Seeker Notification Created on Status Change
// =========================================================================
$notifications = Database::fetchAll("SELECT * FROM notifications WHERE user_id = :uid", [':uid' => $seekerId]);
assertTest('Status update automatically dispatches in-app notification to job seeker',
    count($notifications) > 0 &&
    str_contains($notifications[0]['title'], 'Shortlisted')
);

// =========================================================================
// TEST 15: Recruiter Profile Edit
// =========================================================================
RecruiterProfile::saveProfile($recruiter1Id, [
    'company'        => 'Patna Transports & Warehousing Pvt Ltd',
    'contact_person' => 'Sunil Kumar Verma',
    'email'          => 'sunil.verma@patnatransports.in',
]);

$updatedProfile = RecruiterProfile::findByUserId($recruiter1Id);
assertTest('Recruiter can update company name, contact person, and official email',
    $updatedProfile['company'] === 'Patna Transports & Warehousing Pvt Ltd' &&
    $updatedProfile['contact_person'] === 'Sunil Kumar Verma' &&
    $updatedProfile['email'] === 'sunil.verma@patnatransports.in'
);

// =========================================================================
// TEST 16: Password Update & Re-Authentication
// =========================================================================
User::updatePassword($recruiter1Id, 'new_secure_pass_456');
$refreshedUser = Database::fetchOne("SELECT password FROM users WHERE id = :id", [':id' => $recruiter1Id]);
$newPassValid = password_verify('new_secure_pass_456', $refreshedUser['password']);
$oldPassInvalid = !password_verify('secret123', $refreshedUser['password']);

assertTest('Recruiter successfully updates password; old password revoked and new verified',
    $newPassValid && $oldPassInvalid
);

echo "\n=================================================================\n";
echo "   RECRUITER PANEL TEST SUMMARY: {$passCount} / {$testCount} TESTS PASSED\n";
echo "=================================================================\n";

if ($passCount === $testCount) {
    echo ">>> ALL STAGE 3 RECRUITER PANEL TESTS PASSED SUCCESSFULLY! <<<\n";
    exit(0);
} else {
    echo ">>> SOME TESTS FAILED! <<<\n";
    exit(1);
}
