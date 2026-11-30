<?php
declare(strict_types=1);

$pageTitle = 'Platform Analytics & Reports';
require_once __DIR__ . '/includes/auth.php';
require_permission('view_logs');

use App\Core\Database;

// 1. Recruitment Funnel Statistics
$totalApps = (int)Database::fetchColumn("SELECT COUNT(*) FROM applications");
$appliedCount = (int)Database::fetchColumn("SELECT COUNT(*) FROM applications WHERE status = 'applied'");
$shortlistedCount = (int)Database::fetchColumn("SELECT COUNT(*) FROM applications WHERE status = 'shortlisted'");
$hiredCount = (int)Database::fetchColumn("SELECT COUNT(*) FROM applications WHERE status = 'hired'");
$rejectedCount = (int)Database::fetchColumn("SELECT COUNT(*) FROM applications WHERE status = 'rejected'");

$hiredRate = $totalApps > 0 ? round(($hiredCount / $totalApps) * 100, 1) : 0;
$shortlistRate = $totalApps > 0 ? round(($shortlistedCount / $totalApps) * 100, 1) : 0;

// 2. Skill Supply Breakdown (Candidates by Skill)
$skillSupply = Database::fetchAll("
    SELECT sp.skill, COUNT(sp.id) as candidate_count, 
           ROUND(AVG(sp.expected_salary)) as avg_salary,
           ROUND(AVG(sp.experience_years), 1) as avg_exp
    FROM seeker_profiles sp
    WHERE sp.skill IS NOT NULL AND sp.skill != ''
    GROUP BY sp.skill
    ORDER BY candidate_count DESC
    LIMIT 15
");

// 3. Regional Job Demand (Jobs by Bihar City)
$cityDemand = Database::fetchAll("
    SELECT j.city, j.district, 
           COUNT(j.id) as active_jobs, 
           SUM(j.vacancies) as total_vacancies,
           ROUND(AVG(j.salary_max)) as avg_salary_max,
           (SELECT COUNT(*) FROM applications a INNER JOIN jobs j2 ON j2.id = a.job_id WHERE j2.city = j.city) as applications_received
    FROM jobs j
    WHERE j.status = 'active'
    GROUP BY j.city, j.district
    ORDER BY total_vacancies DESC
");

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Recruitment Analytics & Insights</h3>
        <p class="text-muted mb-0">Aggregate reports on candidate supply, wage expectations, and geographic labor demand in Bihar.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <button class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Report</button>
    </div>
</div>

<!-- Conversion Funnel Section -->
<div class="card table-card mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-funnel-fill text-primary me-2"></i>Platform Hiring Conversion Funnel</h6>
    </div>
    <div class="card-body p-4">
        <div class="row g-3 text-center">
            <div class="col-md-3">
                <div class="p-3 bg-light rounded border">
                    <span class="text-muted small text-uppercase fw-semibold">1. Applications Submitted</span>
                    <h2 class="fw-bold text-dark mt-2 mb-1"><?= number_format($totalApps) ?></h2>
                    <span class="badge bg-secondary-subtle text-secondary">100% Top of Funnel</span>
                </div>
            </div>

            <div class="col-md-3">
                <div class="p-3 bg-light rounded border">
                    <span class="text-muted small text-uppercase fw-semibold">2. Shortlisted by Employers</span>
                    <h2 class="fw-bold text-info mt-2 mb-1"><?= number_format($shortlistedCount) ?></h2>
                    <span class="badge bg-info-subtle text-info border"><?= $shortlistRate ?>% Shortlisted</span>
                </div>
            </div>

            <div class="col-md-3">
                <div class="p-3 bg-light rounded border">
                    <span class="text-muted small text-uppercase fw-semibold">3. Successfully Hired</span>
                    <h2 class="fw-bold text-success mt-2 mb-1"><?= number_format($hiredCount) ?></h2>
                    <span class="badge bg-success-subtle text-success border"><?= $hiredRate ?>% Placement Rate</span>
                </div>
            </div>

            <div class="col-md-3">
                <div class="p-3 bg-light rounded border">
                    <span class="text-muted small text-uppercase fw-semibold">4. Not Selected</span>
                    <h2 class="fw-bold text-danger mt-2 mb-1"><?= number_format($rejectedCount) ?></h2>
                    <span class="badge bg-danger-subtle text-danger border">Archived / Rejected</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Skill Supply Table -->
    <div class="col-lg-6">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Candidate Supply by Vocational Skill</h6>
                <span class="badge bg-light text-muted border">Top Profiles</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th>Primary Skill</th>
                                <th>Candidates</th>
                                <th>Avg Experience</th>
                                <th>Avg Expected Salary</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($skillSupply)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No skill metrics recorded yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($skillSupply as $ss): ?>
                                    <tr>
                                        <td class="fw-semibold"><i class="bi bi-check2 text-primary me-1"></i><?= e($ss['skill']) ?></td>
                                        <td><span class="badge bg-primary-subtle text-primary border"><?= $ss['candidate_count'] ?> Candidates</span></td>
                                        <td><?= $ss['avg_exp'] ?> Years</td>
                                        <td class="fw-bold text-success"><?= format_currency($ss['avg_salary']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Regional Job Demand Table -->
    <div class="col-lg-6">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Job Demand & Vacancies by Bihar City</h6>
                <span class="badge bg-light text-muted border">Active Postings</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th>City / District</th>
                                <th>Active Jobs</th>
                                <th>Open Vacancies</th>
                                <th>Avg Upper Wage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cityDemand)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No regional job demand recorded yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($cityDemand as $cd): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <?= e($cd['city']) ?>
                                            <small class="text-muted d-block"><?= e($cd['district']) ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= $cd['active_jobs'] ?> Jobs</span></td>
                                        <td><span class="badge bg-success-subtle text-success border fw-bold"><?= $cd['total_vacancies'] ?> Vacancies</span></td>
                                        <td class="fw-bold text-dark"><?= format_currency($cd['avg_salary_max']) ?></td>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
