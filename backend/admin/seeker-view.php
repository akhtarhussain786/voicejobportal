<?php
declare(strict_types=1);

$pageTitle = 'Candidate Profile Details';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_seekers');

use App\Core\Database;
use App\Models\User;
use App\Models\SeekerProfile;
use App\Models\Application;

$userId = (int)($_GET['id'] ?? 0);
if ($userId <= 0) {
    set_flash('danger', 'Invalid seeker ID.');
    header('Location: seekers.php');
    exit;
}

$user = User::findById($userId);
if (!$user || $user['role'] !== 'seeker') {
    set_flash('danger', 'Candidate profile not found.');
    header('Location: seekers.php');
    exit;
}

$profile = SeekerProfile::findByUserId($userId);
$applications = Application::listBySeeker($userId);

$config = require dirname(__DIR__) . '/config/config.php';
$photoUrl = null;
if (!empty($profile['photo'])) {
    $photoUrl = rtrim($config['app']['url'] ?? '', '/') . '/uploads/seekers/' . $profile['photo'];
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="seekers.php">Job Seekers</a></li>
                <li class="breadcrumb-item active"><?= e($profile['name'] ?: 'Seeker #' . $userId) ?></li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0"><?= e($profile['name'] ?: 'Seeker Profile #' . $userId) ?></h3>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <a href="seekers.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Seekers</a>
        <?php if ($user['status'] === 'active'): ?>
            <form method="POST" action="seekers.php" class="d-inline" onsubmit="return confirm('Block this candidate?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="block">
                <input type="hidden" name="user_id" value="<?= $userId ?>">
                <button type="submit" class="btn btn-warning btn-sm"><i class="bi bi-slash-circle me-1"></i>Suspend Account</button>
            </form>
        <?php else: ?>
            <form method="POST" action="seekers.php" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="unblock">
                <input type="hidden" name="user_id" value="<?= $userId ?>">
                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-circle me-1"></i>Activate Account</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Candidate Bio & Photo Card -->
    <div class="col-lg-4">
        <div class="card table-card text-center p-4 h-100">
            <div class="position-relative d-inline-block mx-auto mb-3">
                <?php if ($photoUrl): ?>
                    <img src="<?= e($photoUrl) ?>" alt="Seeker Photo" class="rounded-circle shadow-sm border" style="width: 120px; height: 120px; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center mx-auto shadow-sm" style="width: 120px; height: 120px; font-size: 3rem; font-weight: 700;">
                        <?= strtoupper(substr($profile['name'] ?? 'S', 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <span class="position-absolute bottom-0 end-0 p-2 badge rounded-pill <?= $user['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>" style="font-size: 0.75rem;">
                    <?= ucfirst($user['status']) ?>
                </span>
            </div>

            <h5 class="fw-bold mb-1"><?= e($profile['name'] ?: 'Name Not Provided') ?></h5>
            <p class="text-muted small mb-2"><i class="bi bi-telephone me-1"></i><?= e($user['mobile']) ?></p>

            <?php if (!empty($profile['skill'])): ?>
                <div class="mb-3">
                    <span class="badge bg-primary px-3 py-2 fs-6 fw-normal"><?= e($profile['skill']) ?></span>
                </div>
            <?php endif; ?>

            <hr class="my-3">

            <div class="text-start">
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted small">Registered:</span>
                    <span class="small fw-medium"><?= format_date($user['created_at']) ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted small">Applications:</span>
                    <span class="badge bg-secondary"><?= count($applications) ?> Jobs Applied</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted small">Account ID:</span>
                    <span class="small font-monospace">#<?= $userId ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Candidate Detailed Vocational Attributes -->
    <div class="col-lg-8">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-lines-fill text-primary me-2"></i>Vocational Profile & Qualifications</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Age / Gender</label>
                        <span class="fw-medium">
                            <?= $profile['age'] ? e($profile['age']) . ' Years' : 'Not specified' ?> 
                            <?= $profile['gender'] ? '(' . e(ucfirst($profile['gender'])) . ')' : '' ?>
                        </span>
                    </div>

                    <div class="col-sm-6">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Experience</label>
                        <span class="fw-medium"><?= $profile['experience_years'] > 0 ? e($profile['experience_years']) . ' Years' : 'Fresher' ?></span>
                    </div>

                    <div class="col-sm-6">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Current City & District</label>
                        <span class="fw-medium"><?= e($profile['city'] ?: 'N/A') ?>, <?= e($profile['district'] ?: 'Bihar') ?></span>
                    </div>

                    <div class="col-sm-6">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Preferred Job Locations</label>
                        <span class="fw-medium"><?= e($profile['preferred_location'] ?: 'Open to all Bihar') ?></span>
                    </div>

                    <div class="col-sm-6">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Expected Monthly Salary</label>
                        <span class="fw-bold text-success fs-5"><?= format_currency($profile['expected_salary']) ?></span>
                    </div>

                    <div class="col-sm-6">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Availability to Join</label>
                        <span class="badge bg-info-subtle text-info-emphasis px-2 py-1 fs-6"><?= e(ucfirst(str_replace('_', ' ', $profile['availability'] ?: 'Immediate'))) ?></span>
                    </div>

                    <div class="col-sm-6">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Education Qualification</label>
                        <span class="fw-medium"><?= e($profile['education'] ?: 'Not specified') ?></span>
                    </div>

                    <div class="col-sm-6">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Previous Employer / Reference</label>
                        <span class="fw-medium"><?= e($profile['prev_employer'] ?: 'None') ?></span>
                    </div>

                    <div class="col-12">
                        <label class="text-muted small text-uppercase fw-semibold d-block">Vehicle & Tool Ownership</label>
                        <div class="p-2 bg-light rounded border small">
                            <i class="bi bi-tools text-secondary me-1"></i>
                            <?= e($profile['has_vehicle_tools'] ?: 'No vehicle or tool details provided.') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Application History -->
<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
        <h6 class="fw-bold mb-0"><i class="bi bi-briefcase text-primary me-2"></i>Application History (<?= count($applications) ?>)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Job Title</th>
                        <th>Recruiter / Company</th>
                        <th>City</th>
                        <th>Salary Band</th>
                        <th>Shift</th>
                        <th>Status</th>
                        <th>Applied On</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($applications)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No applications submitted by this candidate yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td class="fw-semibold">
                                    <a href="job-edit.php?id=<?= $app['job_id'] ?>" class="text-dark text-decoration-none">
                                        <?= e($app['job_title']) ?>
                                    </a>
                                </td>
                                <td><?= e($app['company_name'] ?: 'Direct Recruiter') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($app['job_city']) ?></span></td>
                                <td><?= format_currency($app['salary_min']) ?> - <?= format_currency($app['salary_max']) ?></td>
                                <td><?= e(ucfirst($app['shift'])) ?></td>
                                <td><?= status_badge($app['application_status']) ?></td>
                                <td class="small text-muted"><?= format_date($app['applied_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
