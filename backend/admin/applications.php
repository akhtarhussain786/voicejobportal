<?php
declare(strict_types=1);

$pageTitle = 'Applications';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_applications');

use App\Core\Database;
use App\Models\ActivityLog;

// 1. Handle Status Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';
    $appId  = (int)($_POST['application_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($appId > 0 && in_array($status, ['applied', 'shortlisted', 'rejected', 'hired'], true)) {
        Database::update('applications', ['status' => $status], 'id = :id', [':id' => $appId]);
        ActivityLog::log(current_admin()['id'], 'update_application_status', "Changed application #{$appId} status to {$status}", $_SERVER['REMOTE_ADDR']);
        set_flash('success', "Application #{$appId} status updated to " . ucfirst($status) . ".");
    }
    header('Location: applications.php');
    exit;
}

// 2. Filters
$filterStatus = $_GET['status'] ?? '';
$filterJobId  = (int)($_GET['job_id'] ?? 0);
$filterRecId  = (int)($_GET['recruiter_id'] ?? 0);

$conditions = ["1=1"];
$params = [];

if ($filterStatus !== '' && in_array($filterStatus, ['applied', 'shortlisted', 'rejected', 'hired'], true)) {
    $conditions[] = "a.status = :status";
    $params[':status'] = $filterStatus;
}
if ($filterJobId > 0) {
    $conditions[] = "a.job_id = :jid";
    $params[':jid'] = $filterJobId;
}
if ($filterRecId > 0) {
    $conditions[] = "j.recruiter_id = :rid";
    $params[':rid'] = $filterRecId;
}

$whereSql = implode(' AND ', $conditions);

$sql = "SELECT a.id as application_id, a.status as application_status, a.applied_at,
               u.id as seeker_id, u.mobile as seeker_mobile, 
               sp.name as seeker_name, sp.skill as seeker_skill, sp.city as seeker_city,
               j.id as job_id, j.title as job_title, j.city as job_city, j.salary_min, j.salary_max,
               rp.user_id as recruiter_id, rp.company as company_name
        FROM applications a
        INNER JOIN users u ON u.id = a.seeker_id
        LEFT JOIN seeker_profiles sp ON sp.user_id = u.id
        INNER JOIN jobs j ON j.id = a.job_id
        LEFT JOIN recruiter_profiles rp ON rp.user_id = j.recruiter_id
        WHERE {$whereSql}
        ORDER BY a.applied_at DESC";

$applications = Database::fetchAll($sql, $params);

// Fetch all jobs and recruiters for filter dropdowns
$jobsList = Database::fetchAll("SELECT id, title FROM jobs ORDER BY title ASC");
$recruitersList = Database::fetchAll("SELECT user_id, company FROM recruiter_profiles ORDER BY company ASC");

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Job Applications</h3>
        <p class="text-muted mb-0">Track, review, and manage applicant status updates across all job postings.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <div class="btn-group">
            <a href="applications.php" class="btn btn-sm <?= empty($filterStatus) ? 'btn-primary' : 'btn-outline-primary' ?>">All (<?= count($applications) ?>)</a>
            <a href="applications.php?status=applied" class="btn btn-sm <?= $filterStatus === 'applied' ? 'btn-warning' : 'btn-outline-warning' ?>">Applied</a>
            <a href="applications.php?status=shortlisted" class="btn btn-sm <?= $filterStatus === 'shortlisted' ? 'btn-info' : 'btn-outline-info' ?>">Shortlisted</a>
            <a href="applications.php?status=hired" class="btn btn-sm <?= $filterStatus === 'hired' ? 'btn-success' : 'btn-outline-success' ?>">Hired</a>
            <a href="applications.php?status=rejected" class="btn btn-sm <?= $filterStatus === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">Rejected</a>
        </div>
    </div>
</div>

<!-- Filters Card -->
<div class="card table-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="applications.php" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Filter by Job</label>
                <select name="job_id" class="form-select form-select-sm">
                    <option value="">All Job Listings</option>
                    <?php foreach ($jobsList as $j): ?>
                        <option value="<?= $j['id'] ?>" <?= $filterJobId === (int)$j['id'] ? 'selected' : '' ?>><?= e($j['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Filter by Employer</label>
                <select name="recruiter_id" class="form-select form-select-sm">
                    <option value="">All Employers</option>
                    <?php foreach ($recruitersList as $rec): ?>
                        <option value="<?= $rec['user_id'] ?>" <?= $filterRecId === (int)$rec['user_id'] ? 'selected' : '' ?>><?= e($rec['company']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Application Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="applied" <?= $filterStatus === 'applied' ? 'selected' : '' ?>>Applied</option>
                    <option value="shortlisted" <?= $filterStatus === 'shortlisted' ? 'selected' : '' ?>>Shortlisted</option>
                    <option value="hired" <?= $filterStatus === 'hired' ? 'selected' : '' ?>>Hired</option>
                    <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="applications.php" class="btn btn-outline-secondary btn-sm" title="Clear Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Applications Table -->
<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0">Total Applications Found: <?= count($applications) ?></h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Candidate Name</th>
                        <th>Mobile</th>
                        <th>Candidate Skill</th>
                        <th>Applied For Job</th>
                        <th>Company</th>
                        <th>Applied Date</th>
                        <th>Status</th>
                        <th class="text-end">Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td>
                                <a href="seeker-view.php?id=<?= $app['seeker_id'] ?>" class="fw-semibold text-dark text-decoration-none">
                                    <?= e($app['seeker_name'] ?: 'Seeker #' . $app['seeker_id']) ?>
                                </a>
                                <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($app['seeker_city'] ?: 'Bihar') ?></div>
                            </td>
                            <td><?= e($app['seeker_mobile']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e($app['seeker_skill'] ?: 'N/A') ?></span></td>
                            <td>
                                <a href="job-edit.php?id=<?= $app['job_id'] ?>" class="fw-semibold text-dark text-decoration-none">
                                    <?= e($app['job_title']) ?>
                                </a>
                                <div class="small text-muted"><?= format_currency($app['salary_min']) ?> - <?= format_currency($app['salary_max']) ?></div>
                            </td>
                            <td><?= e($app['company_name'] ?: 'Direct Employer') ?></td>
                            <td class="small text-muted"><?= format_date($app['applied_at']) ?></td>
                            <td><?= status_badge($app['application_status']) ?></td>
                            <td class="text-end">
                                <form method="POST" action="applications.php" class="d-inline-flex gap-1 align-items-center justify-content-end">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="application_id" value="<?= $app['application_id'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="width: auto; font-size: 0.8rem;" onchange="this.form.submit()">
                                        <option value="applied" <?= $app['application_status'] === 'applied' ? 'selected' : '' ?>>Applied</option>
                                        <option value="shortlisted" <?= $app['application_status'] === 'shortlisted' ? 'selected' : '' ?>>Shortlisted</option>
                                        <option value="hired" <?= $app['application_status'] === 'hired' ? 'selected' : '' ?>>Hired</option>
                                        <option value="rejected" <?= $app['application_status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                    </select>
                                    <a href="seeker-view.php?id=<?= $app['seeker_id'] ?>" class="btn btn-sm btn-outline-primary" title="View Full Profile">
                                        <i class="bi bi-person"></i>
                                    </a>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
