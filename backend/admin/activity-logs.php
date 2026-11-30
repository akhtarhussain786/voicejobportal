<?php
declare(strict_types=1);

$pageTitle = 'Activity & Audit Logs';
require_once __DIR__ . '/includes/auth.php';
require_permission('view_logs');

use App\Core\Database;
use App\Models\ActivityLog;

// 1. Handle Clear Logs (Super Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_old') {
    validate_csrf();
    if (is_super_admin()) {
        Database::run("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        ActivityLog::log(current_admin()['id'], 'purge_activity_logs', "Purged activity logs older than 30 days", $_SERVER['REMOTE_ADDR']);
        set_flash('success', "Archived logs older than 30 days purged.");
    } else {
        set_flash('danger', "Only the Super Administrator can purge audit logs.");
    }
    header('Location: activity-logs.php');
    exit;
}

// 2. Filters
$filterAction = trim($_GET['action'] ?? '');
$conditions = ["1=1"];
$params = [];

if ($filterAction !== '') {
    $conditions[] = "al.action LIKE :act";
    $params[':act'] = "%{$filterAction}%";
}

$whereSql = implode(' AND ', $conditions);

$sql = "SELECT al.*, u.mobile, u.email, u.name as user_name, u.role as user_role
        FROM activity_logs al
        LEFT JOIN users u ON u.id = al.user_id
        WHERE {$whereSql}
        ORDER BY al.created_at DESC
        LIMIT 200";

$logs = Database::fetchAll($sql, $params);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Administrative Activity & Security Audit Logs</h3>
        <p class="text-muted mb-0">Full forensic audit trail of logins, administrative actions, and status modifications.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <?php if (is_super_admin()): ?>
            <form method="POST" action="activity-logs.php" onsubmit="return confirm('Purge audit logs older than 30 days?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear_old">
                <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-archive me-1"></i>Purge >30d Logs</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
        <h6 class="fw-bold mb-0">System Log Entries (Latest <?= count($logs) ?>)</h6>
        <span class="badge bg-light text-muted border">Real-time recording</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Log ID</th>
                        <th>User / Operator</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Details & Payload</th>
                        <th>IP Address</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><span class="font-monospace small">#<?= $log['id'] ?></span></td>
                            <td>
                                <?php if ($log['user_id']): ?>
                                    <div class="fw-semibold text-dark"><?= e($log['user_name'] ?: 'User #' . $log['user_id']) ?></div>
                                    <small class="text-muted"><?= e($log['mobile'] ?: $log['email']) ?></small>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary">System / Guest</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($log['user_role']): ?>
                                    <span class="badge bg-light text-dark border"><?= e(ucfirst($log['user_role'])) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 0.75rem;">
                                    <?= e($log['action']) ?>
                                </span>
                            </td>
                            <td class="small" style="max-width: 320px;">
                                <div class="text-truncate" title="<?= e($log['details']) ?>">
                                    <?= e($log['details'] ?: '-') ?>
                                </div>
                            </td>
                            <td><span class="font-monospace small text-muted"><?= e($log['ip_address'] ?: '127.0.0.1') ?></span></td>
                            <td class="small text-muted"><?= format_date($log['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
