<?php
declare(strict_types=1);

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

use App\Models\Job;
use App\Models\Application;

$recruiterId = (int)$recruiter['id'];

// Fetch Metrics
$jobStats = Job::getStatsByRecruiter($recruiterId);
$pipelineStats = Application::getPipelineStats($recruiterId);
$applicantsPerJob = Application::getApplicantsPerJob($recruiterId);
$recentApplications = array_slice(Application::listByRecruiter($recruiterId, []), 0, 8);

// Prepare Chart Data
$jobLabels = [];
$jobApplicantsData = [];
$jobVacanciesData = [];

foreach ($applicantsPerJob as $item) {
    // Truncate job title if long
    $title = strlen($item['title']) > 20 ? substr($item['title'], 0, 18) . '...' : $item['title'];
    $jobLabels[] = $title;
    $jobApplicantsData[] = (int)$item['applicants_count'];
    $jobVacanciesData[] = (int)$item['vacancies'];
}
?>

<!-- Welcome Banner -->
<div class="card border-0 mb-4 text-white rounded-3 shadow-sm" style="background: linear-gradient(135deg, #064e3b 0%, #059669 100%);">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
            <div class="mb-3 mb-md-0">
                <span class="badge bg-white bg-opacity-25 text-white mb-2"><i class="bi bi-building me-1"></i><?= e($recruiter['company']) ?></span>
                <h3 class="fw-bold mb-1">Welcome back, <?= e($recruiter['contact_person']) ?>!</h3>
                <p class="mb-0 text-white-50">Manage your active listings, track candidate applications, and hire voice-verified talent.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="job-create.php" class="btn btn-light fw-semibold text-success shadow-sm">
                    <i class="bi bi-plus-circle me-1"></i> Post New Job
                </a>
                <a href="applicants.php" class="btn btn-outline-light">
                    <i class="bi bi-people me-1"></i> Review Applicants
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <!-- Active Jobs -->
    <div class="col-xl-3 col-sm-6">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Active Jobs</span>
                    <h3 class="fw-bold mt-1 mb-0 text-dark"><?= number_format((int)$jobStats['active_jobs']) ?></h3>
                    <small class="text-muted"><?= (int)$jobStats['total_jobs'] ?> total postings</small>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-briefcase"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Applicants -->
    <div class="col-xl-3 col-sm-6">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Total Applicants</span>
                    <h3 class="fw-bold mt-1 mb-0 text-primary"><?= number_format((int)$pipelineStats['total_applicants']) ?></h3>
                    <small class="text-muted"><?= (int)$pipelineStats['applied_count'] ?> pending review</small>
                </div>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-people"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Shortlisted -->
    <div class="col-xl-3 col-sm-6">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Shortlisted</span>
                    <h3 class="fw-bold mt-1 mb-0 text-info"><?= number_format((int)$pipelineStats['shortlisted_count']) ?></h3>
                    <small class="text-muted">In interview pipeline</small>
                </div>
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-person-check"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Hired Candidates -->
    <div class="col-xl-3 col-sm-6">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Hired Workers</span>
                    <h3 class="fw-bold mt-1 mb-0 text-success"><?= number_format((int)$pipelineStats['hired_count']) ?></h3>
                    <small class="text-muted"><?= (int)$jobStats['active_vacancies'] ?> open vacancies left</small>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-trophy"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <!-- Applicants by Job Bar Chart -->
    <div class="col-lg-8">
        <div class="card table-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-bar-chart-line-fill text-success me-2"></i>Applicants & Vacancies per Job</span>
                <a href="jobs.php" class="btn btn-sm btn-link text-decoration-none p-0 text-success">View All Jobs &rarr;</a>
            </div>
            <div class="card-body">
                <?php if (empty($jobLabels)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-clipboard-x fs-1 d-block mb-2"></i>
                        No job postings found. Click <a href="job-create.php">Post a Job</a> to start receiving applicants!
                    </div>
                <?php else: ?>
                    <div style="height: 280px; position: relative;">
                        <canvas id="jobApplicantsChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Pipeline Doughnut Chart -->
    <div class="col-lg-4">
        <div class="card table-card h-100">
            <div class="card-header">
                <span class="fw-bold text-dark"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Candidate Pipeline Status</span>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <?php if ((int)$pipelineStats['total_applicants'] === 0): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-hourglass-top fs-1 d-block mb-2"></i>
                        No candidate applications received yet.
                    </div>
                <?php else: ?>
                    <div style="height: 220px; width: 100%; position: relative;">
                        <canvas id="pipelineChart"></canvas>
                    </div>
                    <div class="w-100 mt-3 pt-2 border-top">
                        <div class="row text-center small">
                            <div class="col-3">
                                <span class="d-block text-secondary fw-bold"><?= (int)$pipelineStats['applied_count'] ?></span>
                                <span class="text-muted" style="font-size: 0.72rem;">Applied</span>
                            </div>
                            <div class="col-3">
                                <span class="d-block text-info fw-bold"><?= (int)$pipelineStats['shortlisted_count'] ?></span>
                                <span class="text-muted" style="font-size: 0.72rem;">Shortlist</span>
                            </div>
                            <div class="col-3">
                                <span class="d-block text-success fw-bold"><?= (int)$pipelineStats['hired_count'] ?></span>
                                <span class="text-muted" style="font-size: 0.72rem;">Hired</span>
                            </div>
                            <div class="col-3">
                                <span class="d-block text-danger fw-bold"><?= (int)$pipelineStats['rejected_count'] ?></span>
                                <span class="text-muted" style="font-size: 0.72rem;">Rejected</span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Applicants Table -->
<div class="card table-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark"><i class="bi bi-people-fill text-success me-2"></i>Recent Candidate Applications</span>
        <a href="applicants.php" class="btn btn-sm btn-outline-success">View All (<?= (int)$pipelineStats['total_applicants'] ?>)</a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentApplications)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                No candidate applications yet. Once job seekers apply via voice or online, they will appear here.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Candidate</th>
                            <th>Applied Job</th>
                            <th>Skill & Experience</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Applied On</th>
                            <th class="text-end">Direct Contact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentApplications as $app): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 38px; height: 38px;">
                                            <?= strtoupper(substr($app['seeker_name'] ?: 'S', 0, 1)) ?>
                                        </div>
                                        <div>
                                            <a href="applicants.php?job_id=<?= (int)$app['job_id'] ?>" class="fw-semibold text-dark text-decoration-none">
                                                <?= e($app['seeker_name'] ?: 'Job Seeker #' . $app['seeker_id']) ?>
                                            </a>
                                            <div class="text-muted small"><?= e($app['seeker_profile_mobile'] ?: $app['seeker_user_mobile']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-medium text-dark"><?= e($app['job_title']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($app['seeker_skill'] ?: 'General') ?></span>
                                    <small class="text-muted d-block"><?= (float)$app['experience_years'] ?> yrs exp</small>
                                </td>
                                <td>
                                    <small class="text-dark"><i class="bi bi-geo-alt text-muted me-1"></i><?= e($app['seeker_city'] ?: 'Bihar') ?></small>
                                </td>
                                <td>
                                    <?php
                                    $statusBadge = match ($app['application_status']) {
                                        'applied'     => 'bg-secondary',
                                        'shortlisted' => 'bg-info text-dark',
                                        'hired'       => 'bg-success',
                                        'rejected'    => 'bg-danger',
                                        default       => 'bg-light text-dark',
                                    };
                                    ?>
                                    <span class="badge <?= $statusBadge ?>"><?= ucfirst(e($app['application_status'])) ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= date('d M, Y', strtotime($app['applied_at'])) ?></small>
                                </td>
                                <td class="text-end">
                                    <a href="tel:<?= e($app['seeker_profile_mobile'] ?: $app['seeker_user_mobile']) ?>" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-telephone-fill me-1"></i> Call
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($jobLabels)): ?>
    // Bar Chart
    const ctxBar = document.getElementById('jobApplicantsChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: <?= json_encode($jobLabels) ?>,
            datasets: [
                {
                    label: 'Applicants',
                    data: <?= json_encode($jobApplicantsData) ?>,
                    backgroundColor: '#059669',
                    borderRadius: 6,
                },
                {
                    label: 'Vacancies',
                    data: <?= json_encode($jobVacanciesData) ?>,
                    backgroundColor: '#e2e8f0',
                    borderRadius: 6,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });
    <?php endif; ?>

    <?php if ((int)$pipelineStats['total_applicants'] > 0): ?>
    // Doughnut Chart
    const ctxDoughnut = document.getElementById('pipelineChart').getContext('2d');
    new Chart(ctxDoughnut, {
        type: 'doughnut',
        data: {
            labels: ['Applied', 'Shortlisted', 'Hired', 'Rejected'],
            datasets: [{
                data: [
                    <?= (int)$pipelineStats['applied_count'] ?>,
                    <?= (int)$pipelineStats['shortlisted_count'] ?>,
                    <?= (int)$pipelineStats['hired_count'] ?>,
                    <?= (int)$pipelineStats['rejected_count'] ?>
                ],
                backgroundColor: ['#64748b', '#0ea5e9', '#10b981', '#ef4444'],
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            cutout: '70%'
        }
    });
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
