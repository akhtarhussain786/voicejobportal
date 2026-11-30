<?php
declare(strict_types=1);

$pageTitle = 'Sub-Admin Management & Permissions';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_subadmins');

use App\Core\Database;
use App\Models\User;
use App\Models\ActivityLog;

// 1. Handle POST Actions (Toggle Status / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';
    $subId  = (int)($_POST['subadmin_id'] ?? 0);

    if ($subId > 0) {
        $sub = User::findById($subId);
        if ($sub && $sub['role'] === 'subadmin') {
            if ($action === 'toggle_status') {
                $newStatus = ($sub['status'] === 'active') ? 'suspended' : 'active';
                User::updateStatus($subId, $newStatus);
                ActivityLog::log(current_admin()['id'], 'toggle_subadmin_status', "Set sub-admin #{$subId} status to {$newStatus}", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Sub-admin #{$subId} status updated to {$newStatus}.");
            } elseif ($action === 'delete') {
                User::delete($subId);
                ActivityLog::log(current_admin()['id'], 'delete_subadmin', "Deleted sub-admin #{$subId} ({$sub['name']})", $_SERVER['REMOTE_ADDR']);
                set_flash('danger', "Sub-admin #{$subId} has been deleted.");
            }
        }
    }
    header('Location: subadmins.php');
    exit;
}

// Fetch all subadmins
$subadmins = User::listSubadmins();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Sub-Administrator Management & RBAC</h3>
        <p class="text-muted mb-0">Control delegated access with granular permission checkboxes for portal managers.</p>
    </div>
    <div class="mt-2 mt-md-0">
        <a href="subadmin-edit.php" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus-fill me-1"></i>Create New Sub-Admin
        </a>
    </div>
</div>

<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0">Delegated Sub-Administrators (<?= count($subadmins) ?>)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Administrator Name</th>
                        <th>Email & Mobile</th>
                        <th>Assigned RBAC Permissions</th>
                        <th>Account Status</th>
                        <th>Created At</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subadmins)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No sub-administrators configured yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($subadmins as $sub): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 36px; height: 36px;">
                                            <?= strtoupper(substr($sub['name'] ?: 'S', 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?= e($sub['name']) ?></div>
                                            <small class="text-muted">Staff ID: #<?= $sub['id'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><i class="bi bi-envelope text-muted me-1"></i><?= e($sub['email']) ?></div>
                                    <small class="text-muted"><i class="bi bi-telephone text-muted me-1"></i><?= e($sub['mobile']) ?></small>
                                </td>
                                <td>
                                    <?php if (empty($sub['permissions'])): ?>
                                        <span class="badge bg-secondary-subtle text-secondary">No Permissions</span>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap gap-1" style="max-width: 380px;">
                                            <?php foreach ($sub['permissions'] as $perm): ?>
                                                <span class="badge bg-light text-dark border" style="font-size: 0.72rem;">
                                                    <i class="bi bi-shield-check text-success me-1"></i><?= e($perm) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= status_badge($sub['status']) ?></td>
                                <td class="small text-muted"><?= format_date($sub['created_at']) ?></td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <a href="subadmin-edit.php?id=<?= $sub['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit Permissions & Password">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form method="POST" action="subadmins.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="subadmin_id" value="<?= $sub['id'] ?>">
                                            <button type="submit" class="btn btn-sm <?= $sub['status'] === 'active' ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= $sub['status'] === 'active' ? 'Suspend Access' : 'Activate' ?>">
                                                <i class="bi bi-<?= $sub['status'] === 'active' ? 'slash-circle' : 'check-circle' ?>"></i>
                                            </button>
                                        </form>

                                        <form method="POST" action="subadmins.php" class="d-inline" onsubmit="return confirm('Delete sub-admin <?= e($sub['name']) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="subadmin_id" value="<?= $sub['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
