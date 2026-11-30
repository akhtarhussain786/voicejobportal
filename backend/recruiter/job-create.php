<?php
declare(strict_types=1);

$pageTitle = 'Post New Job Opening';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

use App\Core\Database;
use App\Models\Job;
use App\Models\Setting;
use App\Models\ActivityLog;

$recruiterId = (int)$recruiter['id'];
$errors = [];

// Fetch Categories and Cities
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
    $lastDate           = trim((string)($_POST['last_date'] ?? ''));

    // Validation
    if (empty($title)) {
        $errors[] = 'Job Title / Role is required.';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Please select a valid job skill category.';
    }
    if (empty($description)) {
        $errors[] = 'Job Description is required.';
    }
    if (empty($city)) {
        $errors[] = 'Job Location City is required.';
    }
    if ($salaryMin > 0 && $salaryMax > 0 && $salaryMin > $salaryMax) {
        $errors[] = 'Minimum salary cannot exceed maximum salary.';
    }
    if (!in_array($shift, ['day', 'night', 'rotational', 'flexible'], true)) {
        $shift = 'day';
    }

    if (empty($errors)) {
        // Check Admin Approval Setting
        $requiresApproval = Setting::isJobApprovalRequired();
        $status = $requiresApproval ? 'pending' : 'active';

        $jobId = Job::create([
            'recruiter_id'        => $recruiterId,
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
            'last_date'           => !empty($lastDate) ? $lastDate : null,
            'status'              => $status,
        ]);

        ActivityLog::log($recruiterId, 'recruiter_create_job', "Posted job #{$jobId} ('{$title}') with status: {$status}", $_SERVER['REMOTE_ADDR'] ?? null);

        if ($requiresApproval) {
            set_flash('warning', "Job opening created! As per portal guidelines, new postings require administrator review and will be activated shortly.");
        } else {
            set_flash('success', "Job opening '{$title}' has been successfully published and is now active!");
        }

        header('Location: jobs.php');
        exit;
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1 text-dark">Create New Job Opening</h3>
                <p class="text-muted mb-0">Fill in the role specifications to reach candidates through voice and web.</p>
            </div>
            <a href="jobs.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Jobs
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm mb-4">
                <div class="fw-semibold small mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please correct the following:</div>
                <ul class="mb-0 small ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (Setting::isJobApprovalRequired()): ?>
            <div class="alert alert-warning py-2 small mb-4">
                <i class="bi bi-info-circle-fill me-1"></i> <strong>Note:</strong> Admin verification is currently enabled for new job posts. Your listing will be reviewed before appearing on the voice portal.
            </div>
        <?php endif; ?>

        <div class="card table-card mb-4">
            <div class="card-header">
                <span class="fw-bold text-dark">Job Role Information</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="job-create.php">
                    <?= csrf_field() ?>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Job Title / Designation <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Heavy Commercial Truck Driver" value="<?= e($_POST['title'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Category / Trade <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (int)($_POST['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Job Description & Responsibilities <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Detail the duties, vehicle type, daily hours, route, or equipment requirements..." required><?= e($_POST['description'] ?? '') ?></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Vacancies <span class="text-danger">*</span></label>
                            <input type="number" name="vacancies" class="form-control" min="1" max="500" value="<?= e($_POST['vacancies'] ?? '1') ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Min Monthly Salary (INR)</label>
                            <input type="number" name="salary_min" class="form-control" placeholder="e.g. 15000" step="500" value="<?= e($_POST['salary_min'] ?? '') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Max Monthly Salary (INR)</label>
                            <input type="number" name="salary_max" class="form-control" placeholder="e.g. 22000" step="500" value="<?= e($_POST['salary_max'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Job City / Location <span class="text-danger">*</span></label>
                            <select name="city" class="form-select" required id="citySelect">
                                <option value="">Select Bihar City</option>
                                <?php foreach ($cities as $c): ?>
                                    <option value="<?= e($c['name']) ?>" data-district="<?= e($c['district']) ?>" <?= ($_POST['city'] ?? '') === $c['name'] ? 'selected' : '' ?>>
                                        <?= e($c['name']) ?> (<?= e($c['district']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">District</label>
                            <input type="text" name="district" id="districtInput" class="form-control" placeholder="District name" value="<?= e($_POST['district'] ?? '') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Min Experience Required (Years)</label>
                            <input type="number" name="experience_required" class="form-control" step="0.5" min="0" placeholder="e.g. 2.0" value="<?= e($_POST['experience_required'] ?? '0.0') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Work Shift</label>
                            <select name="shift" class="form-select">
                                <option value="day" <?= ($_POST['shift'] ?? 'day') === 'day' ? 'selected' : '' ?>>Day Shift</option>
                                <option value="night" <?= ($_POST['shift'] ?? '') === 'night' ? 'selected' : '' ?>>Night Shift</option>
                                <option value="rotational" <?= ($_POST['shift'] ?? '') === 'rotational' ? 'selected' : '' ?>>Rotational</option>
                                <option value="flexible" <?= ($_POST['shift'] ?? '') === 'flexible' ? 'selected' : '' ?>>Flexible</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Last Date to Apply</label>
                            <input type="date" name="last_date" class="form-control" value="<?= e($_POST['last_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>">
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="jobs.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-brand px-4 shadow-sm">
                            <i class="bi bi-send-fill me-1"></i> Publish Job Listing
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const citySelect = document.getElementById('citySelect');
    const districtInput = document.getElementById('districtInput');
    if (citySelect && districtInput) {
        citySelect.addEventListener('change', function() {
            const selectedOpt = citySelect.options[citySelect.selectedIndex];
            const dist = selectedOpt.getAttribute('data-district');
            if (dist && !districtInput.value) {
                districtInput.value = dist;
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
