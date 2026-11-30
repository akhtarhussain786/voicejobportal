<?php
declare(strict_types=1);

$pageTitle = 'Edit Job Listing';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_jobs');

use App\Core\Database;
use App\Models\Job;
use App\Models\ActivityLog;

$jobId = (int)($_GET['id'] ?? 0);
if ($jobId <= 0) {
    set_flash('danger', 'Invalid job ID.');
    header('Location: jobs.php');
    exit;
}

$job = Job::findById($jobId);
if (!$job) {
    set_flash('danger', 'Job not found.');
    header('Location: jobs.php');
    exit;
}

$categories = Database::fetchAll("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC");
$cities = Database::fetchAll("SELECT DISTINCT name, district FROM cities WHERE status = 'active' ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $title       = trim($_POST['title'] ?? '');
    $categoryId  = (int)($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $vacancies   = max(1, (int)($_POST['vacancies'] ?? 1));
    $salaryMin   = max(0, (int)($_POST['salary_min'] ?? 0));
    $salaryMax   = max(0, (int)($_POST['salary_max'] ?? 0));
    $city        = trim($_POST['city'] ?? '');
    $district    = trim($_POST['district'] ?? '');
    $expRequired = (float)($_POST['experience_required'] ?? 0.0);
    $shift       = $_POST['shift'] ?? 'day';
    $status      = $_POST['status'] ?? 'active';
    $featured    = isset($_POST['featured']) ? 1 : 0;

    if (empty($title) || $categoryId <= 0 || empty($description) || empty($city)) {
        set_flash('danger', 'Please complete all required fields (Title, Category, City, Description).');
    } else {
        $updateData = [
            'title'               => $title,
            'category_id'         => $categoryId,
            'description'         => $description,
            'vacancies'           => $vacancies,
            'salary_min'          => $salaryMin,
            'salary_max'          => $salaryMax,
            'city'                => $city,
            'district'            => $district,
            'experience_required' => $expRequired,
            'shift'               => $shift,
            'status'              => $status,
            'featured'            => $featured,
        ];

        Database::update('jobs', $updateData, 'id = :id', [':id' => $jobId]);
        ActivityLog::log(current_admin()['id'], 'edit_job', "Updated details for job #{$jobId} ({$title})", $_SERVER['REMOTE_ADDR']);

        set_flash('success', "Job listing #{$jobId} updated successfully.");
        header('Location: jobs.php');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="jobs.php">Jobs Directory</a></li>
                <li class="breadcrumb-item active">Edit Job #<?= $jobId ?></li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0">Edit Job: <?= e($job['title']) ?></h3>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <a href="jobs.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Jobs</a>
        <a href="applications.php?job_id=<?= $jobId ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-people me-1"></i>View Applicants</a>
    </div>
</div>

<div class="card table-card mb-4" style="max-width: 900px;">
    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
        <h6 class="fw-bold mb-0"><i class="bi bi-pencil-square text-primary me-2"></i>Job Information & Parameters</h6>
        <span class="text-muted small">Employer: <strong><?= e($job['company_name'] ?: 'Recruiter #' . $job['recruiter_id']) ?></strong></span>
    </div>
    <div class="card-body p-4">
        <form method="POST" action="job-edit.php?id=<?= $jobId ?>">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small">Job Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="<?= e($job['title']) ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Vocational Skill Category <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (int)$job['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">City <span class="text-danger">*</span></label>
                    <input type="text" name="city" class="form-control" list="citiesList" value="<?= e($job['city']) ?>" required>
                    <datalist id="citiesList">
                        <?php foreach ($cities as $ct): ?>
                            <option value="<?= e($ct['name']) ?>"><?= e($ct['district']) ?></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">District</label>
                    <input type="text" name="district" class="form-control" value="<?= e($job['district']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Shift Schedule</label>
                    <select name="shift" class="form-select">
                        <option value="day" <?= $job['shift'] === 'day' ? 'selected' : '' ?>>Day Shift</option>
                        <option value="night" <?= $job['shift'] === 'night' ? 'selected' : '' ?>>Night Shift</option>
                        <option value="rotational" <?= $job['shift'] === 'rotational' ? 'selected' : '' ?>>Rotational Shift</option>
                        <option value="flexible" <?= $job['shift'] === 'flexible' ? 'selected' : '' ?>>Flexible Hours</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Open Vacancies</label>
                    <input type="number" name="vacancies" class="form-control" min="1" value="<?= (int)$job['vacancies'] ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Minimum Monthly Salary (₹)</label>
                    <input type="number" name="salary_min" class="form-control" min="0" step="500" value="<?= (int)$job['salary_min'] ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Maximum Monthly Salary (₹)</label>
                    <input type="number" name="salary_max" class="form-control" min="0" step="500" value="<?= (int)$job['salary_max'] ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Experience Required (Years)</label>
                    <input type="number" name="experience_required" class="form-control" min="0" max="30" step="0.5" value="<?= (float)$job['experience_required'] ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Publication Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $job['status'] === 'active' ? 'selected' : '' ?>>Active (Accepting Applications)</option>
                        <option value="pending" <?= $job['status'] === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
                        <option value="paused" <?= $job['status'] === 'paused' ? 'selected' : '' ?>>Paused</option>
                        <option value="closed" <?= $job['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                    </select>
                </div>

                <div class="col-12">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" id="featuredCheck" name="featured" value="1" <?= $job['featured'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="featuredCheck">
                            <i class="bi bi-star-fill text-warning me-1"></i>Mark as Featured Job (Highlights at top of mobile voice searches)
                        </label>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold small">Job Description & Responsibilities <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="5" required><?= e($job['description']) ?></textarea>
                </div>

                <div class="col-12 pt-3 border-top d-flex gap-2 justify-content-end">
                    <a href="jobs.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
