<?php
declare(strict_types=1);

$pageTitle = 'My Job Listings';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

use App\Models\Job;
use App\Models\ActivityLog;

$recruiterId = (int)$recruiter['id'];

// Handle Actions (Pause, Resume, Close, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';
    $jobId = (int)($_POST['job_id'] ?? 0);

    if ($jobId > 0) {
        $job = Job::findByIdAndRecruiter($jobId, $recruiterId);
        if ($job) {
            if ($action === 'pause') {
                Job::updateStatusByRecruiter($jobId, $recruiterId, 'paused');
                ActivityLog::log($recruiterId, 'recruiter_pause_job', "Paused job #{$jobId}", $_SERVER['REMOTE_ADDR'] ?? null);
                set_flash('warning', "Job '{$job['title']}' has been paused. Job seekers cannot apply while paused.");
            } elseif ($action === 'resume') {
                Job::updateStatusByRecruiter($jobId, $recruiterId, 'active');
                ActivityLog::log($recruiterId, 'recruiter_resume_job', "Resumed job #{$jobId}", $_SERVER['REMOTE_ADDR'] ?? null);
                set_flash('success', "Job '{$job['title']}' has been activated!");
            } elseif ($action === 'close') {
                Job::updateStatusByRecruiter($jobId, $recruiterId, 'closed');
                ActivityLog::log($recruiterId, 'recruiter_close_job', "Closed job #{$jobId}", $_SERVER['REMOTE_ADDR'] ?? null);
                set_flash('info', "Job '{$job['title']}' has been closed.");
            } elseif ($action === 'delete') {
                Job::deleteByRecruiter($jobId, $recruiterId);
                ActivityLog::log($recruiterId, 'recruiter_delete_job', "Deleted job #{$jobId}", $_SERVER['REMOTE_ADDR'] ?? null);
                set_flash('danger', "Job '{$job['title']}' was permanently removed.");
            }
        }
    }
    header('Location: jobs.php');
    exit;
}

// Filter by Status
$filterStatus = $_GET['status'] ?? null;
if ($filterStatus === 'all' || !in_array($filterStatus, ['active', 'pending', 'paused', 'closed'], true)) {
    $filterStatus = null;
}

$jobs = Job::listByRecruiter($recruiterId, $filterStatus);
$stats = Job::getStatsByRecruiter($recruiterId);
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">My Job Listings</h3>
        <p class="text-muted mb-0">Create, monitor, and manage your job advertisements across Bihar.</p>
    </div>
    <div class="mt-3 mt-md-0">
        <a href="job-create.php" class="btn btn-brand">
            <i class="bi bi-plus-circle me-1"></i> Post New Job Opening
        </a>
    </div>
</div>

<!-- Status Filter Tabs -->
<ul class="nav nav-pills mb-4 bg-white p-2 rounded-3 border shadow-sm small">
    <li class="nav-item">
        <a class="nav-link <?= $filterStatus === null ? 'active bg-success' : 'text-muted' ?>" href="jobs.php">
            All Postings <span class="badge bg-secondary ms-1"><?= (int)$stats['total_jobs'] ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filterStatus === 'active' ? 'active bg-success' : 'text-muted' ?>" href="jobs.php?status=active">
            Active <span class="badge bg-light text-dark ms-1"><?= (int)$stats['active_jobs'] ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filterStatus === 'pending' ? 'active bg-warning text-dark' : 'text-muted' ?>" href="jobs.php?status=pending">
            Pending Approval <span class="badge bg-light text-dark ms-1"><?= (int)$stats['pending_jobs'] ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filterStatus === 'paused' ? 'active bg-secondary' : 'text-muted' ?>" href="jobs.php?status=paused">
            Paused <span class="badge bg-light text-dark ms-1"><?= (int)$stats['paused_jobs'] ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filterStatus === 'closed' ? 'active bg-dark' : 'text-muted' ?>" href="jobs.php?status=closed">
            Closed <span class="badge bg-light text-dark ms-1"><?= (int)$stats['closed_jobs'] ?></span>
        </a>
    </li>
</ul>

<!-- Jobs List Card -->
<div class="card table-card mb-4">
    <div class="card-body p-0">
        <?php if (empty($jobs)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-journal-x fs-1 d-block mb-2"></i>
                <h5 class="fw-semibold">No job listings found</h5>
                <p class="small text-muted mb-3">You haven't posted any jobs in this category yet.</p>
                <a href="job-create.php" class="btn btn-brand btn-sm"><i class="bi bi-plus-lg me-1"></i>Create First Job Post</a>
            </div>
        <?php else: ?>
            <div class="table-responsive p-3">
                <table class="table table-hover align-middle datatable w-100">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Job Role / Title</th>
                            <th>Category</th>
                            <th>Vacancies</th>
                            <th>Salary (INR)</th>
                            <th>Location & Shift</th>
                            <th>Applicants</th>
                            <th>Status</th>
                            <th>Deadline</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jobs as $job): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($job['title']) ?></div>
                                    <small class="text-muted">Posted <?= date('d M, Y', strtotime($job['created_at'])) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($job['category_name']) ?></span>
                                </td>
                                <td>
                                    <span class="fw-semibold"><?= (int)$job['vacancies'] ?></span>
                                </td>
                                <td>
                                    <?php if ($job['salary_min'] || $job['salary_max']): ?>
                                        <span class="fw-medium text-success">
                                            ₹<?= number_format((int)$job['salary_min']) ?> - ₹<?= number_format((int)$job['salary_max']) ?>
                                        </span>
                                        <small class="text-muted d-block">/ month</small>
                                    <?php else: ?>
                                        <span class="text-muted small">Not specified</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><i class="bi bi-geo-alt-fill text-muted me-1"></i><?= e($job['city']) ?></div>
                                    <small class="text-muted text-capitalize"><?= e($job['shift']) ?> shift</small>
                                </td>
                                <td>
                                    <a href="applicants.php?job_id=<?= (int)$job['id'] ?>" class="badge bg-primary text-decoration-none px-2 py-1">
                                        <i class="bi bi-people me-1"></i><?= (int)$job['applicants_count'] ?> Applicants
                                    </a>
                                </td>
                                <td>
                                    <?php
                                    $badge = match ($job['status']) {
                                        'active'  => 'bg-success',
                                        'pending' => 'bg-warning text-dark',
                                        'paused'  => 'bg-secondary',
                                        'closed'  => 'bg-dark',
                                        default   => 'bg-light text-dark',
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= ucfirst(e($job['status'])) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($job['last_date'])): ?>
                                        <small class="<?= strtotime($job['last_date']) < time() ? 'text-danger fw-bold' : 'text-muted' ?>">
                                            <?= date('d M, Y', strtotime($job['last_date'])) ?>
                                        </small>
                                    <?php else: ?>
                                        <small class="text-muted">Open</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            Manage
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <a class="dropdown-item small" href="applicants.php?job_id=<?= (int)$job['id'] ?>">
                                                    <i class="bi bi-people me-2 text-primary"></i>View Applicants
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item small" href="job-edit.php?id=<?= (int)$job['id'] ?>">
                                                    <i class="bi bi-pencil me-2 text-secondary"></i>Edit Listing
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>

                                            <?php if ($job['status'] === 'active'): ?>
                                                <li>
                                                    <form method="POST" action="jobs.php" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="pause">
                                                        <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                                                        <button type="submit" class="dropdown-item small text-warning">
                                                            <i class="bi bi-pause-circle me-2"></i>Pause Job
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" action="jobs.php" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="close">
                                                        <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                                                        <button type="submit" class="dropdown-item small text-muted">
                                                            <i class="bi bi-x-circle me-2"></i>Close Job
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php elseif ($job['status'] === 'paused'): ?>
                                                <li>
                                                    <form method="POST" action="jobs.php" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="resume">
                                                        <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                                                        <button type="submit" class="dropdown-item small text-success">
                                                            <i class="bi bi-play-circle me-2"></i>Resume Job
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php endif; ?>

                                            <li>
                                                <form method="POST" action="jobs.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this job posting permanently?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                                                    <button type="submit" class="dropdown-item small text-danger">
                                                        <i class="bi bi-trash me-2"></i>Delete Job
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
