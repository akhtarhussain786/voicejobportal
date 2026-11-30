<?php
declare(strict_types=1);

/**
 * Voice-First Job Portal - Admin Authentication, Session & Security Layer
 */

// Load Composer Autoloader and Config
$autoloader = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (file_exists($autoloader)) {
    require_once $autoloader;
}
require_once dirname(__DIR__, 2) . '/config/config.php';

use App\Core\Database;
use App\Models\User;
use App\Models\ActivityLog;

// 1. Secure Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    // 30 minute session cookie life
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

// 2. Session Timeout Enforcement (30 Minutes = 1800 Seconds)
const ADMIN_SESSION_TIMEOUT = 1800;

function check_session_timeout(): void {
    if (isset($_SESSION['admin_id'])) {
        if (isset($_SESSION['admin_last_activity']) && (time() - $_SESSION['admin_last_activity'] > ADMIN_SESSION_TIMEOUT)) {
            // Log session expiration
            ActivityLog::log((int)$_SESSION['admin_id'], 'admin_session_timeout', 'Session timed out due to 30 mins inactivity', $_SERVER['REMOTE_ADDR'] ?? null);

            // Clear session data
            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
            }
            session_destroy();

            header('Location: login.php?msg=timeout');
            exit;
        }
        $_SESSION['admin_last_activity'] = time();
    }
}

check_session_timeout();

// 3. Authentication Checks
function is_admin_logged_in(): bool {
    return isset($_SESSION['admin_id']) && in_array($_SESSION['admin_role'] ?? '', ['admin', 'subadmin'], true);
}

function current_admin(): ?array {
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id'          => (int)$_SESSION['admin_id'],
        'name'        => $_SESSION['admin_name'] ?? 'Admin',
        'email'       => $_SESSION['admin_email'] ?? '',
        'mobile'      => $_SESSION['admin_mobile'] ?? '',
        'role'        => $_SESSION['admin_role'] ?? 'subadmin',
        'permissions' => $_SESSION['admin_permissions'] ?? [],
    ];
}

function require_login(): void {
    if (!is_admin_logged_in()) {
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

// 4. Role-Based Access Control (RBAC)
function is_super_admin(): bool {
    return ($_SESSION['admin_role'] ?? '') === 'admin';
}

function has_permission(string $permission): bool {
    if (is_super_admin()) {
        return true;
    }
    $permissions = $_SESSION['admin_permissions'] ?? [];
    return in_array($permission, $permissions, true);
}

function require_permission(string $permission): void {
    require_login();
    if (!has_permission($permission)) {
        http_response_code(403);
        include __DIR__ . '/403.php';
        exit;
    }
}

// 5. CSRF Protection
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

// 6. Flash Messaging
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

// 7. Sanitization & Formatting Helpers
function e(mixed $str): string {
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_date(?string $dt): string {
    if (!$dt) return 'N/A';
    return date('d M Y, h:i A', strtotime($dt));
}

function format_currency(int|float|null $amount): string {
    if ($amount === null || $amount <= 0) return '₹0';
    return '₹' . number_format((float)$amount, 0);
}

function status_badge(string $status): string {
    $class = match (strtolower($status)) {
        'active', 'approved', 'hired' => 'bg-success',
        'pending', 'applied' => 'bg-warning text-dark',
        'suspended', 'rejected', 'closed' => 'bg-danger',
        'shortlisted' => 'bg-info text-dark',
        'paused', 'inactive' => 'bg-secondary',
        default => 'bg-light text-dark',
    };
    return '<span class="badge ' . $class . ' text-uppercase px-2 py-1">' . htmlspecialchars(ucfirst($status)) . '</span>';
}
