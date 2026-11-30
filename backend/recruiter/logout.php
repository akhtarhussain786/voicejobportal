<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Models\ActivityLog;

if (isset($_SESSION['recruiter_id'])) {
    ActivityLog::log((int)$_SESSION['recruiter_id'], 'recruiter_logout', 'Recruiter signed out', $_SERVER['REMOTE_ADDR'] ?? null);
}

// Clear all recruiter session keys
unset(
    $_SESSION['recruiter_id'],
    $_SESSION['recruiter_name'],
    $_SESSION['recruiter_company'],
    $_SESSION['recruiter_email'],
    $_SESSION['recruiter_mobile'],
    $_SESSION['recruiter_role'],
    $_SESSION['recruiter_approval_status'],
    $_SESSION['recruiter_last_activity']
);

// If no other sessions (like admin), fully destroy session
if (empty($_SESSION['admin_id'])) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
}

header('Location: login.php?msg=logged_out');
exit;
