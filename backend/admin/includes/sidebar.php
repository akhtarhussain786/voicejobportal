<?php
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar Navigation -->
<div id="sidebar-wrapper">
    <a href="index.php" class="sidebar-brand">
        <i class="bi bi-mic-fill text-primary me-2 fs-4"></i>
        <span>Voice Job Portal</span>
    </a>

    <div class="px-3 py-3 border-bottom border-secondary border-opacity-25 d-flex align-items-center">
        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px; font-weight: 600;">
            <?= strtoupper(substr($adminUser['name'] ?? 'A', 0, 1)) ?>
        </div>
        <div class="overflow-hidden">
            <div class="text-white text-truncate fw-semibold" style="font-size: 0.88rem;"><?= e($adminUser['name'] ?? 'Admin') ?></div>
            <span class="badge bg-secondary bg-opacity-50 text-light" style="font-size: 0.7rem; font-weight: 500;">
                <?= is_super_admin() ? 'Super Administrator' : 'Sub-Administrator' ?>
            </span>
        </div>
    </div>

    <ul class="sidebar-nav">
        <li class="sidebar-heading">Core</li>
        <li>
            <a href="index.php" class="nav-link <?= $currentFile === 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="sidebar-heading">Portal Management</li>
        <?php if (has_permission('manage_seekers')): ?>
        <li>
            <a href="seekers.php" class="nav-link <?= in_array($currentFile, ['seekers.php', 'seeker-view.php']) ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i>
                <span>Job Seekers</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (has_permission('manage_recruiters')): ?>
        <li>
            <a href="recruiters.php" class="nav-link <?= in_array($currentFile, ['recruiters.php', 'recruiter-view.php']) ? 'active' : '' ?>">
                <i class="bi bi-building-check"></i>
                <span>Recruiters</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (has_permission('manage_jobs')): ?>
        <li>
            <a href="jobs.php" class="nav-link <?= in_array($currentFile, ['jobs.php', 'job-edit.php']) ? 'active' : '' ?>">
                <i class="bi bi-briefcase-fill"></i>
                <span>Job Listings</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (has_permission('manage_applications')): ?>
        <li>
            <a href="applications.php" class="nav-link <?= $currentFile === 'applications.php' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-person-fill"></i>
                <span>Applications</span>
            </a>
        </li>
        <?php endif; ?>

        <li class="sidebar-heading">Master & Outreach</li>
        <?php if (has_permission('manage_master')): ?>
        <li>
            <a href="categories.php" class="nav-link <?= $currentFile === 'categories.php' ? 'active' : '' ?>">
                <i class="bi bi-tags-fill"></i>
                <span>Categories / Skills</span>
            </a>
        </li>
        <li>
            <a href="cities.php" class="nav-link <?= $currentFile === 'cities.php' ? 'active' : '' ?>">
                <i class="bi bi-geo-alt-fill"></i>
                <span>Cities & Districts</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (has_permission('send_announcements')): ?>
        <li>
            <a href="announcements.php" class="nav-link <?= $currentFile === 'announcements.php' ? 'active' : '' ?>">
                <i class="bi bi-megaphone-fill"></i>
                <span>Announcements</span>
            </a>
        </li>
        <?php endif; ?>

        <li class="sidebar-heading">Administration</li>
        <?php if (is_super_admin() || has_permission('manage_subadmins')): ?>
        <li>
            <a href="subadmins.php" class="nav-link <?= in_array($currentFile, ['subadmins.php', 'subadmin-edit.php']) ? 'active' : '' ?>">
                <i class="bi bi-person-badge-fill"></i>
                <span>Sub-Admins & RBAC</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (has_permission('view_logs')): ?>
        <li>
            <a href="activity-logs.php" class="nav-link <?= $currentFile === 'activity-logs.php' ? 'active' : '' ?>">
                <i class="bi bi-clock-history"></i>
                <span>Activity Logs</span>
            </a>
        </li>
        <li>
            <a href="reports.php" class="nav-link <?= $currentFile === 'reports.php' ? 'active' : '' ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Analytics & Reports</span>
            </a>
        </li>
        <?php endif; ?>

        <li class="sidebar-heading">Account</li>
        <li>
            <a href="logout.php" class="nav-link text-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span>Sign Out</span>
            </a>
        </li>
    </ul>
</div>
<!-- /#sidebar-wrapper -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
