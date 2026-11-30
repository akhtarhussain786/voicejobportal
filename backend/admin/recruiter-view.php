<?php
declare(strict_types=1);

$pageTitle = 'Recruiter Profile Details';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_recruiters');

use App\Core\Database;
use App\Models\User;
use App\Models\RecruiterProfile;

$userId = (int)($_GET['id'] ?? 0);
if ($userId <= 0) {
    set_flash('danger', 'Invalid recruiter ID.');
    header('Location: recruiters.php');
    exit;
}

$user = User::findById($userId);
if (!$user || $user['role'] !== 'recruiter') {
    set_flash('danger', 'Recruiter profile not found.');
    header('Location: recruiters.php');
    exit;
}

$profile = RecruiterProfile::findByUserId($userId);

// Fetch Jobs posted by this recruiter
$sqlJobs = "SELECT j.*, c.name as category_name,
                   (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) as applicants_count
            FROM jobs j
            INNER JOIN categories c ON c.id = j.category_id
            WHERE j.recruiter_id = :rid
            ORDER BY j.created_at DESC";
$jobs = Database::fetchAll($sqlJobs, [':rid' => $userId]);

// Fetch Applicants for this recruiter's jobs
$sqlApplicants = "SELECT a.id as application_id, a.status as application_status, a.applied_at,
                         u.id as seeker_id, u.mobile as seeker_mobile, 
                         sp.name as seeker_name, sp.skill as seeker_skill, sp.city as seeker_city,
                         j.title as job_title, j.id as job_id
                  FROM applications a
                  INNER JOIN jobs j ON j.id = a.job_id
                  INNER JOIN users u ON u.id = a.seeker_id
                  LEFT JOIN seeker_profiles sp ON sp.user_id = u.id
                  WHERE j.recruiter_id = :rid
                  ORDER BY a.applied_at DESC";
$applicants = Database::fetchAll($sqlApplicants, [':rid' => $userId]);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="recruiters.php">Recruiters</a></li>
                <li class="breadcrumb-item active"><?= e($profile['company'] ?: 'Employer #' . $userId) ?></li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0"><?= e($profile['company'] ?: 'Recruiter Profile #' . $userId) ?></h3>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <a href="recruiters.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <?php if ($profile['approval_status'] === 'pending'): ?>
            <form method="POST" action="recruiters.php" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="user_id" value="<?= $userId ?>">
                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Approve Verification</button>
            </form>
            <form method="POST" action="recruiters.php" class="d-inline" onsubmit="return confirm('Reject this verification?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="user_id" value="<?= $userId ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-lg me-1"></i>Reject</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Company Card -->
    <div class="col-lg-5">
        <div class="card table-card p-4 h-100">
            <div class="d-flex align-items-center mb-3">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 56px; height: 56px; font-size: 1.5rem; font-weight: 700;">
                    <i class="bi bi-building"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1"><?= e($profile['company']) ?></h5>
                    <div class="d-flex gap-2 align-items-center">
                        <?php if ($profile['approval_status'] === 'approved'): ?>
                            <span class="badge bg-success">Verified Employer</span>
                        <?php elseif ($profile['approval_status'] === 'pending'): ?>
                            <span class="badge bg-warning text-dark">Pending Verification</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Verification Rejected</span>
                        <?php endif; ?>
                        <?= status_badge($user['status']) ?>
                    </div>
                </div>
            </div>

            <hr class="my-3">

            <div class="row g-2 small">
                <div class="col-sm-6 text-muted">Contact Person:</div>
                <div class="col-sm-6 fw-semibold text-end text-dark"><?= e($profile['contact_person'] ?: 'N/A') ?></div>

                <div class="col-sm-6 text-muted">Contact Mobile:</div>
                <div class="col-sm-6 fw-semibold text-end text-dark"><?= e($profile['mobile'] ?: $user['mobile']) ?></div>

                <div class="col-sm-6 text-muted">Registered Email:</div>
                <div class="col-sm-6 fw-semibold text-end text-dark"><?= e($profile['email'] ?: 'N/A') ?></div>

                <div class="col-sm-6 text-muted">ID Proof / Reg Doc:</div>
                <div class="col-sm-6 fw-semibold text-end text-dark">
                    <?= e($profile['id_proof'] ?: 'Not uploaded') ?>
                </div>

                <div class="col-sm-6 text-muted">Account Registered:</div>
                <div class="col-sm-6 fw-semibold text-end text-dark"><?= format_date($user['created_at']) ?></div>

                <div class="col-sm-6 text-muted">Total Jobs Posted:</div>
                <div class="col-sm-6 fw-bold text-end text-primary"><?= count($jobs) ?> Listings</div>

                <div class="col-sm-6 text-muted">Total Candidates Received:</div>
                <div class="col-sm-6 fw-bold text-end text-success"><?= count($applicants) ?> Applicants</div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="col-lg-7">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-briefcase-fill text-primary me-2"></i>Job Listings Posted by <?= e($profile['company']) ?> (<?= count($jobs) ?>)</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th>Job Title</th>
                                <th>Category</th>
                                <th>City</th>
                                <th>Vacancies</th>
                                <th>Applicants</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($jobs)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No jobs posted yet by this recruiter.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($jobs as $job): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <?= e($job['title']) ?>
                                            <?php if ($job['featured']): ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis ms-1" style="font-size: 0.65rem;">Featured</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= e($job['category_name']) ?></span></td>
                                        <td><?= e($job['city']) ?></td>
                                        <td><?= $job['vacancies'] ?></td>
                                        <td><span class="badge bg-info-subtle text-info border"><?= $job['applicants_count'] ?></span></td>
                                        <td><?= status_badge($job['status']) ?></td>
                                        <td class="text-end">
                                            <a href="job-edit.php?id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Applicants for this Recruiter -->
<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
        <h6 class="fw-bold mb-0"><i class="bi bi-people text-primary me-2"></i>Candidates Applied to this Recruiter's Jobs (<?= count($applicants) ?>)</h6>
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
                        <th>Location</th>
                        <th>Status</th>
                        <th>Applied At</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applicants as $app): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($app['seeker_name'] ?: 'Candidate #' . $app['seeker_id']) ?></td>
                            <td><?= e($app['seeker_mobile']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e($app['seeker_skill'] ?: 'N/A') ?></span></td>
                            <td><?= e($app['job_title']) ?></td>
                            <td><?= e($app['seeker_city'] ?: 'N/A') ?></td>
                            <td><?= status_badge($app['application_status']) ?></td>
                            <td class="small text-muted"><?= format_date($app['applied_at']) ?></td>
                            <td class="text-end">
                                <a href="seeker-view.php?id=<?= $app['seeker_id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-person me-1"></i>Profile
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
