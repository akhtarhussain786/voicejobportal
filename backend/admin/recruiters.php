<?php
declare(strict_types=1);

$pageTitle = 'Recruiters';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_recruiters');

use App\Core\Database;
use App\Models\User;
use App\Models\ActivityLog;

// Handle Actions (Approve / Reject / Suspend / Activate)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($userId > 0) {
        $targetUser = User::findById($userId);
        if ($targetUser && $targetUser['role'] === 'recruiter') {
            if ($action === 'approve') {
                Database::update('recruiter_profiles', ['approval_status' => 'approved'], 'user_id = :uid', [':uid' => $userId]);
                User::updateStatus($userId, 'active');
                ActivityLog::log(current_admin()['id'], 'approve_recruiter', "Approved recruiter #{$userId}", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Recruiter has been approved and activated.");
            } elseif ($action === 'reject') {
                Database::update('recruiter_profiles', ['approval_status' => 'rejected'], 'user_id = :uid', [':uid' => $userId]);
                ActivityLog::log(current_admin()['id'], 'reject_recruiter', "Rejected recruiter #{$userId}", $_SERVER['REMOTE_ADDR']);
                set_flash('warning', "Recruiter verification status set to Rejected.");
            } elseif ($action === 'suspend') {
                User::updateStatus($userId, 'suspended');
                ActivityLog::log(current_admin()['id'], 'suspend_recruiter', "Suspended recruiter account #{$userId}", $_SERVER['REMOTE_ADDR']);
                set_flash('danger', "Recruiter account has been suspended.");
            } elseif ($action === 'activate') {
                User::updateStatus($userId, 'active');
                ActivityLog::log(current_admin()['id'], 'activate_recruiter', "Activated recruiter account #{$userId}", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Recruiter account has been activated.");
            }
        }
    }
    header('Location: recruiters.php');
    exit;
}

// Fetch Recruiters
$filterStatus = $_GET['status'] ?? '';
$conditions = ["u.role = 'recruiter'"];
$params = [];

if (!empty($filterStatus)) {
    if (in_array($filterStatus, ['pending', 'approved', 'rejected'])) {
        $conditions[] = "rp.approval_status = :astatus";
        $params[':astatus'] = $filterStatus;
    } elseif ($filterStatus === 'suspended') {
        $conditions[] = "u.status = 'suspended'";
    }
}

$whereSql = implode(' AND ', $conditions);

$sql = "SELECT u.id as user_id, u.mobile as user_mobile, u.status as user_status, u.created_at as registered_at,
               rp.company, rp.contact_person, rp.mobile as contact_mobile, rp.email, 
               rp.id_proof, rp.approval_status,
               (SELECT COUNT(*) FROM jobs j WHERE j.recruiter_id = u.id) as jobs_count,
               (SELECT COUNT(*) FROM applications a INNER JOIN jobs j ON j.id = a.job_id WHERE j.recruiter_id = u.id) as applicants_count
        FROM users u
        LEFT JOIN recruiter_profiles rp ON rp.user_id = u.id
        WHERE {$whereSql}
        ORDER BY rp.approval_status = 'pending' DESC, u.created_at DESC";

$recruiters = Database::fetchAll($sql, $params);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Recruiter Management</h3>
        <p class="text-muted mb-0">Review company verifications, manage hiring partner statuses, and view their jobs.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <div class="btn-group">
            <a href="recruiters.php" class="btn btn-sm <?= empty($filterStatus) ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
            <a href="recruiters.php?status=pending" class="btn btn-sm <?= $filterStatus === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">Pending Approval</a>
            <a href="recruiters.php?status=approved" class="btn btn-sm <?= $filterStatus === 'approved' ? 'btn-success' : 'btn-outline-success' ?>">Approved</a>
            <a href="recruiters.php?status=suspended" class="btn btn-sm <?= $filterStatus === 'suspended' ? 'btn-danger' : 'btn-outline-danger' ?>">Suspended</a>
        </div>
    </div>
</div>

<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0">Total Employers: <?= count($recruiters) ?></h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Company & Contact</th>
                        <th>Email & Phone</th>
                        <th>ID Proof</th>
                        <th>Jobs Posted</th>
                        <th>Total Applicants</th>
                        <th>Verification</th>
                        <th>Account</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recruiters as $r): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">
                                    <a href="recruiter-view.php?id=<?= $r['user_id'] ?>" class="text-dark text-decoration-none">
                                        <?= e($r['company'] ?: 'Unnamed Company') ?>
                                    </a>
                                </div>
                                <small class="text-muted"><i class="bi bi-person me-1"></i><?= e($r['contact_person'] ?: 'N/A') ?></small>
                            </td>
                            <td>
                                <div><i class="bi bi-telephone text-muted me-1"></i><?= e($r['contact_mobile'] ?: $r['user_mobile']) ?></div>
                                <small class="text-muted"><i class="bi bi-envelope text-muted me-1"></i><?= e($r['email'] ?: 'No email') ?></small>
                            </td>
                            <td>
                                <?php if (!empty($r['id_proof'])): ?>
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-file-earmark-text text-primary me-1"></i><?= e($r['id_proof']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">Not submitted</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                    <?= $r['jobs_count'] ?> Jobs
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-info-subtle text-info border border-info-subtle">
                                    <?= $r['applicants_count'] ?> Applicants
                                </span>
                            </td>
                            <td>
                                <?php if ($r['approval_status'] === 'approved'): ?>
                                    <span class="badge bg-success"><i class="bi bi-patch-check-fill me-1"></i>Approved</span>
                                <?php elseif ($r['approval_status'] === 'pending'): ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Rejected</span>
                                <?php endif; ?>
                            </td>
                            <td><?= status_badge($r['user_status']) ?></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="recruiter-view.php?id=<?= $r['user_id'] ?>" class="btn btn-sm btn-outline-primary" title="View Company & Jobs">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <?php if ($r['approval_status'] === 'pending'): ?>
                                        <form method="POST" action="recruiters.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="user_id" value="<?= $r['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Approve Verification">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="recruiters.php" class="d-inline" onsubmit="return confirm('Reject this recruiter verification?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="user_id" value="<?= $r['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Reject Verification">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($r['user_status'] === 'active'): ?>
                                        <form method="POST" action="recruiters.php" class="d-inline" onsubmit="return confirm('Suspend this employer account?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="suspend">
                                            <input type="hidden" name="user_id" value="<?= $r['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Suspend Account">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="recruiters.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="activate">
                                            <input type="hidden" name="user_id" value="<?= $r['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Account">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
