<?php
declare(strict_types=1);

/**
 * Voice-First Job Portal - Recruiter Authentication, Session & Security Layer
 */

// Load Composer Autoloader and Config
$autoloader = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (file_exists($autoloader)) {
    require_once $autoloader;
}
require_once dirname(__DIR__, 2) . '/config/config.php';

use App\Core\Database;
use App\Models\User;
use App\Models\RecruiterProfile;
use App\Models\ActivityLog;

// 1. Secure Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

// 2. Session Timeout Enforcement (30 Minutes = 1800 Seconds)
const RECRUITER_SESSION_TIMEOUT = 1800;

function check_recruiter_session_timeout(): void {
    if (isset($_SESSION['recruiter_id'])) {
        if (isset($_SESSION['recruiter_last_activity']) && (time() - $_SESSION['recruiter_last_activity'] > RECRUITER_SESSION_TIMEOUT)) {
            ActivityLog::log((int)$_SESSION['recruiter_id'], 'recruiter_session_timeout', 'Recruiter session timed out due to 30 mins inactivity', $_SERVER['REMOTE_ADDR'] ?? null);

            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
            }
            session_destroy();

            header('Location: login.php?msg=timeout');
            exit;
        }
        $_SESSION['recruiter_last_activity'] = time();
    }
}

check_recruiter_session_timeout();

// 3. Authentication Checks
function is_recruiter_logged_in(): bool {
    return isset($_SESSION['recruiter_id']) && ($_SESSION['recruiter_role'] ?? '') === 'recruiter';
}

function current_recruiter(): ?array {
    if (!is_recruiter_logged_in()) {
        return null;
    }

    $userId = (int)$_SESSION['recruiter_id'];
    $profile = RecruiterProfile::findByUserId($userId);

    return [
        'id'              => $userId,
        'company'         => $profile['company'] ?? ($_SESSION['recruiter_company'] ?? 'My Company'),
        'contact_person'  => $profile['contact_person'] ?? ($_SESSION['recruiter_name'] ?? 'Recruiter'),
        'mobile'          => $profile['mobile'] ?? ($_SESSION['recruiter_mobile'] ?? ''),
        'email'           => $profile['email'] ?? ($_SESSION['recruiter_email'] ?? ''),
        'id_proof'        => $profile['id_proof'] ?? null,
        'approval_status' => $profile['approval_status'] ?? ($_SESSION['recruiter_approval_status'] ?? 'pending'),
        'user_status'     => $profile['user_status'] ?? 'active',
    ];
}

function require_recruiter(): void {
    if (!is_recruiter_logged_in()) {
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function require_approved_recruiter(): void {
    require_recruiter();
    $recruiter = current_recruiter();
    if (!$recruiter || $recruiter['approval_status'] !== 'approved') {
        header('Location: pending.php');
        exit;
    }
    if ($recruiter['user_status'] === 'suspended' || $recruiter['user_status'] === 'blocked') {
        header('Location: pending.php?status=suspended');
        exit;
    }
}

// 4. CSRF Protection
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function validate_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('CSRF token validation failed. Please refresh the page and try again.');
    }
}

// 5. Flash Messaging
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message,
    ];
}

function display_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        $alertClass = match ($flash['type']) {
            'success' => 'alert-success',
            'danger', 'error' => 'alert-danger',
            'warning' => 'alert-warning',
            default => 'alert-info',
        };

        echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show shadow-sm" role="alert">';
        echo '<i class="bi bi-info-circle-fill me-2"></i>' . htmlspecialchars($flash['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}

// 6. Safe HTML Output Helper
if (!function_exists('e')) {
    function e(?string $string): string {
        return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
