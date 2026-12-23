<?php
declare(strict_types=1);

$pageTitle = 'Job Listings';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_jobs');

use App\Core\Database;
use App\Models\ActivityLog;
use App\Models\Setting;

// 1. Handle Actions (Approve / Close / Toggle Featured / Delete / Toggle Approval Policy)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';
    $jobId = (int)($_POST['job_id'] ?? 0);

    if ($action === 'toggle_approval_setting') {
        $currentVal = Setting::isJobApprovalRequired();
        $newVal = $currentVal ? '0' : '1';
        Setting::set('job_approval_required', $newVal, 'Require admin approval for recruiter job postings');
        ActivityLog::log(current_admin()['id'], 'toggle_job_approval_setting', "Job approval setting changed to {$newVal}", $_SERVER['REMOTE_ADDR']);
        set_flash('info', $newVal === '1' ? 'Policy updated: New recruiter job postings will now require admin approval.' : 'Policy updated: New job postings by approved recruiters are now auto-approved.');
        header('Location: jobs.php');
        exit;
    }

    if ($jobId > 0) {
        $job = Database::fetchOne("SELECT id, title, recruiter_id, status, featured FROM jobs WHERE id = :id", [':id' => $jobId]);
        if ($job) {
            if ($action === 'approve') {
                Database::update('jobs', ['status' => 'active'], 'id = :id', [':id' => $jobId]);
                ActivityLog::log(current_admin()['id'], 'approve_job', "Approved job #{$jobId} ({$job['title']})", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Job #{$jobId} is now active.");
            } elseif ($action === 'pause') {
                Database::update('jobs', ['status' => 'paused'], 'id = :id', [':id' => $jobId]);
                ActivityLog::log(current_admin()['id'], 'pause_job', "Paused job #{$jobId}", $_SERVER['REMOTE_ADDR']);
                set_flash('warning', "Job #{$jobId} has been paused.");
            } elseif ($action === 'close') {
                Database::update('jobs', ['status' => 'closed'], 'id = :id', [':id' => $jobId]);
                ActivityLog::log(current_admin()['id'], 'close_job', "Closed job #{$jobId}", $_SERVER['REMOTE_ADDR']);
                set_flash('warning', "Job #{$jobId} has been marked as closed.");
            } elseif ($action === 'toggle_featured') {
                $newFeatured = $job['featured'] ? 0 : 1;
                Database::update('jobs', ['featured' => $newFeatured], 'id = :id', [':id' => $jobId]);
                ActivityLog::log(current_admin()['id'], 'toggle_featured_job', "Toggled featured on job #{$jobId} to {$newFeatured}", $_SERVER['REMOTE_ADDR']);
                set_flash('info', "Job #{$jobId} featured status updated.");
            } elseif ($action === 'delete') {
                Database::run("DELETE FROM jobs WHERE id = :id", [':id' => $jobId]);
                ActivityLog::log(current_admin()['id'], 'delete_job', "Permanently deleted job #{$jobId} ({$job['title']})", $_SERVER['REMOTE_ADDR']);
                set_flash('danger', "Job #{$jobId} was deleted permanently.");
            }
        }
    }
    header('Location: jobs.php');
    exit;
}

// 2. Filters
$filterStatus = $_GET['status'] ?? '';
$filterCat    = (int)($_GET['category_id'] ?? 0);
$filterCity   = trim($_GET['city'] ?? '');

$conditions = ["1=1"];
$params = [];

if ($filterStatus !== '' && in_array($filterStatus, ['active', 'pending', 'paused', 'closed'], true)) {
    $conditions[] = "j.status = :status";
    $params[':status'] = $filterStatus;
}
if ($filterCat > 0) {
    $conditions[] = "j.category_id = :cat_id";
    $params[':cat_id'] = $filterCat;
}
if ($filterCity !== '') {
    $conditions[] = "j.city = :city";
    $params[':city'] = $filterCity;
}

$whereSql = implode(' AND ', $conditions);

$sql = "SELECT j.*, c.name as category_name, rp.company as company_name, u.mobile as recruiter_mobile,
               (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) as applicants_count
        FROM jobs j
        INNER JOIN categories c ON c.id = j.category_id
        LEFT JOIN recruiter_profiles rp ON rp.user_id = j.recruiter_id
        LEFT JOIN users u ON u.id = j.recruiter_id
        WHERE {$whereSql}
        ORDER BY j.featured DESC, j.created_at DESC";

$jobs = Database::fetchAll($sql, $params);

// Fetch categories & cities for filters
$categories = Database::fetchAll("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC");
$cities = Database::fetchAll("SELECT DISTINCT name FROM cities WHERE status = 'active' ORDER BY name ASC");

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Job Postings Directory</h3>
        <p class="text-muted mb-0">Approve, monitor, feature, and edit job advertisements across Bihar.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex flex-wrap align-items-center gap-2">
        <!-- New Job Postings Approval Policy Toggle -->
        <?php $approvalReq = Setting::isJobApprovalRequired(); ?>
        <form method="POST" action="jobs.php" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_approval_setting">
            <?php if ($approvalReq): ?>
                <button type="submit" class="btn btn-warning btn-sm shadow-sm" title="Click to allow auto-approval of new recruiter postings">
                    <i class="bi bi-shield-lock-fill me-1"></i>New Jobs: <strong>Review Required</strong>
                </button>
            <?php else: ?>
                <button type="submit" class="btn btn-outline-success btn-sm bg-white shadow-sm" title="Click to require admin review for new recruiter postings">
                    <i class="bi bi-lightning-charge-fill text-success me-1"></i>New Jobs: <strong>Auto-Approved</strong>
                </button>
            <?php endif; ?>
        </form>

        <a href="categories.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-tags me-1"></i>Manage Categories</a>
    </div>
</div>

<!-- Filters Card -->
<div class="card table-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="jobs.php" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Category / Skill</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $filterCat === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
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
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Job Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Pending Approval</option>
                    <option value="paused" <?= $filterStatus === 'paused' ? 'selected' : '' ?>>Paused</option>
                    <option value="closed" <?= $filterStatus === 'closed' ? 'selected' : '' ?>>Closed</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="jobs.php" class="btn btn-outline-secondary btn-sm" title="Clear Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Jobs Table -->
<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0">Total Job Listings: <?= count($jobs) ?></h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Job Title</th>
                        <th>Recruiter / Company</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Salary Range</th>
                        <th>Vacancies</th>
                        <th>Applicants</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $job): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">
                                    <a href="job-edit.php?id=<?= $job['id'] ?>" class="text-dark text-decoration-none">
                                        <?= e($job['title']) ?>
                                    </a>
                                </div>
                                <div class="small">
                                    <?php if ($job['featured']): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Featured</span>
                                    <?php endif; ?>
                                    <span class="text-muted"><i class="bi bi-clock me-1"></i><?= e(ucfirst($job['shift'])) ?> shift</span>
                                </div>
                            </td>
                            <td>
                                <div><?= e($job['company_name'] ?: 'Direct Recruiter') ?></div>
                                <small class="text-muted"><?= e($job['recruiter_mobile']) ?></small>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e($job['category_name']) ?></span></td>
                            <td>
                                <div><?= e($job['city']) ?></div>
                                <small class="text-muted"><?= e($job['district']) ?></small>
                            </td>
                            <td class="small fw-semibold"><?= format_currency($job['salary_min']) ?> - <?= format_currency($job['salary_max']) ?></td>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= $job['vacancies'] ?></span></td>
                            <td>
                                <a href="applications.php?job_id=<?= $job['id'] ?>" class="badge bg-info-subtle text-info border text-decoration-none">
                                    <?= $job['applicants_count'] ?> Applicants
                                </a>
                            </td>
                            <td><?= status_badge($job['status']) ?></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <!-- Toggle Featured -->
                                    <form method="POST" action="jobs.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_featured">
                                        <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                        <button type="submit" class="btn btn-sm <?= $job['featured'] ? 'btn-warning' : 'btn-outline-secondary' ?>" title="<?= $job['featured'] ? 'Unmark Featured' : 'Mark Featured' ?>">
                                            <i class="bi bi-star<?= $job['featured'] ? '-fill' : '' ?>"></i>
                                        </button>
                                    </form>

                                    <!-- Edit Job -->
                                    <a href="job-edit.php?id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit Job Details">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <!-- Status quick toggles -->
                                    <?php if ($job['status'] !== 'active'): ?>
                                        <form method="POST" action="jobs.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Activate / Approve Job">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="jobs.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="pause">
                                            <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Pause Applications">
                                                <i class="bi bi-pause"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- Close Job (stops new applications; keeps the listing) -->
                                    <?php if ($job['status'] !== 'closed'): ?>
                                        <form method="POST" action="jobs.php" class="d-inline" onsubmit="return confirm('Mark this job as closed? It will stop accepting new applications.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="close">
                                            <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mark as Closed">
                                                <i class="bi bi-lock"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- Delete Job -->
                                    <form method="POST" action="jobs.php" class="d-inline" onsubmit="return confirm('Permanently remove this job listing?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Job">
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
