<?php
declare(strict_types=1);

$pageTitle = 'Candidate Applicants';
require_once __DIR__ . '/includes/auth.php';
require_approved_recruiter();

use App\Models\Job;
use App\Models\Application;
use App\Models\ActivityLog;

$recruiter = current_recruiter();
$recruiterId = (int)$recruiter['id'];

// 1. Handle Status Change Action (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';
    $applicationId = (int)($_POST['application_id'] ?? 0);
    $newStatus = trim((string)($_POST['new_status'] ?? ''));

    if ($action === 'update_status' && $applicationId > 0 && in_array($newStatus, ['applied', 'shortlisted', 'rejected', 'hired'], true)) {
        $updated = Application::updateStatusByRecruiter($applicationId, $recruiterId, $newStatus);
        if ($updated) {
            ActivityLog::log($recruiterId, 'recruiter_update_application', "Updated application #{$applicationId} status to {$newStatus}", $_SERVER['REMOTE_ADDR'] ?? null);
            set_flash('success', "Candidate application status changed to " . ucfirst($newStatus) . ".");
        } else {
            set_flash('danger', "Could not update application status or permission denied.");
        }
    }
    // Retain query parameters on redirect
    $queryString = !empty($_POST['query_string']) ? '?' . $_POST['query_string'] : '';
    header('Location: applicants.php' . $queryString);
    exit;
}

// 2. Filters
$filterJobId  = (int)($_GET['job_id'] ?? 0);
$filterStatus = trim((string)($_GET['status'] ?? ''));
$filterCity   = trim((string)($_GET['city'] ?? ''));
$filterMinExp = isset($_GET['min_exp']) && $_GET['min_exp'] !== '' ? (float)$_GET['min_exp'] : null;

$filters = [];
if ($filterJobId > 0) $filters['job_id'] = $filterJobId;
if (!empty($filterStatus) && in_array($filterStatus, ['applied', 'shortlisted', 'rejected', 'hired'], true)) $filters['status'] = $filterStatus;
if (!empty($filterCity)) $filters['city'] = $filterCity;
if ($filterMinExp !== null) $filters['min_exp'] = $filterMinExp;

// Fetch Applicants
$applicants = Application::listByRecruiter($recruiterId, $filters);

// 3. Handle CSV / Excel Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if (ob_get_level()) {
        ob_end_clean();
    }
    $filename = "applicants_export_" . date('Y-m-d_His') . ".csv";
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fputs($output, "\xEF\xBB\xBF");

    // CSV Header Row
    fputcsv($output, [
        'Application ID',
        'Job ID',
        'Job Title',
        'Candidate Name',
        'Mobile Number',
        'Age',
        'Gender',
        'City',
        'District',
        'Skill / Trade',
        'Experience (Years)',
        'Previous Employer',
        'Expected Salary (INR)',
        'Preferred Location',
        'Availability',
        'Education',
        'Vehicle / Tools',
        'Application Status',
        'Applied Date'
    ]);

    foreach ($applicants as $row) {
        fputcsv($output, [
            $row['application_id'],
            $row['job_id'],
            $row['job_title'],
            $row['seeker_name'] ?: 'Job Seeker #' . $row['seeker_id'],
            $row['seeker_profile_mobile'] ?: $row['seeker_user_mobile'],
            $row['age'] ?? 'N/A',
            ucfirst((string)($row['gender'] ?? 'N/A')),
            $row['seeker_city'] ?? 'N/A',
            $row['seeker_district'] ?? 'N/A',
            $row['seeker_skill'] ?? 'N/A',
            (float)($row['experience_years'] ?? 0.0),
            $row['prev_employer'] ?? 'N/A',
            $row['expected_salary'] ? '₹' . number_format((int)$row['expected_salary']) : 'N/A',
            $row['preferred_location'] ?? 'N/A',
            ucfirst((string)($row['availability'] ?? 'immediate')),
            $row['education'] ?? 'N/A',
            $row['has_vehicle_tools'] ?? 'N/A',
            ucfirst((string)$row['application_status']),
            $row['applied_at']
        ]);
    }

    fclose($output);
    exit;
}

// Fetch list of Recruiter's jobs for the filter dropdown
$recruiterJobs = Job::listByRecruiter($recruiterId);
$pipelineStats = Application::getPipelineStats($recruiterId);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">Candidate Applicants</h3>
        <p class="text-muted mb-0">Review profiles, filter by qualifications, contact via voice call, and update hiring statuses.</p>
    </div>
    <div class="mt-3 mt-md-0 d-flex gap-2">
        <a href="applicants.php?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export Excel / CSV
        </a>
    </div>
</div>

<!-- Filters Card -->
<div class="card table-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="applicants.php" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Filter by Job Posting</label>
                <select name="job_id" class="form-select form-select-sm">
                    <option value="">All Job Listings</option>
                    <?php foreach ($recruiterJobs as $j): ?>
                        <option value="<?= (int)$j['id'] ?>" <?= $filterJobId === (int)$j['id'] ? 'selected' : '' ?>>
                            <?= e($j['title']) ?> (<?= (int)$j['applicants_count'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Application Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="applied" <?= $filterStatus === 'applied' ? 'selected' : '' ?>>Applied (New)</option>
                    <option value="shortlisted" <?= $filterStatus === 'shortlisted' ? 'selected' : '' ?>>Shortlisted</option>
                    <option value="hired" <?= $filterStatus === 'hired' ? 'selected' : '' ?>>Hired</option>
                    <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Candidate City</label>
                <input type="text" name="city" class="form-control form-control-sm" placeholder="e.g. Patna, Gaya" value="<?= e($filterCity) ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Min Experience (Yrs)</label>
                <input type="number" name="min_exp" class="form-control form-control-sm" step="0.5" min="0" placeholder="e.g. 2.0" value="<?= $filterMinExp !== null ? (float)$filterMinExp : '' ?>">
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-brand btn-sm w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="applicants.php" class="btn btn-outline-secondary btn-sm" title="Clear Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Applicants Table Card -->
<div class="card table-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="bi bi-person-lines-fill text-success me-2"></i>Applications List (<?= count($applicants) ?>)
        </span>
        <div class="d-flex gap-2">
            <span class="badge bg-secondary"><?= (int)$pipelineStats['applied_count'] ?> Applied</span>
            <span class="badge bg-info text-dark"><?= (int)$pipelineStats['shortlisted_count'] ?> Shortlisted</span>
            <span class="badge bg-success"><?= (int)$pipelineStats['hired_count'] ?> Hired</span>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($applicants)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-people fs-1 d-block mb-2"></i>
                <h5 class="fw-semibold">No applicants found matching filter criteria</h5>
                <p class="small text-muted mb-0">Try clearing filters or posting more job openings.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive p-3">
                <table class="table table-hover align-middle datatable w-100">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Candidate Details</th>
                            <th>Applied Role</th>
                            <th>Skill & Experience</th>
                            <th>Location</th>
                            <th>Expected Salary</th>
                            <th>Status</th>
                            <th>Applied On</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applicants as $app): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 40px; height: 40px; flex-shrink: 0;">
                                            <?= strtoupper(substr($app['seeker_name'] ?: 'S', 0, 1)) ?>
                                        </div>
                                        <div>
                                            <a href="#" class="fw-bold text-dark text-decoration-none" data-bs-toggle="modal" data-bs-target="#profileModal<?= (int)$app['application_id'] ?>">
                                                <?= e($app['seeker_name'] ?: 'Candidate #' . $app['seeker_id']) ?>
                                            </a>
                                            <div class="small text-muted">
                                                <i class="bi bi-phone me-1"></i><?= e($app['seeker_profile_mobile'] ?: $app['seeker_user_mobile']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-medium text-dark"><?= e($app['job_title']) ?></span>
                                    <small class="text-muted d-block">ID: #<?= (int)$app['job_id'] ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($app['seeker_skill'] ?: 'General') ?></span>
                                    <small class="text-muted d-block"><?= (float)$app['experience_years'] ?> yrs experience</small>
                                </td>
                                <td>
                                    <small class="text-dark"><i class="bi bi-geo-alt text-muted me-1"></i><?= e($app['seeker_city'] ?: 'Bihar') ?></small>
                                </td>
                                <td>
                                    <?php if (!empty($app['expected_salary'])): ?>
                                        <span class="fw-semibold text-dark">₹<?= number_format((int)$app['expected_salary']) ?></span>
                                        <small class="text-muted d-block">/ mo</small>
                                    <?php else: ?>
                                        <small class="text-muted">Not specified</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badge = match ($app['application_status']) {
                                        'applied'     => 'bg-secondary',
                                        'shortlisted' => 'bg-info text-dark',
                                        'hired'       => 'bg-success',
                                        'rejected'    => 'bg-danger',
                                        default       => 'bg-light text-dark',
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= ucfirst(e($app['application_status'])) ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= date('d M, Y', strtotime($app['applied_at'])) ?></small>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <!-- Click-to-call Button -->
                                        <a href="tel:<?= e($app['seeker_profile_mobile'] ?: $app['seeker_user_mobile']) ?>" class="btn btn-sm btn-outline-success" title="Direct Voice Call">
                                            <i class="bi bi-telephone-fill"></i> <span class="d-none d-md-inline ms-1">Call</span>
                                        </a>

                                        <!-- View Full Profile Button -->
                                        <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#profileModal<?= (int)$app['application_id'] ?>" title="View Full Profile">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <!-- Quick Status Change Dropdown -->
                                        <div class="dropdown d-inline-block">
                                            <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                Status
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                <li><h6 class="dropdown-header small">Change Candidate Status</h6></li>
                                                <li>
                                                    <form method="POST" action="applicants.php">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
                                                        <input type="hidden" name="new_status" value="shortlisted">
                                                        <input type="hidden" name="query_string" value="<?= htmlspecialchars($_SERVER['QUERY_STRING'] ?? '') ?>">
                                                        <button type="submit" class="dropdown-item small text-info"><i class="bi bi-person-check me-2"></i>Shortlist</button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" action="applicants.php">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
                                                        <input type="hidden" name="new_status" value="hired">
                                                        <input type="hidden" name="query_string" value="<?= htmlspecialchars($_SERVER['QUERY_STRING'] ?? '') ?>">
                                                        <button type="submit" class="dropdown-item small text-success"><i class="bi bi-trophy me-2"></i>Mark as Hired</button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" action="applicants.php">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
                                                        <input type="hidden" name="new_status" value="rejected">
                                                        <input type="hidden" name="query_string" value="<?= htmlspecialchars($_SERVER['QUERY_STRING'] ?? '') ?>">
                                                        <button type="submit" class="dropdown-item small text-danger"><i class="bi bi-x-circle me-2"></i>Reject</button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" action="applicants.php">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
                                                        <input type="hidden" name="new_status" value="applied">
                                                        <input type="hidden" name="query_string" value="<?= htmlspecialchars($_SERVER['QUERY_STRING'] ?? '') ?>">
                                                        <button type="submit" class="dropdown-item small text-secondary"><i class="bi bi-arrow-counterclockwise me-2"></i>Reset to Applied</button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Candidate Full Profile Modal -->
                            <div class="modal fade" id="profileModal<?= (int)$app['application_id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Candidate Profile - <?= e($app['seeker_name'] ?: 'Seeker #' . $app['seeker_id']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="row g-4">
                                                <div class="col-md-4 text-center border-end">
                                                    <div class="rounded-circle bg-light border text-secondary d-inline-flex align-items-center justify-content-center mb-3" style="width: 90px; height: 90px; font-size: 2.2rem; font-weight: bold;">
                                                        <?= strtoupper(substr($app['seeker_name'] ?: 'S', 0, 1)) ?>
                                                    </div>
                                                    <h5 class="fw-bold mb-1"><?= e($app['seeker_name'] ?: 'Candidate #' . $app['seeker_id']) ?></h5>
                                                    <span class="badge bg-success bg-opacity-10 text-success mb-2"><?= e($app['seeker_skill'] ?: 'General Worker') ?></span>
                                                    <div class="text-muted small mb-3"><i class="bi bi-geo-alt me-1"></i><?= e($app['seeker_city'] ?: 'Bihar') ?>, <?= e($app['seeker_district'] ?: '') ?></div>

                                                    <!-- Click to Call in Modal -->
                                                    <a href="tel:<?= e($app['seeker_profile_mobile'] ?: $app['seeker_user_mobile']) ?>" class="btn btn-success w-100 shadow-sm mb-2">
                                                        <i class="bi bi-telephone-fill me-1"></i> Call <?= e($app['seeker_profile_mobile'] ?: $app['seeker_user_mobile']) ?>
                                                    </a>
                                                    <small class="text-muted d-block">Voice-first verified candidate</small>
                                                </div>

                                                <div class="col-md-8">
                                                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Application for: <?= e($app['job_title']) ?></h6>

                                                    <div class="row g-3 small">
                                                        <div class="col-6">
                                                            <span class="text-muted d-block">Experience:</span>
                                                            <strong class="text-dark"><?= (float)$app['experience_years'] ?> Years</strong>
                                                        </div>
                                                        <div class="col-6">
                                                            <span class="text-muted d-block">Expected Salary:</span>
                                                            <strong class="text-dark"><?= $app['expected_salary'] ? '₹' . number_format((int)$app['expected_salary']) . ' / month' : 'Negotiable' ?></strong>
                                                        </div>

                                                        <div class="col-6">
                                                            <span class="text-muted d-block">Previous Employer:</span>
                                                            <span class="text-dark"><?= e($app['prev_employer'] ?: 'Not specified') ?></span>
                                                        </div>
                                                        <div class="col-6">
                                                            <span class="text-muted d-block">Availability:</span>
                                                            <span class="text-dark text-capitalize"><?= e(str_replace('_', ' ', (string)($app['availability'] ?? 'immediate'))) ?></span>
                                                        </div>

                                                        <div class="col-6">
                                                            <span class="text-muted d-block">Education:</span>
                                                            <span class="text-dark"><?= e($app['education'] ?: 'Basic schooling') ?></span>
                                                        </div>
                                                        <div class="col-6">
                                                            <span class="text-muted d-block">Demographics:</span>
                                                            <span class="text-dark"><?= e((string)($app['age'] ?? 'N/A')) ?> yrs, <?= ucfirst(e((string)($app['gender'] ?? 'N/A'))) ?></span>
                                                        </div>

                                                        <div class="col-12">
                                                            <span class="text-muted d-block">Preferred Locations:</span>
                                                            <span class="text-dark"><?= e($app['preferred_location'] ?: 'Open across district') ?></span>
                                                        </div>

                                                        <div class="col-12">
                                                            <span class="text-muted d-block">Tools & Commercial Vehicle:</span>
                                                            <span class="text-dark"><?= e($app['has_vehicle_tools'] ?: 'None reported') ?></span>
                                                        </div>
                                                    </div>

                                                    <!-- Status Update inside Modal -->
                                                    <div class="mt-4 p-3 bg-light rounded-3 border">
                                                        <span class="fw-semibold small d-block mb-2 text-dark">Update Candidate Status</span>
                                                        <form method="POST" action="applicants.php" class="d-flex gap-2">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="update_status">
                                                            <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
                                                            <input type="hidden" name="query_string" value="<?= htmlspecialchars($_SERVER['QUERY_STRING'] ?? '') ?>">

                                                            <button type="submit" name="new_status" value="shortlisted" class="btn btn-sm btn-info text-white flex-grow-1">
                                                                <i class="bi bi-person-check me-1"></i> Shortlist
                                                            </button>
                                                            <button type="submit" name="new_status" value="hired" class="btn btn-sm btn-success flex-grow-1">
                                                                <i class="bi bi-trophy me-1"></i> Hire
                                                            </button>
                                                            <button type="submit" name="new_status" value="rejected" class="btn btn-sm btn-danger flex-grow-1">
                                                                <i class="bi bi-x me-1"></i> Reject
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- /.modal -->
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
