<?php
declare(strict_types=1);

$pageTitle = 'Change Password';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

use App\Models\User;
use App\Models\ActivityLog;

$recruiterId = (int)$recruiter['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword     = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $errors[] = 'All password fields are required.';
    } elseif (strlen($newPassword) < 6) {
        $errors[] = 'New password must be at least 6 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = 'New password and confirm password do not match.';
    } else {
        $user = User::findById($recruiterId);
        // If user has a password, verify it
        $row = \App\Core\Database::fetchOne("SELECT password FROM users WHERE id = :id", [':id' => $recruiterId]);
        if (empty($row['password']) || !password_verify($currentPassword, $row['password'])) {
            $errors[] = 'Incorrect current password.';
        } else {
            User::updatePassword($recruiterId, $newPassword);
            ActivityLog::log($recruiterId, 'recruiter_change_password', "Changed account password", $_SERVER['REMOTE_ADDR'] ?? null);

            set_flash('success', 'Your password has been updated successfully.');
            header('Location: change-password.php');
            exit;
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1 text-dark">Security Settings</h3>
                <p class="text-muted mb-0">Update your account login password.</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm mb-4">
                <ul class="mb-0 small ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card table-card mb-4">
            <div class="card-header">
                <span class="fw-bold text-dark"><i class="bi bi-shield-lock-fill text-success me-2"></i>Change Password</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="change-password.php">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">New Password <span class="text-danger">*</span></label>
                        <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
                    </div>

                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-brand w-100 shadow-sm">
                            <i class="bi bi-key-fill me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
