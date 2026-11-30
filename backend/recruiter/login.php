<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (is_recruiter_logged_in()) {
    $recruiter = current_recruiter();
    if ($recruiter && $recruiter['approval_status'] === 'approved') {
        header('Location: index.php');
        exit;
    } else {
        header('Location: pending.php');
        exit;
    }
}

use App\Models\User;
use App\Models\RecruiterProfile;
use App\Models\ActivityLog;

$error = null;
$msg = $_GET['msg'] ?? null;

if ($msg === 'timeout') {
    $error = 'Your session has expired due to 30 minutes of inactivity. Please log in again.';
} elseif ($msg === 'logged_out') {
    $success = 'You have been successfully signed out.';
} elseif ($msg === 'password_reset') {
    $success = 'Your password has been reset successfully. Please log in with your new password.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password   = (string)($_POST['password'] ?? '');

    if (empty($identifier) || empty($password)) {
        $error = 'Please enter both your Email / Mobile and Password.';
    } else {
        $user = User::findByEmailOrMobile($identifier);

        if (!$user) {
            $error = 'Invalid credentials. No employer account found with that email or mobile.';
            ActivityLog::log(null, 'recruiter_login_failed', "Failed login for identifier: {$identifier}", $_SERVER['REMOTE_ADDR'] ?? null);
        } elseif ($user['role'] !== 'recruiter') {
            $error = 'Access denied. This portal is strictly for registered employers and recruiters.';
            ActivityLog::log((int)$user['id'], 'recruiter_login_forbidden', "Non-recruiter user {$user['id']} tried recruiter login", $_SERVER['REMOTE_ADDR'] ?? null);
        } elseif (empty($user['password']) || !password_verify($password, $user['password'])) {
            $error = 'Invalid password. Please check your password or use forgot password.';
            ActivityLog::log((int)$user['id'], 'recruiter_wrong_password', "Wrong password for recruiter {$user['id']}", $_SERVER['REMOTE_ADDR'] ?? null);
        } else {
            // Fetch recruiter profile
            $profile = RecruiterProfile::findByUserId((int)$user['id']);

            // Session regeneration
            session_regenerate_id(true);

            $_SESSION['recruiter_id'] = (int)$user['id'];
            $_SESSION['recruiter_name'] = $profile['contact_person'] ?? ($user['name'] ?: 'Recruiter');
            $_SESSION['recruiter_company'] = $profile['company'] ?? 'My Company';
            $_SESSION['recruiter_email'] = $profile['email'] ?? ($user['email'] ?? '');
            $_SESSION['recruiter_mobile'] = $user['mobile'];
            $_SESSION['recruiter_role'] = 'recruiter';
            $_SESSION['recruiter_approval_status'] = $profile['approval_status'] ?? 'pending';
            $_SESSION['recruiter_last_activity'] = time();

            ActivityLog::log((int)$user['id'], 'recruiter_login_success', "Recruiter logged in", $_SERVER['REMOTE_ADDR'] ?? null);

            // Check approval status
            if (($profile['approval_status'] ?? '') !== 'approved') {
                header('Location: pending.php');
                exit;
            }

            $redirect = $_GET['redirect'] ?? 'index.php';
            if (!str_starts_with($redirect, '/') && !str_starts_with($redirect, 'index.php') && !str_ends_with($redirect, '.php')) {
                $redirect = 'index.php';
            }

            header('Location: ' . $redirect);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recruiter Sign In - Voice Job Portal</title>
    <!-- Bootstrap 5.3.2 CSS -->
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
        .login-card {
            background: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }
        .login-header {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 2.25rem 2rem 1.75rem;
            text-align: center;
        }
        .login-body {
            padding: 2rem;
        }
        .form-control:focus {
            border-color: #059669;
            box-shadow: 0 0 0 0.25rem rgba(5, 150, 105, 0.15);
        }
        .btn-brand {
            background-color: #059669;
            border-color: #059669;
            color: #ffffff;
            padding: 0.75rem;
            font-weight: 600;
        }
        .btn-brand:hover {
            background-color: #047857;
            border-color: #047857;
            color: #ffffff;
        }
        .demo-box {
            background-color: #f0fdf4;
            border: 1px dashed #86efac;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-3 p-3 mb-3" style="width: 56px; height: 56px;">
            <i class="bi bi-briefcase-fill fs-3"></i>
        </div>
        <h4 class="fw-bold text-dark mb-1">Employer Sign In</h4>
        <p class="text-muted small mb-0">Access your dashboard to post jobs and review applicants.</p>
    </div>

    <div class="login-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm small py-2" role="alert">
                <i class="bi bi-exclamation-circle-fill me-1"></i> <?= e($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm small py-2" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> <?= e($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php<?= !empty($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label small fw-semibold text-dark">Email Address or Mobile Number</label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                    <input type="text" name="identifier" class="form-control" placeholder="ramesh@biharlogistics.in or 9876543210" value="<?= e($_POST['identifier'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label small fw-semibold text-dark mb-0">Password</label>
                    <a href="forgot-password.php" class="small text-decoration-none" style="color: #059669;">Forgot Password?</a>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-brand w-100 shadow-sm">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Recruiter Panel
                </button>
            </div>
        </form>

        <div class="demo-box mt-4">
            <span class="fw-semibold text-success d-block mb-1"><i class="bi bi-key-fill me-1"></i>Seeded Recruiter Demo:</span>
            <div class="d-flex justify-content-between">
                <span>Login: <code>9876543210</code></span>
                <span>Pass: <code>recruiter123</code></span>
            </div>
        </div>

        <div class="text-center mt-4 pt-3 border-top">
            <span class="text-muted small">New employer? </span>
            <a href="register.php" class="small fw-semibold text-decoration-none" style="color: #059669;">Register Your Company</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
