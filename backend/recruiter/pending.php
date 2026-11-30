<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_recruiter();

$recruiter = current_recruiter();

// If already approved and active, go straight to dashboard
if ($recruiter && $recruiter['approval_status'] === 'approved' && $recruiter['user_status'] === 'active') {
    header('Location: index.php');
    exit;
}

$status = $recruiter['approval_status'] ?? 'pending';
$userStatus = $recruiter['user_status'] ?? 'pending';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Status - Recruiter Portal</title>
    <!-- Bootstrap 5.3.2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #064e3b 0%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .status-card {
            background: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 580px;
            overflow: hidden;
        }
        .status-header {
            padding: 2.5rem 2rem 1.5rem;
            text-align: center;
        }
        .status-icon-box {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            margin-bottom: 1.25rem;
        }
        .icon-pending {
            background-color: #fef3c7;
            color: #d97706;
        }
        .icon-rejected {
            background-color: #fee2e2;
            color: #dc2626;
        }
        .icon-suspended {
            background-color: #f3f4f6;
            color: #4b5563;
        }
        .status-body {
            padding: 0 2.5rem 2.5rem;
        }
        .details-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 1.25rem;
        }
    </style>
</head>
<body>

<div class="status-card">
    <div class="status-header">
        <?php if ($userStatus === 'suspended' || $userStatus === 'blocked'): ?>
            <div class="status-icon-box icon-suspended">
                <i class="bi bi-slash-circle"></i>
            </div>
            <h4 class="fw-bold text-dark mb-2">Account Suspended</h4>
            <p class="text-muted small mb-0">Your recruiter account has been suspended by the platform administrator.</p>
        <?php elseif ($status === 'rejected'): ?>
            <div class="status-icon-box icon-rejected">
                <i class="bi bi-x-circle-fill"></i>
            </div>
            <h4 class="fw-bold text-danger mb-2">Registration Not Approved</h4>
            <p class="text-muted small mb-0">Unfortunately, your recruiter profile could not be approved based on the submitted credentials.</p>
        <?php else: ?>
            <div class="status-icon-box icon-pending">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <h4 class="fw-bold text-dark mb-2">Approval Pending Review</h4>
            <p class="text-muted small mb-0">Your employer profile has been registered and is currently under administrative verification.</p>
        <?php endif; ?>
    </div>

    <div class="status-body">
        <?php display_flash(); ?>

        <div class="details-box mb-4">
            <h6 class="fw-semibold text-dark mb-3 border-bottom pb-2">Registered Company Information</h6>
            <div class="row g-2 small">
                <div class="col-4 text-muted">Company:</div>
                <div class="col-8 fw-semibold text-dark"><?= e($recruiter['company']) ?></div>

                <div class="col-4 text-muted">Contact Person:</div>
                <div class="col-8 text-dark"><?= e($recruiter['contact_person']) ?></div>

                <div class="col-4 text-muted">Mobile:</div>
                <div class="col-8 text-dark"><?= e($recruiter['mobile']) ?></div>

                <div class="col-4 text-muted">Email:</div>
                <div class="col-8 text-dark"><?= e($recruiter['email']) ?></div>

                <div class="col-4 text-muted">Review Status:</div>
                <div class="col-8">
                    <?php if ($status === 'approved'): ?>
                        <span class="badge bg-success">Approved</span>
                    <?php elseif ($status === 'rejected'): ?>
                        <span class="badge bg-danger">Rejected</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Pending Admin Approval</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($recruiter['id_proof'])): ?>
                    <div class="col-4 text-muted">ID Document:</div>
                    <div class="col-8">
                        <span class="badge bg-light text-secondary border"><i class="bi bi-file-earmark-pdf me-1"></i><?= e($recruiter['id_proof']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($status === 'pending'): ?>
            <div class="alert alert-info py-2 small mb-4">
                <i class="bi bi-info-circle-fill me-1"></i> <strong>What happens next?</strong> Our admin staff verifies company identity within 24 to 48 hours. Once approved, you will have immediate access to publish job openings and receive direct applications.
            </div>
        <?php endif; ?>

        <div class="d-flex flex-column flex-sm-row gap-2">
            <a href="pending.php" class="btn btn-primary flex-grow-1"><i class="bi bi-arrow-clockwise me-1"></i>Check Status</a>
            <a href="logout.php" class="btn btn-outline-danger flex-grow-1"><i class="bi bi-box-arrow-right me-1"></i>Sign Out</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
