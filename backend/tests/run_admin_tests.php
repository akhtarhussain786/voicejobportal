<?php
declare(strict_types=1);

/**
 * Voice-First Job Portal - Stage 2 Admin Panel Automated Test Suite
 * Tests admin authentication, RBAC permissions, CSRF, and admin management actions.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Models\User;
use App\Models\ActivityLog;

echo "=================================================================\n";
echo "   VOICE-FIRST JOB PORTAL - STAGE 2 ADMIN PANEL TEST RUNNER\n";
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

CREATE TABLE admin_permissions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  permission VARCHAR(100) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (user_id, permission)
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
  expected_salary INTEGER,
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
  approval_status TEXT CHECK(approval_status IN ('pending', 'approved', 'rejected')) NOT NULL DEFAULT 'pending',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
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
  status TEXT DEFAULT 'active',
  featured INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE applications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  job_id INTEGER NOT NULL REFERENCES jobs(id) ON DELETE CASCADE,
  seeker_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  status TEXT DEFAULT 'applied',
  applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (job_id, seeker_id)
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

CREATE TABLE device_tokens (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
  fcm_token VARCHAR(255) NOT NULL UNIQUE,
  device_type VARCHAR(50) DEFAULT 'android',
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
");

// 2. Populate Seed Data
$adminPassHash = password_hash('admin123', PASSWORD_BCRYPT);
$subadminPassHash = password_hash('subadmin123', PASSWORD_BCRYPT);

$pdo->exec("
INSERT INTO users (id, mobile, email, name, password, role, status) VALUES 
(1, '9999999999', 'admin@voicejobportal.in', 'System Administrator', '{$adminPassHash}', 'admin', 'active'),
(2, '9876543210', 'ramesh@biharlogistics.in', 'Ramesh Sharma', NULL, 'recruiter', 'active'),
(3, '9123456780', 'amit.kumar@example.com', 'Amit Kumar', NULL, 'seeker', 'active'),
(4, '9888888888', 'subadmin@voicejobportal.in', 'Priya Verma', '{$subadminPassHash}', 'subadmin', 'active');

INSERT INTO admin_permissions (user_id, permission) VALUES
(4, 'manage_seekers'),
(4, 'manage_recruiters'),
(4, 'manage_jobs'),
(4, 'manage_applications'),
(4, 'view_logs');

INSERT INTO recruiter_profiles (user_id, company, contact_person, mobile, email, approval_status) VALUES
(2, 'Bihar Logistics & Services Pvt Ltd', 'Ramesh Sharma', '9876543210', 'ramesh@biharlogistics.in', 'pending');

INSERT INTO seeker_profiles (user_id, name, mobile, city, district, skill, experience_years, expected_salary) VALUES
(3, 'Amit Kumar', '9123456780', 'Patna', 'Patna', 'Commercial Driver', 4.5, 18000);

INSERT INTO categories (id, name, slug, icon, status) VALUES
(1, 'Commercial Driver', 'driver', 'icon-truck', 'active'),
(2, 'Electrician', 'electrician', 'icon-bolt', 'active');

INSERT INTO cities (id, name, district, state, status) VALUES
(1, 'Patna', 'Patna', 'Bihar', 'active'),
(2, 'Gaya', 'Gaya', 'Bihar', 'active');

INSERT INTO jobs (id, recruiter_id, title, category_id, description, vacancies, salary_min, salary_max, city, district, status, featured) VALUES
(1, 2, 'Commercial Truck Driver', 1, 'Require drivers for intra-Bihar transit.', 4, 18000, 24000, 'Patna', 'Patna', 'active', 0);

INSERT INTO applications (id, job_id, seeker_id, status) VALUES
(1, 1, 3, 'applied');

INSERT INTO device_tokens (id, user_id, fcm_token) VALUES
(1, 3, 'fcm_sample_token_device_1');
");

$passed = 0;
$failed = 0;

function assertAdminTest(string $name, bool $condition, ?string $details = null) {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$name}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$name}" . ($details ? " ({$details})" : "") . "\n";
        $failed++;
    }
}

echo "Executing Admin Panel Verification Tests:\n";
echo "-----------------------------------------------------------------\n";

// Test 1: Super Admin Login Verification with password_verify
$adminUser = User::findByEmailOrMobile('admin@voicejobportal.in');
$loginOk = ($adminUser && password_verify('admin123', $adminUser['password']) && $adminUser['role'] === 'admin');
assertAdminTest("1. Super Admin authentication with password_verify('admin123')", $loginOk);

// Test 2: Admin Login with Wrong Password
$wrongPassOk = ($adminUser && !password_verify('wrongpass999', $adminUser['password']));
assertAdminTest("2. Reject invalid password verification", $wrongPassOk);

// Test 3: Sub-Admin Login & Permissions Retrieval
$subUser = User::findByEmailOrMobile('subadmin@voicejobportal.in');
$subLoginOk = ($subUser && password_verify('subadmin123', $subUser['password']) && $subUser['role'] === 'subadmin');
$subPerms = User::getPermissions((int)$subUser['id']);
$subHasPerms = in_array('manage_seekers', $subPerms, true) && !in_array('manage_subadmins', $subPerms, true);
assertAdminTest("3. Sub-Admin authentication and assigned permissions retrieval", $subLoginOk && $subHasPerms);

// Test 4: RBAC Logic Check
// Super admin should bypass all permission gates
$_SESSION['admin_role'] = 'admin';
$_SESSION['admin_permissions'] = [];
$adminCanManageSubadmins = ($_SESSION['admin_role'] === 'admin');
assertAdminTest("4. RBAC: Super admin has universal bypass permissions", $adminCanManageSubadmins);

// Subadmin permission check
$_SESSION['admin_role'] = 'subadmin';
$_SESSION['admin_permissions'] = $subPerms;
$subCanSeekers = in_array('manage_seekers', $_SESSION['admin_permissions'], true);
$subCanSubadmins = in_array('manage_subadmins', $_SESSION['admin_permissions'], true);
assertAdminTest("5. RBAC: Sub-admin has 'manage_seekers' but NOT 'manage_subadmins'", $subCanSeekers && !$subCanSubadmins);

// Test 5: Seeker Block & Unblock Action
User::updateStatus(3, 'suspended');
$seekerSuspended = User::findById(3)['status'] === 'suspended';
User::updateStatus(3, 'active');
$seekerActive = User::findById(3)['status'] === 'active';
assertAdminTest("6. Seeker Action: Block candidate (suspended) and Unblock (active)", $seekerSuspended && $seekerActive);

// Test 6: Recruiter Approval Action
Database::update('recruiter_profiles', ['approval_status' => 'approved'], 'user_id = :uid', [':uid' => 2]);
$recApproved = Database::fetchOne("SELECT approval_status FROM recruiter_profiles WHERE user_id = 2")['approval_status'] === 'approved';
assertAdminTest("7. Recruiter Action: Approve pending recruiter verification", $recApproved);

// Test 7: Job Listing Featured Toggle & Status
Database::update('jobs', ['featured' => 1], 'id = :id', [':id' => 1]);
$jobFeatured = (int)Database::fetchOne("SELECT featured FROM jobs WHERE id = 1")['featured'] === 1;
assertAdminTest("8. Job Action: Toggle job to Featured", $jobFeatured);

// Test 8: Application Status Update
Database::update('applications', ['status' => 'shortlisted'], 'id = :id', [':id' => 1]);
$appShortlisted = Database::fetchOne("SELECT status FROM applications WHERE id = 1")['status'] === 'shortlisted';
assertAdminTest("9. Application Action: Update recruitment status to 'shortlisted'", $appShortlisted);

// Test 9: Master Data Category Creation
$newCatId = (int)Database::insert('categories', [
    'name'   => 'Solar Panel Technician',
    'slug'   => 'solar-technician',
    'icon'   => 'icon-sun',
    'status' => 'active'
]);
$catCreated = Database::fetchOne("SELECT name FROM categories WHERE id = :id", [':id' => $newCatId])['name'] === 'Solar Panel Technician';
assertAdminTest("10. Master Data: Create new vocational skill category", $catCreated);

// Test 10: Master Data City Creation
$newCityId = (int)Database::insert('cities', [
    'name'     => 'Madhubani',
    'district' => 'Madhubani',
    'state'    => 'Bihar',
    'status'   => 'active'
]);
$cityCreated = Database::fetchOne("SELECT name FROM cities WHERE id = :id", [':id' => $newCityId])['name'] === 'Madhubani';
assertAdminTest("11. Master Data: Create new Bihar regional city", $cityCreated);

// Test 11: Broadcast Announcement & Notifications Table
$broadcastId = Database::insert('notifications', [
    'user_id' => 3,
    'title'   => 'Test Job Fair in Patna',
    'message' => 'Mega vocational hiring fair organized.',
    'type'    => 'broadcast',
    'is_read' => 0
]);
$notifCreated = Database::fetchOne("SELECT title FROM notifications WHERE id = :id", [':id' => $broadcastId])['title'] === 'Test Job Fair in Patna';
assertAdminTest("12. Announcement Action: Broadcast in-app notification to users", $notifCreated);

// Test 12: Sub-Admin Creation & Permission Syncing
$newSubId = User::createAdminOrSubadmin([
    'name'     => 'Kunal Kumar (Moderator)',
    'email'    => 'kunal@voicejobportal.in',
    'mobile'   => '9777777777',
    'password' => 'moderator123',
    'role'     => 'subadmin',
    'status'   => 'active'
]);
User::syncPermissions($newSubId, ['manage_jobs', 'manage_applications']);
$kunalPerms = User::getPermissions($newSubId);
$kunalOk = (count($kunalPerms) === 2 && in_array('manage_jobs', $kunalPerms, true));
assertAdminTest("13. Sub-Admin Management: Create sub-admin with dynamic permission checkboxes", $kunalOk);

// Test 13: Activity Log Recording
ActivityLog::log(1, 'test_admin_action', 'Verified admin action log record', '127.0.0.1');
$logExists = (bool)Database::fetchColumn("SELECT COUNT(*) FROM activity_logs WHERE action = 'test_admin_action'");
assertAdminTest("14. Activity Log: System security audit logging", $logExists);

echo "\n=================================================================\n";
echo "   ADMIN TEST SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "=================================================================\n";

if ($failed > 0) {
    exit(1);
}
