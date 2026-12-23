<?php
declare(strict_types=1);

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

use App\Core\Database;

// 1. Fetch Key Metric Cards
// Check database driver (MySQL vs SQLite date functions compatibility)
$driver = Database::getInstance()->getAttribute(\PDO::ATTR_DRIVER_NAME);

if ($driver === 'sqlite') {
    $todayClause = "date(created_at) = date('now')";
    $weekClause = "created_at >= datetime('now', '-7 days')";
    $appTodayClause = "date(applied_at) = date('now')";
    $appWeekClause = "applied_at >= datetime('now', '-7 days')";
} else {
    $todayClause = "DATE(created_at) = CURDATE()";
    $weekClause = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $appTodayClause = "DATE(applied_at) = CURDATE()";
    $appWeekClause = "applied_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
}

$totalSeekers = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'seeker'");
$seekersToday = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'seeker' AND {$todayClause}");
$seekersWeek  = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'seeker' AND {$weekClause}");

$totalRecruiters = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'recruiter'");
$recruitersPending = (int)Database::fetchColumn("SELECT COUNT(*) FROM recruiter_profiles WHERE approval_status = 'pending'");
$recruitersToday = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'recruiter' AND {$todayClause}");

$activeJobs = (int)Database::fetchColumn("SELECT COUNT(*) FROM jobs WHERE status = 'active'");
$totalVacancies = (int)Database::fetchColumn("SELECT COALESCE(SUM(vacancies), 0) FROM jobs WHERE status = 'active'");
$jobsPending = (int)Database::fetchColumn("SELECT COUNT(*) FROM jobs WHERE status = 'pending'");

$totalApplications = (int)Database::fetchColumn("SELECT COUNT(*) FROM applications");
$applicationsToday = (int)Database::fetchColumn("SELECT COUNT(*) FROM applications WHERE {$appTodayClause}");
$applicationsWeek  = (int)Database::fetchColumn("SELECT COUNT(*) FROM applications WHERE {$appWeekClause}");

// 2. Fetch Chart Data: Jobs by Category
$categoryStats = Database::fetchAll("
    SELECT c.name, COUNT(j.id) as job_count
    FROM categories c
    LEFT JOIN jobs j ON j.category_id = c.id AND j.status = 'active'
    GROUP BY c.id, c.name
    HAVING job_count > 0
    ORDER BY job_count DESC
    LIMIT 8
");
$catLabels = array_column($categoryStats, 'name');
$catCounts = array_map('intval', array_column($categoryStats, 'job_count'));

// 3. Fetch Chart Data: Applications by City
$cityStats = Database::fetchAll("
    SELECT j.city, COUNT(a.id) as app_count
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    GROUP BY j.city
    ORDER BY app_count DESC
    LIMIT 7
");
$cityLabels = array_column($cityStats, 'city');
$cityCounts = array_map('intval', array_column($cityStats, 'app_count'));

// Fallback sample city data if fresh install with no applications yet
if (empty($cityLabels)) {
    $cityLabels = ['Patna', 'Gaya', 'Muzaffarpur', 'Bhagalpur', 'Begusarai', 'Darbhanga'];
    $cityCounts = [14, 9, 7, 5, 4, 3];
}

// 4. Fetch Chart Data: Daily Registrations (Last 7 Days)
$days = [];
$seekersDaily = [];
$recruitersDaily = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $days[] = date('d M', strtotime($date));

    if ($driver === 'sqlite') {
        $sCount = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'seeker' AND date(created_at) = :d", [':d' => $date]);
        $rCount = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'recruiter' AND date(created_at) = :d", [':d' => $date]);
    } else {
        $sCount = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'seeker' AND DATE(created_at) = :d", [':d' => $date]);
        $rCount = (int)Database::fetchColumn("SELECT COUNT(*) FROM users WHERE role = 'recruiter' AND DATE(created_at) = :d", [':d' => $date]);
    }

    $seekersDaily[] = $sCount;
    $recruitersDaily[] = $rCount;
}

// 5. Recent Applications
$recentApplications = Database::fetchAll("
    SELECT a.id, a.status, a.applied_at, 
           u.mobile as seeker_mobile, 
           sp.name as seeker_name,
           j.title as job_title, 
           j.city as job_city,
           rp.company as company_name
    FROM applications a
    INNER JOIN users u ON u.id = a.seeker_id
    LEFT JOIN seeker_profiles sp ON sp.user_id = u.id
    INNER JOIN jobs j ON j.id = a.job_id
    LEFT JOIN recruiter_profiles rp ON rp.user_id = j.recruiter_id
    ORDER BY a.applied_at DESC
    LIMIT 5
");

// 6. Pending Recruiter Approvals
$pendingRecruiters = Database::fetchAll("
    SELECT rp.*, u.mobile, u.created_at as registered_at
    FROM recruiter_profiles rp
    INNER JOIN users u ON u.id = rp.user_id
    WHERE rp.approval_status = 'pending'
    ORDER BY rp.created_at ASC
    LIMIT 5
");
?>

<!-- Page Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Administrative Overview</h3>
        <p class="text-muted mb-0">Live operational metrics and job portal statistics for Bihar.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <a href="seekers.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-people me-1"></i>View Seekers</a>
        <a href="announcements.php" class="btn btn-primary btn-sm"><i class="bi bi-megaphone me-1"></i>Broadcast Announcement</a>
    </div>
</div>

<!-- 4 Primary Stat Cards -->
<div class="row g-3 mb-4">
    <!-- Total Seekers -->
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-medium text-uppercase">Job Seekers</span>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
            <h2 class="fw-bold mb-1"><?= number_format($totalSeekers) ?></h2>
            <div class="text-muted small d-flex align-items-center">
                <span class="badge bg-success-subtle text-success me-1">+<?= $seekersToday ?> today</span>
                <span><?= $seekersWeek ?> this week</span>
            </div>
        </div>
    </div>

    <!-- Total Recruiters -->
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-medium text-uppercase">Recruiters</span>
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-building-check"></i>
                </div>
            </div>
            <h2 class="fw-bold mb-1"><?= number_format($totalRecruiters) ?></h2>
            <div class="text-muted small d-flex align-items-center">
                <?php if ($recruitersPending > 0): ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis me-1"><?= $recruitersPending ?> pending</span>
                <?php else: ?>
                    <span class="badge bg-success-subtle text-success me-1">All Approved</span>
                <?php endif; ?>
                <span>+<?= $recruitersToday ?> today</span>
            </div>
        </div>
    </div>

    <!-- Active Jobs -->
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-medium text-uppercase">Active Jobs</span>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-briefcase-fill"></i>
                </div>
            </div>
            <h2 class="fw-bold mb-1"><?= number_format($activeJobs) ?></h2>
            <div class="text-muted small d-flex align-items-center">
                <span class="badge bg-primary-subtle text-primary me-1"><?= number_format($totalVacancies) ?> Vacancies</span>
                <span>Open for applications</span>
            </div>
        </div>
    </div>

    <!-- Total Applications -->
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-medium text-uppercase">Applications</span>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-file-earmark-check-fill"></i>
                </div>
            </div>
            <h2 class="fw-bold mb-1"><?= number_format($totalApplications) ?></h2>
            <div class="text-muted small d-flex align-items-center">
                <span class="badge bg-success-subtle text-success me-1">+<?= $applicationsToday ?> today</span>
                <span><?= $applicationsWeek ?> this week</span>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-3 mb-4">
    <!-- Chart 1: Daily Registrations -->
    <div class="col-lg-7">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-graph-up text-primary me-2"></i>Daily User Registrations (Last 7 Days)</h6>
                <span class="badge bg-light text-muted border">Live Trends</span>
            </div>
            <div class="card-body p-3">
                <canvas id="registrationsChart" style="max-height: 280px; width: 100%;"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart 2: Jobs by Category -->
    <div class="col-lg-5">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart text-success me-2"></i>Jobs by Vocational Skill</h6>
                <a href="categories.php" class="small text-decoration-none">Manage Skills</a>
            </div>
            <div class="card-body p-3 d-flex align-items-center justify-content-center">
                <canvas id="categoryChart" style="max-height: 280px; width: 100%;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Chart & Quick Tables -->
<div class="row g-3 mb-4">
    <!-- Chart 3: Applications by City -->
    <div class="col-lg-5">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-geo-alt text-danger me-2"></i>Applications by Bihar City</h6>
                <span class="badge bg-light text-muted border">Top Geographic Distribution</span>
            </div>
            <div class="card-body p-3">
                <canvas id="cityChart" style="max-height: 280px; width: 100%;"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Job Applications -->
    <div class="col-lg-7">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Recent Job Applications</h6>
                <a href="applications.php" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th>Seeker</th>
                                <th>Job Title</th>
                                <th>City</th>
                                <th>Status</th>
                                <th>Applied At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentApplications)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No applications submitted yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentApplications as $app): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= e($app['seeker_name'] ?: 'Job Seeker #' . $app['id']) ?></div>
                                            <small class="text-muted"><?= e($app['seeker_mobile']) ?></small>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 180px;"><?= e($app['job_title']) ?></div>
                                            <small class="text-muted"><?= e($app['company_name'] ?: 'Direct Employer') ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= e($app['job_city']) ?></span></td>
                                        <td><?= status_badge($app['status']) ?></td>
                                        <td class="small text-muted"><?= format_date($app['applied_at']) ?></td>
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

<!-- Pending Recruiter Approvals Quick Section (if any) -->
<?php if (!empty($pendingRecruiters)): ?>
<div class="card table-card mb-4 border-warning border">
    <div class="card-header bg-warning bg-opacity-10 border-bottom py-3 d-flex align-items-center justify-content-between">
        <h6 class="fw-bold mb-0 text-warning-emphasis">
            <i class="bi bi-exclamation-circle-fill me-2"></i>Pending Recruiter Verifications (<?= count($pendingRecruiters) ?>)
        </h6>
        <a href="recruiters.php" class="btn btn-sm btn-warning">Review All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Company</th>
                        <th>Contact Person</th>
                        <th>Mobile</th>
                        <th>Registered</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingRecruiters as $rec): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($rec['company']) ?></td>
                            <td><?= e($rec['contact_person']) ?></td>
                            <td><?= e($rec['mobile']) ?></td>
                            <td class="small text-muted"><?= format_date($rec['registered_at']) ?></td>
                            <td>
                                <form action="recruiters.php" method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="user_id" value="<?= $rec['user_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-success px-2 py-1">
                                        <i class="bi bi-check-lg me-1"></i>Approve
                                    </button>
                                </form>
                                <a href="recruiter-view.php?id=<?= $rec['user_id'] ?>" class="btn btn-sm btn-outline-secondary px-2 py-1">
                                    Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Chart.js Scripts Initialization -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Daily Registrations Chart (Bar / Line)
    const regCtx = document.getElementById('registrationsChart');
    if (regCtx) {
        new Chart(regCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($days) ?>,
                datasets: [
                    {
                        label: 'Job Seekers',
                        data: <?= json_encode($seekersDaily) ?>,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2
                    },
                    {
                        label: 'Recruiters',
                        data: <?= json_encode($recruitersDaily) ?>,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2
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
    }

    // 2. Jobs by Category Chart (Doughnut)
    const catCtx = document.getElementById('categoryChart');
    if (catCtx) {
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($catLabels) ?>,
                datasets: [{
                    data: <?= json_encode($catCounts) ?>,
                    backgroundColor: [
                        '#2563eb', '#10b981', '#f59e0b', '#ef4444', 
                        '#8b5cf6', '#06b6d4', '#ec4899', '#64748b'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // 3. Applications by City Chart (Horizontal Bar)
    const cityCtx = document.getElementById('cityChart');
    if (cityCtx) {
        new Chart(cityCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($cityLabels) ?>,
                datasets: [{
                    label: 'Applications',
                    data: <?= json_encode($cityCounts) ?>,
                    backgroundColor: '#f59e0b',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
