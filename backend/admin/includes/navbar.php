<!-- Page Content Wrapper -->
<div id="page-content-wrapper">
    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg top-navbar sticky-top">
    <div class="container-fluid px-0">
        <button class="btn btn-outline-secondary btn-sm me-3 border-0" id="sidebarToggle" type="button">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div class="d-none d-md-flex align-items-center">
            <span class="text-muted small fw-medium">
                <i class="bi bi-calendar3 me-1"></i> <?= date('l, d M Y') ?>
            </span>
            <span class="badge bg-light text-dark border ms-3">
                <i class="bi bi-circle-fill text-success me-1" style="font-size: 0.5rem;"></i> System Live
            </span>
        </div>

        <div class="ms-auto d-flex align-items-center gap-3">
            <a href="../api/v1/" target="_blank" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center">
                <i class="bi bi-code-slash me-1"></i> API v1
            </a>

            <div class="dropdown">
                <button class="btn btn-link text-decoration-none dropdown-toggle p-0 d-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 34px; height: 34px; font-weight: 600; font-size: 0.85rem;">
                        <?= strtoupper(substr($adminUser['name'] ?? 'A', 0, 1)) ?>
                    </div>
                    <div class="d-none d-sm-block text-start">
                        <div class="text-dark fw-semibold" style="font-size: 0.85rem; line-height: 1.2;"><?= e($adminUser['name'] ?? 'Admin') ?></div>
                        <small class="text-muted" style="font-size: 0.72rem;"><?= e($adminUser['email'] ?? $adminUser['mobile']) ?></small>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-semibold"><?= e($adminUser['name']) ?></div>
                        <small class="text-muted"><?= is_super_admin() ? 'Super Admin' : 'Sub-Admin' ?></small>
                    </li>
                    <li><a class="dropdown-item py-2" href="index.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                    <li><a class="dropdown-item py-2" href="activity-logs.php"><i class="bi bi-clock-history me-2"></i>My Activity</a></li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">
    <?php display_flash(); ?>
