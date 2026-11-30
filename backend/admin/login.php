<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (is_admin_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = null;
$msg = $_GET['msg'] ?? null;

if ($msg === 'timeout') {
    $error = 'Your session has expired due to 30 minutes of inactivity. Please log in again.';
} elseif ($msg === 'logged_out') {
    $success = 'You have been successfully logged out.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password   = (string)($_POST['password'] ?? '');

    if (empty($identifier) || empty($password)) {
        $error = 'Please enter both your Email / Mobile and Password.';
    } else {
        $user = \App\Models\User::findByEmailOrMobile($identifier);

        if (!$user) {
            $error = 'Invalid credentials. User not found.';
            \App\Models\ActivityLog::log(null, 'admin_login_failed', "Failed login attempt for identifier: {$identifier}", $_SERVER['REMOTE_ADDR'] ?? null);
        } elseif (!in_array($user['role'], ['admin', 'subadmin'], true)) {
            $error = 'Access denied. Only administrators and sub-administrators can sign in here.';
            \App\Models\ActivityLog::log((int)$user['id'], 'admin_login_forbidden', "Non-admin user {$user['id']} attempted admin login", $_SERVER['REMOTE_ADDR'] ?? null);
        } elseif ($user['status'] !== 'active') {
            $error = 'Your administrator account has been ' . htmlspecialchars($user['status']) . '. Please contact the system administrator.';
        } elseif (empty($user['password']) || !password_verify($password, $user['password'])) {
            $error = 'Invalid password. Please check your credentials.';
            \App\Models\ActivityLog::log((int)$user['id'], 'admin_login_wrong_password', "Wrong password entered for admin {$user['id']}", $_SERVER['REMOTE_ADDR'] ?? null);
        } else {
            // Login successful! Regenerate session ID for security
            session_regenerate_id(true);

            $_SESSION['admin_id'] = (int)$user['id'];
            $_SESSION['admin_name'] = $user['name'] ?: ($user['role'] === 'admin' ? 'Super Admin' : 'Sub Admin');
            $_SESSION['admin_email'] = $user['email'] ?? '';
            $_SESSION['admin_mobile'] = $user['mobile'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['admin_permissions'] = \App\Models\User::getPermissions((int)$user['id']);
            $_SESSION['admin_last_activity'] = time();

            \App\Models\ActivityLog::log((int)$user['id'], 'admin_login_success', "Admin {$user['name']} logged in successfully", $_SERVER['REMOTE_ADDR'] ?? null);

            $redirect = $_GET['redirect'] ?? 'index.php';
            // Prevent open redirect vulnerabilities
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
    <title>Sign In - Voice Job Portal Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 440px;
            overflow: hidden;
        }
        .login-header {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 2rem 2rem 1.5rem;
            text-align: center;
        }
        .login-body {
            padding: 2rem;
        }
        .form-control { border-radius: 0.6rem; }
        .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 0.25rem rgba(99, 102, 241, 0.18);
        }
        .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            border: none;
            padding: 0.8rem;
            font-weight: 600;
            border-radius: 0.6rem;
            box-shadow: 0 8px 18px -6px rgba(79, 70, 229, 0.5);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #4338ca, #4f46e5);
        }
        .login-header .bg-primary {
            background: linear-gradient(135deg, #4f46e5, #818cf8) !important;
            box-shadow: 0 8px 18px -6px rgba(79, 70, 229, 0.6);
        }
        .text-primary { color: #4f46e5 !important; }
        .demo-box {
            background-color: #f1f5f9;
            border: 1px dashed #cbd5e1;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="login-card mx-auto">
        <div class="login-header">
            <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle mb-3" style="width: 52px; height: 52px;">
                <i class="bi bi-mic-fill fs-3"></i>
            </div>
            <h4 class="fw-bold mb-1">Voice Job Portal</h4>
            <p class="text-muted small mb-0">Stage 2 Administration Control Panel</p>
        </div>

        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small d-flex align-items-center mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success py-2 small d-flex align-items-center mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <div><?= e($success) ?></div>
                </div>
            <?php endif; ?>

            <form action="login.php<?= isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" method="POST">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="identifier" class="form-label fw-semibold small">Email or Mobile Number</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="identifier" name="identifier" 
                               value="<?= e($_POST['identifier'] ?? 'admin@voicejobportal.in') ?>" 
                               placeholder="e.g. admin@voicejobportal.in or 9999999999" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label fw-semibold small mb-0">Password</label>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" 
                               value="<?= e($_POST['password'] ?? 'admin123') ?>" 
                               placeholder="Enter your password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 shadow-sm mb-3">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Dashboard
                </button>
            </form>

            <div class="demo-box mt-3 text-secondary">
                <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle me-1 text-primary"></i>Demo Credentials:</div>
                <div><strong>Super Admin:</strong> <code>admin@voicejobportal.in</code> / <code>admin123</code></div>
                <div><strong>Sub Admin:</strong> <code>subadmin@voicejobportal.in</code> / <code>subadmin123</code></div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
