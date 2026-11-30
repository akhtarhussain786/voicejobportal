<?php
declare(strict_types=1);

$subId = (int)($_GET['id'] ?? 0);
$isEdit = ($subId > 0);
$pageTitle = $isEdit ? 'Edit Sub-Admin & Permissions' : 'Create New Sub-Admin';

require_once __DIR__ . '/includes/auth.php';
require_permission('manage_subadmins');

use App\Core\Database;
use App\Models\User;
use App\Models\ActivityLog;

// Available system permissions
$allPermissions = [
    'manage_seekers'      => ['label' => 'Manage Job Seekers', 'desc' => 'View full profiles, block/unblock candidates, delete, and export CSV/Excel.'],
    'manage_recruiters'   => ['label' => 'Manage Recruiters', 'desc' => 'Verify employer registration, approve/reject/suspend hiring companies, and inspect posted jobs.'],
    'manage_jobs'         => ['label' => 'Moderate Job Listings', 'desc' => 'Approve, edit, pause, close, feature, and remove job advertisements.'],
    'manage_applications' => ['label' => 'Manage Applications', 'desc' => 'View all platform applications, update recruitment stages (shortlisted, hired, rejected).'],
    'manage_master'       => ['label' => 'Master Data Management', 'desc' => 'Create and edit vocational skill categories, icons, and Bihar cities/districts.'],
    'send_announcements'  => ['label' => 'Broadcast Announcements', 'desc' => 'Send in-app notifications and trigger mobile FCM push alerts.'],
    'manage_subadmins'    => ['label' => 'Sub-Admin & RBAC Control', 'desc' => 'Create and modify other sub-administrator accounts and permissions.'],
    'view_logs'           => ['label' => 'Activity Logs & Analytics', 'desc' => 'Inspect administrative audit trails, security logs, and platform reports.'],
];

$user = null;
$assignedPermissions = [];

if ($isEdit) {
    $user = User::findById($subId);
    if (!$user || $user['role'] !== 'subadmin') {
        set_flash('danger', 'Sub-admin user not found.');
        header('Location: subadmins.php');
        exit;
    }
    $assignedPermissions = User::getPermissions($subId);
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $mobile   = preg_replace('/[^\d]/', '', (string)($_POST['mobile'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $status   = $_POST['status'] ?? 'active';
    $perms    = (array)($_POST['permissions'] ?? []);

    if (empty($name) || empty($email) || empty($mobile)) {
        set_flash('danger', 'Name, email, and mobile number are required.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Please enter a valid email address.');
    } elseif (strlen($mobile) !== 10) {
        set_flash('danger', 'Mobile number must be exactly 10 digits.');
    } elseif (!$isEdit && empty($password)) {
        set_flash('danger', 'Password is required when creating a new sub-admin.');
    } else {
        if ($isEdit) {
            // Check unique email/mobile excluding current
            $existing = Database::fetchOne("SELECT id FROM users WHERE (email = :e OR mobile = :m) AND id != :id LIMIT 1", [
                ':e' => $email, ':m' => $mobile, ':id' => $subId
            ]);
            if ($existing) {
                set_flash('danger', 'Another user with this email or mobile already exists.');
            } else {
                $updateData = [
                    'name'   => $name,
                    'email'  => $email,
                    'mobile' => $mobile,
                    'status' => $status,
                ];
                if (!empty($password)) {
                    $updateData['password'] = $password;
                }
                User::updateAdmin($subId, $updateData);
                User::syncPermissions($subId, $perms);

                ActivityLog::log(current_admin()['id'], 'edit_subadmin', "Updated sub-admin #{$subId} ({$name}) permissions", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Sub-admin '{$name}' updated successfully.");
                header('Location: subadmins.php');
                exit;
            }
        } else {
            // Create New Subadmin
            $existing = Database::fetchOne("SELECT id FROM users WHERE email = :e OR mobile = :m LIMIT 1", [
                ':e' => $email, ':m' => $mobile
            ]);
            if ($existing) {
                set_flash('danger', 'A user with this email or mobile already exists.');
            } else {
                $newId = User::createAdminOrSubadmin([
                    'name'     => $name,
                    'email'    => $email,
                    'mobile'   => $mobile,
                    'password' => $password,
                    'role'     => 'subadmin',
                    'status'   => $status,
                ]);
                User::syncPermissions($newId, $perms);

                ActivityLog::log(current_admin()['id'], 'create_subadmin', "Created new sub-admin #{$newId} ({$name})", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Sub-admin '{$name}' created successfully with assigned permissions.");
                header('Location: subadmins.php');
                exit;
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="subadmins.php">Sub-Admins</a></li>
                <li class="breadcrumb-item active"><?= $isEdit ? 'Edit #' . $subId : 'New Sub-Admin' ?></li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0"><?= $isEdit ? 'Configure Sub-Admin: ' . e($user['name']) : 'Create Sub-Administrator' ?></h3>
    </div>
    <div class="mt-2 mt-md-0">
        <a href="subadmins.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    </div>
</div>

<div class="card table-card mb-4" style="max-width: 900px;">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-shield-lock text-primary me-2"></i>Account Credentials & Granular RBAC Permissions</h6>
    </div>
    <div class="card-body p-4">
        <form method="POST" action="subadmin-edit.php<?= $isEdit ? '?id=' . $subId : '' ?>">
            <?= csrf_field() ?>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= e($user['name'] ?? $_POST['name'] ?? '') ?>" placeholder="e.g. Priya Verma" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Work Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="<?= e($user['email'] ?? $_POST['email'] ?? '') ?>" placeholder="e.g. priya@voicejobportal.in" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">10-Digit Mobile Number <span class="text-danger">*</span></label>
                    <input type="text" name="mobile" class="form-control" value="<?= e($user['mobile'] ?? $_POST['mobile'] ?? '') ?>" placeholder="e.g. 9888888888" maxlength="10" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Account Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($user['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active (Can Sign In)</option>
                        <option value="suspended" <?= ($user['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended (Access Blocked)</option>
                    </select>
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-semibold small">
                        Password <?= $isEdit ? '<span class="text-muted fw-normal">(Leave blank to keep current password)</span>' : '<span class="text-danger">*</span>' ?>
                    </label>
                    <input type="password" name="password" class="form-control" placeholder="<?= $isEdit ? 'Enter new password if changing' : 'Enter strong password (min 6 characters)' ?>" <?= $isEdit ? '' : 'required' ?>>
                </div>
            </div>

            <!-- Permission Checkboxes Section -->
            <div class="mb-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold text-dark mb-0"><i class="bi bi-key-fill text-warning me-2"></i>Assigned Module Permissions</h6>
                    <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" id="selectAllBtn">Select All</button>
                </div>
                <p class="text-muted small mb-3">Check each module this sub-administrator is authorized to view or manage.</p>

                <div class="row g-3">
                    <?php foreach ($allPermissions as $permKey => $pInfo): ?>
                        <?php $isChecked = in_array($permKey, $assignedPermissions, true); ?>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="form-check">
                                    <input class="form-check-input perm-checkbox" type="checkbox" name="permissions[]" value="<?= e($permKey) ?>" id="perm_<?= e($permKey) ?>" <?= $isChecked ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold text-dark" for="perm_<?= e($permKey) ?>">
                                        <?= e($pInfo['label']) ?>
                                    </label>
                                    <div class="text-muted small mt-1"><?= e($pInfo['desc']) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pt-3 border-top d-flex gap-2 justify-content-end">
                <a href="subadmins.php" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-shield-check me-1"></i><?= $isEdit ? 'Save Changes' : 'Create Sub-Admin' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAllBtn = document.getElementById('selectAllBtn');
    let allSelected = false;
    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            const checkboxes = document.querySelectorAll('.perm-checkbox');
            allSelected = !allSelected;
            checkboxes.forEach(cb => cb.checked = allSelected);
            selectAllBtn.textContent = allSelected ? 'Deselect All' : 'Select All';
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
