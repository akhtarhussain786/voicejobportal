<?php
declare(strict_types=1);

$pageTitle = 'Edit Job Listing';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

use App\Core\Database;
use App\Models\Job;
use App\Models\ActivityLog;

$recruiterId = (int)$recruiter['id'];
$jobId = (int)($_GET['id'] ?? 0);

// Multi-tenancy check: Must belong to current recruiter!
$job = Job::findByIdAndRecruiter($jobId, $recruiterId);
if (!$job) {
    echo '<div class="alert alert-danger">Job listing not found or access denied.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
$categories = Database::fetchAll("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC");
$cities = Database::fetchAll("SELECT id, name, district FROM cities WHERE status = 'active' ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $title              = trim((string)($_POST['title'] ?? ''));
    $categoryId         = (int)($_POST['category_id'] ?? 0);
    $description        = trim((string)($_POST['description'] ?? ''));
    $vacancies          = max(1, (int)($_POST['vacancies'] ?? 1));
    $salaryMin          = max(0, (int)($_POST['salary_min'] ?? 0));
    $salaryMax          = max(0, (int)($_POST['salary_max'] ?? 0));
    $city               = trim((string)($_POST['city'] ?? ''));
    $district           = trim((string)($_POST['district'] ?? ''));
    $experienceRequired = max(0.0, (float)($_POST['experience_required'] ?? 0.0));
    $shift              = (string)($_POST['shift'] ?? 'day');
    $status             = (string)($_POST['status'] ?? 'active');
    $lastDate           = trim((string)($_POST['last_date'] ?? ''));

    // Validation
    if (empty($title)) {
        $errors[] = 'Job Title is required.';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Please select a category.';
    }
    if (empty($description)) {
        $errors[] = 'Job Description is required.';
    }
    if (empty($city)) {
        $errors[] = 'Job City is required.';
    }
    if ($salaryMin > 0 && $salaryMax > 0 && $salaryMin > $salaryMax) {
        $errors[] = 'Minimum salary cannot exceed maximum salary.';
    }
    if (!in_array($status, ['active', 'paused', 'closed'], true)) {
        $status = $job['status'];
    }

    if (empty($errors)) {
        Job::updateByRecruiter($jobId, $recruiterId, [
            'title'               => $title,
            'category_id'         => $categoryId,
            'description'         => $description,
            'vacancies'           => $vacancies,
            'salary_min'          => $salaryMin,
            'salary_max'          => $salaryMax,
            'city'                => $city,
            'district'            => $district ?: $city,
            'experience_required' => $experienceRequired,
            'shift'               => $shift,
            'status'              => $status,
            'last_date'           => !empty($lastDate) ? $lastDate : null,
        ]);

        ActivityLog::log($recruiterId, 'recruiter_update_job', "Updated job #{$jobId} ('{$title}')", $_SERVER['REMOTE_ADDR'] ?? null);

        set_flash('success', "Job listing '{$title}' updated successfully.");
        header('Location: jobs.php');
        exit;
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1 text-dark">Edit Job #<?= $job['id'] ?></h3>
                <p class="text-muted mb-0">Modify listing specifications or adjust open vacancies.</p>
            </div>
            <a href="jobs.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Jobs
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm mb-4">
                <ul class="mb-0 small ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card table-card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">Edit Job Information</span>
                <span class="badge bg-primary"><?= (int)$job['applicants_count'] ?> Total Applicants</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="job-edit.php?id=<?= $job['id'] ?>">
                    <?= csrf_field() ?>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Job Title / Designation <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="<?= e($_POST['title'] ?? $job['title']) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Category / Trade <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (int)($_POST['category_id'] ?? $job['category_id']) === (int)$cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Job Description <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control" rows="4" required><?= e($_POST['description'] ?? $job['description']) ?></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Vacancies <span class="text-danger">*</span></label>
                            <input type="number" name="vacancies" class="form-control" min="1" max="500" value="<?= e($_POST['vacancies'] ?? $job['vacancies']) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Min Monthly Salary (INR)</label>
                            <input type="number" name="salary_min" class="form-control" step="500" value="<?= e($_POST['salary_min'] ?? $job['salary_min']) ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Max Monthly Salary (INR)</label>
                            <input type="number" name="salary_max" class="form-control" step="500" value="<?= e($_POST['salary_max'] ?? $job['salary_max']) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Job City <span class="text-danger">*</span></label>
                            <select name="city" class="form-select" required>
                                <?php foreach ($cities as $c): ?>
                                    <option value="<?= e($c['name']) ?>" <?= ($_POST['city'] ?? $job['city']) === $c['name'] ? 'selected' : '' ?>>
                                        <?= e($c['name']) ?> (<?= e($c['district']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">District</label>
                            <input type="text" name="district" class="form-control" value="<?= e($_POST['district'] ?? $job['district']) ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Experience (Years)</label>
                            <input type="number" name="experience_required" class="form-control" step="0.5" min="0" value="<?= e($_POST['experience_required'] ?? $job['experience_required']) ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Work Shift</label>
                            <select name="shift" class="form-select">
                                <option value="day" <?= ($_POST['shift'] ?? $job['shift']) === 'day' ? 'selected' : '' ?>>Day</option>
                                <option value="night" <?= ($_POST['shift'] ?? $job['shift']) === 'night' ? 'selected' : '' ?>>Night</option>
                                <option value="rotational" <?= ($_POST['shift'] ?? $job['shift']) === 'rotational' ? 'selected' : '' ?>>Rotational</option>
                                <option value="flexible" <?= ($_POST['shift'] ?? $job['shift']) === 'flexible' ? 'selected' : '' ?>>Flexible</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Listing Status</label>
                            <select name="status" class="form-select">
                                <option value="active" <?= ($_POST['status'] ?? $job['status']) === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="paused" <?= ($_POST['status'] ?? $job['status']) === 'paused' ? 'selected' : '' ?>>Paused</option>
                                <option value="closed" <?= ($_POST['status'] ?? $job['status']) === 'closed' ? 'selected' : '' ?>>Closed</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Last Date to Apply</label>
                            <input type="date" name="last_date" class="form-control" value="<?= e($_POST['last_date'] ?? $job['last_date']) ?>">
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="jobs.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-brand px-4 shadow-sm">
                            <i class="bi bi-check-lg me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
