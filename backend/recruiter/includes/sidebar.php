<?php
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!-- Sidebar -->
<div id="sidebar-wrapper">
    <a href="index.php" class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-briefcase-fill"></i>
        </div>
        <div>
            <div class="lh-1">VoiceJob</div>
            <small class="text-white-50 fw-normal" style="font-size: 0.72rem;">Recruiter Portal</small>
        </div>
    </a>

    <div class="sidebar-heading">Main Menu</div>
    <ul class="sidebar-nav">
        <li>
            <a href="index.php" class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="job-create.php" class="nav-link <?= $currentScript === 'job-create.php' ? 'active' : '' ?>">
                <i class="bi bi-plus-circle-fill"></i> Post New Job
            </a>
        </li>
        <li>
            <a href="jobs.php" class="nav-link <?= in_array($currentScript, ['jobs.php', 'job-edit.php'], true) ? 'active' : '' ?>">
                <i class="bi bi-card-checklist"></i> My Job Listings
            </a>
        </li>
        <li>
            <a href="applicants.php" class="nav-link <?= $currentScript === 'applicants.php' ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i> Candidate Applicants
            </a>
        </li>
    </ul>

    <div class="sidebar-heading">Account & Settings</div>
    <ul class="sidebar-nav">
        <li>
            <a href="profile.php" class="nav-link <?= $currentScript === 'profile.php' ? 'active' : '' ?>">
                <i class="bi bi-building"></i> Company Profile
            </a>
        </li>
        <li>
            <a href="change-password.php" class="nav-link <?= $currentScript === 'change-password.php' ? 'active' : '' ?>">
                <i class="bi bi-shield-lock-fill"></i> Change Password
            </a>
        </li>
        <li>
            <a href="logout.php" class="nav-link text-danger mt-3">
                <i class="bi bi-box-arrow-right"></i> Sign Out
            </a>
        </li>
    </ul>

    <!-- Bottom Company Info Card -->
    <div class="p-3 mx-3 my-4 bg-dark bg-opacity-50 rounded-3 border border-secondary border-opacity-25 text-white-50 small">
        <div class="d-flex align-items-center mb-1">
            <i class="bi bi-patch-check-fill text-success me-2"></i>
            <span class="text-white fw-semibold text-truncate"><?= e($recruiter['company']) ?></span>
        </div>
        <div class="text-truncate" style="font-size: 0.75rem;"><i class="bi bi-person me-1"></i><?= e($recruiter['contact_person']) ?></div>
        <div class="mt-2 pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
            <span class="badge bg-success bg-opacity-25 text-success">Verified Partner</span>
            <a href="profile.php" class="text-white text-decoration-none small"><i class="bi bi-pencil"></i></a>
        </div>
    </div>
</div>
<!-- /#sidebar-wrapper -->
