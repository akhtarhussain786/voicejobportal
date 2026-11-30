<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in and approved
if (is_recruiter_logged_in()) {
    $recruiter = current_recruiter();
    if ($recruiter && $recruiter['approval_status'] === 'approved') {
        header('Location: index.php');
        exit;
    } else {
        header('Location: pending.php');
        exit;
    }
}

use App\Core\Database;
use App\Models\User;
use App\Models\RecruiterProfile;
use App\Models\ActivityLog;

$errors = [];
$formData = [
    'company'        => '',
    'contact_person' => '',
    'mobile'         => '',
    'email'          => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $company        = trim((string)($_POST['company'] ?? ''));
    $contactPerson  = trim((string)($_POST['contact_person'] ?? ''));
    $mobile         = preg_replace('/[^0-9]/', '', (string)($_POST['mobile'] ?? ''));
    $email          = trim((string)($_POST['email'] ?? ''));
    $password       = (string)($_POST['password'] ?? '');
    $passwordConfirm= (string)($_POST['password_confirm'] ?? '');

    $formData = [
        'company'        => $company,
        'contact_person' => $contactPerson,
        'mobile'         => $mobile,
        'email'          => $email,
    ];

    // Validation
    if (empty($company)) {
        $errors[] = 'Company / Organization name is required.';
    }
    if (empty($contactPerson)) {
        $errors[] = 'Contact person name is required.';
    }
    if (strlen($mobile) !== 10) {
        $errors[] = 'A valid 10-digit mobile number is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Passwords do not match.';
    }

    // Check existing mobile or email
    if (empty($errors)) {
        $existing = Database::fetchOne("SELECT id, mobile, email FROM users WHERE mobile = :m OR email = :e LIMIT 1", [
            ':m' => $mobile,
            ':e' => $email,
        ]);
        if ($existing) {
            if ($existing['mobile'] === $mobile) {
                $errors[] = 'This mobile number is already registered. Please sign in or use another number.';
            } else {
                $errors[] = 'This email address is already registered. Please sign in or use another email.';
            }
        }
    }

    // Handle ID Proof Upload
    $idProofFilename = null;
    if (empty($errors)) {
        if (!empty($_FILES['id_proof']['name'])) {
            $file = $_FILES['id_proof'];
            $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExtensions, true)) {
                $errors[] = 'ID Proof must be a PDF, JPG, or PNG document.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = 'ID Proof file size cannot exceed 5MB.';
            } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'File upload failed with error code: ' . $file['error'];
            } else {
                $uploadDir = dirname(__DIR__) . '/uploads/recruiters';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $idProofFilename = 'id_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $destination = $uploadDir . '/' . $idProofFilename;
                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    $errors[] = 'Failed to save the uploaded ID document. Please try again.';
                }
            }
        } else {
            $errors[] = 'Please upload a valid business ID proof or registration certificate.';
        }
    }

    // If no errors, create account in database
    if (empty($errors)) {
        try {
            $userId = User::createRecruiter([
                'name'     => $contactPerson,
                'email'    => $email,
                'mobile'   => $mobile,
                'password' => $password,
                'status'   => 'pending',
            ]);

            RecruiterProfile::saveProfile($userId, [
                'company'         => $company,
                'contact_person'  => $contactPerson,
                'mobile'          => $mobile,
                'email'           => $email,
                'id_proof'        => $idProofFilename,
                'approval_status' => 'pending',
            ]);

            ActivityLog::log($userId, 'recruiter_registered', "Recruiter '{$company}' registered and is pending approval", $_SERVER['REMOTE_ADDR'] ?? null);

            // Set session for pending view
            $_SESSION['recruiter_id'] = $userId;
            $_SESSION['recruiter_name'] = $contactPerson;
            $_SESSION['recruiter_company'] = $company;
            $_SESSION['recruiter_email'] = $email;
            $_SESSION['recruiter_mobile'] = $mobile;
            $_SESSION['recruiter_role'] = 'recruiter';
            $_SESSION['recruiter_approval_status'] = 'pending';
            $_SESSION['recruiter_last_activity'] = time();

            set_flash('success', 'Registration submitted successfully! Your account is currently pending administrator verification.');
            header('Location: pending.php');
            exit;
        } catch (\Throwable $e) {
            $errors[] = 'Database error during registration: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recruiter Registration - Voice Job Portal</title>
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
            padding: 2.5rem 1rem;
        }
        .reg-card {
            background: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 650px;
            overflow: hidden;
        }
        .reg-header {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 2rem 2.5rem 1.5rem;
            text-align: center;
        }
        .reg-body {
            padding: 2rem 2.5rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #059669;
            box-shadow: 0 0 0 0.25rem rgba(5, 150, 105, 0.15);
        }
        .btn-brand {
            background-color: #059669;
            border-color: #059669;
            color: #ffffff;
            padding: 0.75rem;
            font-weight: 600;
        }
        .btn-brand:hover {
            background-color: #047857;
            border-color: #047857;
            color: #ffffff;
        }
        .brand-icon-box {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.6rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.3);
        }
    </style>
</head>
<body>

<div class="reg-card">
    <div class="reg-header">
        <div class="brand-icon-box">
            <i class="bi bi-briefcase-fill"></i>
        </div>
        <h4 class="fw-bold mb-1 text-dark">Employer & Recruiter Sign Up</h4>
        <p class="text-muted small mb-0">Hire verified blue-collar and skilled workers across Bihar with voice-first ease.</p>
    </div>

    <div class="reg-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm py-2">
                <div class="fw-semibold small mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please correct the following:</div>
                <ul class="mb-0 small ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Company / Establishment Name <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-building"></i></span>
                        <input type="text" name="company" class="form-control" placeholder="e.g. Bihar Logistics Ltd" value="<?= e($formData['company']) ?>" required>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Contact Person Name <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="contact_person" class="form-control" placeholder="e.g. Ramesh Sharma" value="<?= e($formData['contact_person']) ?>" required>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-phone"></i></span>
                        <input type="tel" name="mobile" class="form-control" placeholder="10-digit mobile" maxlength="10" value="<?= e($formData['mobile']) ?>" required>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Official Email <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="name@company.com" value="<?= e($formData['email']) ?>" required>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold">ID Proof / Company Registration Certificate <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="file" name="id_proof" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    <div class="form-text small">Accepted: PDF, JPG, PNG (Max 5MB). GSTIN certificate, Trade License, or Director ID.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-check2-circle"></i></span>
                        <input type="password" name="password_confirm" class="form-control" placeholder="Repeat password" required>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-brand w-100 shadow-sm">
                    <i class="bi bi-check-lg me-1"></i> Submit Registration
                </button>
            </div>
        </form>

        <div class="text-center mt-4 pt-3 border-top">
            <span class="text-muted small">Already registered as an employer? </span>
            <a href="login.php" class="small fw-semibold text-decoration-none" style="color: #059669;">Sign In to Recruiter Panel</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
