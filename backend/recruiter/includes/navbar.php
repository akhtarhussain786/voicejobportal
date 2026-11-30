<!-- Top Navigation Bar -->
<div id="page-content-wrapper">
    <nav class="navbar navbar-expand-lg recruiter-topbar sticky-top">
        <div class="container-fluid px-0">
            <button class="btn btn-outline-secondary btn-sm me-3" id="sidebarToggle" type="button">
                <i class="bi bi-list fs-5"></i>
            </button>

            <div class="d-none d-md-flex align-items-center">
                <h5 class="fw-bold mb-0 text-dark"><?= e($currentPage) ?></h5>
            </div>

            <div class="ms-auto d-flex align-items-center gap-3">
                <a href="job-create.php" class="btn btn-brand btn-sm d-flex align-items-center">
                    <i class="bi bi-plus-lg me-1"></i> Post a Job
                </a>

                <div class="vr mx-1 d-none d-sm-block"></div>

                <!-- Recruiter User Dropdown -->
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="rounded-circle bg-emerald text-white d-flex align-items-center justify-content-center fw-bold me-2" style="width: 36px; height: 36px; background-color: #059669;">
                            <?= strtoupper(substr($recruiter['company'] ?: 'R', 0, 1)) ?>
                        </div>
                        <div class="d-none d-sm-block text-start lh-1">
                            <span class="fw-semibold small d-block"><?= e($recruiter['company']) ?></span>
                            <span class="text-muted" style="font-size: 0.72rem;"><?= e($recruiter['contact_person']) ?></span>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-2 mt-2" aria-labelledby="userMenu" style="min-width: 200px;">
                        <li class="px-3 py-2 border-bottom">
                            <p class="mb-0 fw-semibold small text-dark"><?= e($recruiter['contact_person']) ?></p>
                            <small class="text-muted text-truncate d-block"><?= e($recruiter['email'] ?: $recruiter['mobile']) ?></small>
                        </li>
                        <li><a class="dropdown-item py-2" href="profile.php"><i class="bi bi-building me-2 text-muted"></i>Company Profile</a></li>
                        <li><a class="dropdown-item py-2" href="change-password.php"><i class="bi bi-shield-lock me-2 text-muted"></i>Change Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content Area -->
    <div class="content-container">
        <?php display_flash(); ?>
