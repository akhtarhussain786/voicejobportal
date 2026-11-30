<?php
declare(strict_types=1);

$pageTitle = 'Job Seekers';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_seekers');

use App\Core\Database;
use App\Models\User;
use App\Models\ActivityLog;

// 1. Handle Export (CSV)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $sql = "SELECT u.id as user_id, sp.name, u.mobile, sp.skill, sp.city, sp.district, 
                   sp.experience_years, sp.expected_salary, sp.availability, sp.education, 
                   sp.has_vehicle_tools, u.status, u.created_at
            FROM users u
            LEFT JOIN seeker_profiles sp ON sp.user_id = u.id
            WHERE u.role = 'seeker'
            ORDER BY u.created_at DESC";
    $seekers = Database::fetchAll($sql);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=job_seekers_' . date('Y-m-d_His') . '.csv');

    $output = fopen('php://output', 'w');
    // Output UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['User ID', 'Name', 'Mobile', 'Primary Skill', 'City', 'District', 'Experience (Years)', 'Expected Salary (INR)', 'Availability', 'Education', 'Vehicle/Tools', 'Status', 'Registered At']);

    foreach ($seekers as $s) {
        fputcsv($output, [
            $s['user_id'],
            $s['name'] ?: 'N/A',
            $s['mobile'],
            $s['skill'] ?: 'N/A',
            $s['city'] ?: 'N/A',
            $s['district'] ?: 'N/A',
            $s['experience_years'] ?? 0,
            $s['expected_salary'] ?? 0,
            $s['availability'] ?: 'immediate',
            $s['education'] ?: 'N/A',
            $s['has_vehicle_tools'] ?: 'None',
            $s['status'],
            $s['created_at'],
        ]);
    }
    fclose($output);
    exit;
}

// 2. Handle POST Actions (Block / Unblock / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($userId > 0) {
        $targetUser = User::findById($userId);
        if ($targetUser && $targetUser['role'] === 'seeker') {
            if ($action === 'block') {
                User::updateStatus($userId, 'suspended');
                ActivityLog::log(current_admin()['id'], 'block_seeker', "Suspended seeker #{$userId} ({$targetUser['mobile']})", $_SERVER['REMOTE_ADDR']);
                set_flash('warning', "Seeker #{$userId} has been blocked/suspended.");
            } elseif ($action === 'unblock') {
                User::updateStatus($userId, 'active');
                ActivityLog::log(current_admin()['id'], 'unblock_seeker', "Activated seeker #{$userId} ({$targetUser['mobile']})", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Seeker #{$userId} has been unblocked/activated.");
            } elseif ($action === 'delete') {
                User::delete($userId);
                ActivityLog::log(current_admin()['id'], 'delete_seeker', "Deleted seeker #{$userId} and their profile", $_SERVER['REMOTE_ADDR']);
                set_flash('danger', "Seeker #{$userId} has been permanently deleted.");
            }
        }
    }
    header('Location: seekers.php');
    exit;
}

// 3. Filter Parameters
$filterSkill  = trim($_GET['skill'] ?? '');
$filterCity   = trim($_GET['city'] ?? '');
$filterExp    = trim($_GET['exp'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

$conditions = ["u.role = 'seeker'"];
$params = [];

if ($filterSkill !== '') {
    $conditions[] = "sp.skill LIKE :skill";
    $params[':skill'] = "%{$filterSkill}%";
}
if ($filterCity !== '') {
    $conditions[] = "sp.city = :city";
    $params[':city'] = $filterCity;
}
if ($filterExp !== '') {
    $conditions[] = "sp.experience_years >= :exp";
    $params[':exp'] = (float)$filterExp;
}
if ($filterStatus !== '' && in_array($filterStatus, ['active', 'suspended', 'pending'], true)) {
    $conditions[] = "u.status = :status";
    $params[':status'] = $filterStatus;
}

$whereSql = implode(' AND ', $conditions);

$sql = "SELECT u.id as user_id, u.mobile, u.status as user_status, u.created_at as registered_at,
               sp.id as profile_id, sp.name, sp.age, sp.gender, sp.city, sp.district, 
               sp.skill, sp.experience_years, sp.expected_salary, sp.photo,
               (SELECT COUNT(*) FROM applications a WHERE a.seeker_id = u.id) as application_count
        FROM users u
        LEFT JOIN seeker_profiles sp ON sp.user_id = u.id
        WHERE {$whereSql}
        ORDER BY u.created_at DESC";

$seekers = Database::fetchAll($sql, $params);

// Fetch all cities for filter dropdown
$cities = Database::fetchAll("SELECT DISTINCT name FROM cities WHERE status = 'active' ORDER BY name ASC");

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Page Heading & Actions -->
<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Job Seekers Directory</h3>
        <p class="text-muted mb-0">Browse, filter, view full voice profiles, and manage blue-collar job candidates.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <a href="seekers.php?export=csv" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV / Excel
        </a>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card table-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="seekers.php" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Skill / Category</label>
                <input type="text" name="skill" class="form-control form-control-sm" placeholder="e.g. Driver, Welder, Electrician" value="<?= e($filterSkill) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">City</label>
                <select name="city" class="form-select form-select-sm">
                    <option value="">All Bihar Cities</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= e($c['name']) ?>" <?= $filterCity === $c['name'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Min Experience (Yrs)</label>
                <select name="exp" class="form-select form-select-sm">
                    <option value="">Any Experience</option>
                    <option value="1" <?= $filterExp === '1' ? 'selected' : '' ?>>1+ Years</option>
                    <option value="2" <?= $filterExp === '2' ? 'selected' : '' ?>>2+ Years</option>
                    <option value="3" <?= $filterExp === '3' ? 'selected' : '' ?>>3+ Years</option>
                    <option value="5" <?= $filterExp === '5' ? 'selected' : '' ?>>5+ Years</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Account Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= $filterStatus === 'suspended' ? 'selected' : '' ?>>Suspended / Blocked</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="seekers.php" class="btn btn-outline-secondary btn-sm" title="Clear Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Seekers List Table -->
<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
        <h6 class="fw-bold mb-0">Total Candidates Found: <?= count($seekers) ?></h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Candidate</th>
                        <th>Mobile</th>
                        <th>Primary Skill</th>
                        <th>Location</th>
                        <th>Experience</th>
                        <th>Exp Salary</th>
                        <th>Applied</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($seekers as $s): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 36px; height: 36px;">
                                        <?= strtoupper(substr($s['name'] ?? 'S', 0, 1)) ?>
                                    </div>
                                    <div>
                                        <a href="seeker-view.php?id=<?= $s['user_id'] ?>" class="fw-semibold text-dark text-decoration-none">
                                            <?= e($s['name'] ?: 'Seeker #' . $s['user_id']) ?>
                                        </a>
                                        <div class="small text-muted">
                                            <?= $s['gender'] ? e(ucfirst($s['gender'])) . ', ' : '' ?><?= $s['age'] ? e($s['age']) . ' yrs' : '' ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($s['mobile']) ?></td>
                            <td>
                                <?php if ($s['skill']): ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= e($s['skill']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">Not specified</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= e($s['city'] ?: 'N/A') ?></div>
                                <small class="text-muted"><?= e($s['district']) ?></small>
                            </td>
                            <td><?= $s['experience_years'] > 0 ? e($s['experience_years']) . ' yrs' : 'Fresher' ?></td>
                            <td><?= format_currency($s['expected_salary']) ?></td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary"><?= $s['application_count'] ?> jobs</span>
                            </td>
                            <td><?= status_badge($s['user_status']) ?></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="seeker-view.php?id=<?= $s['user_id'] ?>" class="btn btn-sm btn-outline-primary" title="View Full Profile">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <?php if ($s['user_status'] === 'active'): ?>
                                        <form method="POST" action="seekers.php" class="d-inline" onsubmit="return confirm('Block this candidate? They will be unable to log in.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="block">
                                            <input type="hidden" name="user_id" value="<?= $s['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Suspend / Block Candidate">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="seekers.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="unblock">
                                            <input type="hidden" name="user_id" value="<?= $s['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Candidate">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" action="seekers.php" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete this candidate and their profile? This action cannot be undone.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $s['user_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Candidate">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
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
