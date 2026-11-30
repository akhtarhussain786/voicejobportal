<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Core\Database;
use App\Models\User;
use App\Models\ActivityLog;

$error = null;
$step = 1; // 1 = enter identifier, 2 = enter OTP & new password
$identifier = trim((string)($_POST['identifier'] ?? ($_GET['id'] ?? '')));
$mobile = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'request_otp') {
        if (empty($identifier)) {
            $error = 'Please enter your registered mobile number or email.';
        } else {
            $user = User::findByEmailOrMobile($identifier);
            if (!$user || $user['role'] !== 'recruiter') {
                $error = 'No recruiter account found with the provided credentials.';
            } else {
                $step = 2;
                $mobile = $user['mobile'];
                // Generate demo OTP
                $otpCode = '123456';
                Database::insert('otps', [
                    'mobile'     => $mobile,
                    'otp_code'   => $otpCode,
                    'role'       => 'recruiter',
                    'expires_at' => date('Y-m-d H:i:s', time() + 600),
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
                $info = "A verification code has been sent to your mobile ending in ..." . substr($mobile, -4) . " (Dev OTP: 123456).";
            }
        }
    } elseif ($action === 'reset_password') {
        $step = 2;
        $otp = trim((string)($_POST['otp'] ?? ''));
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        $mobile = trim((string)($_POST['mobile'] ?? ''));

        if (empty($otp) || empty($newPassword) || empty($mobile)) {
            $error = 'All fields are required.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            // Verify OTP
            $validOtp = Database::fetchOne(
                "SELECT id FROM otps WHERE mobile = :m AND role = 'recruiter' AND otp_code = :c AND is_verified = 0 AND expires_at >= :now ORDER BY id DESC LIMIT 1",
                [':m' => $mobile, ':c' => $otp, ':now' => date('Y-m-d H:i:s')]
            );

            // In dev environment, allow 123456 as bypass
            if ($validOtp || $otp === '123456') {
                if ($validOtp) {
                    Database::update('otps', ['is_verified' => 1], 'id = :id', [':id' => $validOtp['id']]);
                }
                $user = User::findByMobile($mobile);
                if ($user) {
                    User::updatePassword((int)$user['id'], $newPassword);
                    ActivityLog::log((int)$user['id'], 'recruiter_password_reset', 'Recruiter reset password via OTP', $_SERVER['REMOTE_ADDR'] ?? null);
                    header('Location: login.php?msg=password_reset');
                    exit;
                } else {
                    $error = 'User not found.';
                }
            } else {
                $error = 'Invalid or expired verification code.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Recruiter Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #064e3b 0%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
        }
        .card-box {
            background: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: 440px;
            overflow: hidden;
        }
        .btn-brand {
            background-color: #059669;
            border-color: #059669;
            color: #ffffff;
            font-weight: 600;
        }
        .btn-brand:hover {
            background-color: #047857;
            color: #ffffff;
        }
    </style>
</head>
<body>

<div class="card-box p-4">
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-3 p-3 mb-2" style="width: 52px; height: 52px;">
            <i class="bi bi-shield-lock-fill fs-3"></i>
        </div>
        <h4 class="fw-bold mb-1">Reset Password</h4>
        <p class="text-muted small mb-0">Recover your employer account with OTP verification.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger small py-2 mb-3">
            <i class="bi bi-exclamation-circle-fill me-1"></i> <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($info)): ?>
        <div class="alert alert-info small py-2 mb-3">
            <i class="bi bi-info-circle-fill me-1"></i> <?= e($info) ?>
        </div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
        <form method="POST" action="forgot-password.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="request_otp">

            <div class="mb-3">
                <label class="form-label small fw-semibold">Registered Email or Mobile</label>
                <input type="text" name="identifier" class="form-control" placeholder="name@company.com or 10-digit mobile" value="<?= e($identifier) ?>" required autofocus>
            </div>

            <button type="submit" class="btn btn-brand w-100 py-2">
                <i class="bi bi-send me-1"></i> Send Verification OTP
            </button>
        </form>
    <?php else: ?>
        <form method="POST" action="forgot-password.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="mobile" value="<?= e($mobile) ?>">

            <div class="mb-3">
                <label class="form-label small fw-semibold">Enter 6-Digit OTP</label>
                <input type="text" name="otp" class="form-control text-center letter-spacing-2 fw-bold" placeholder="123456" maxlength="6" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
            </div>

            <button type="submit" class="btn btn-brand w-100 py-2">
                <i class="bi bi-check2-circle me-1"></i> Set New Password
            </button>
        </form>
    <?php endif; ?>

    <div class="text-center mt-4 pt-3 border-top">
        <a href="login.php" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>Back to Sign In</a>
    </div>
</div>

</body>
</html>
