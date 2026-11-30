<?php
declare(strict_types=1);

$pageTitle = 'Company Profile';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

use App\Core\Database;
use App\Models\RecruiterProfile;
use App\Models\ActivityLog;

$recruiterId = (int)$recruiter['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $company       = trim((string)($_POST['company'] ?? ''));
    $contactPerson = trim((string)($_POST['contact_person'] ?? ''));
    $email         = trim((string)($_POST['email'] ?? ''));

    if (empty($company)) {
        $errors[] = 'Company name is required.';
    }
    if (empty($contactPerson)) {
        $errors[] = 'Contact person name is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    // Check email uniqueness if changed
    if (empty($errors)) {
        $existing = Database::fetchOne("SELECT id FROM users WHERE email = :e AND id != :id LIMIT 1", [
            ':e'  => $email,
            ':id' => $recruiterId,
        ]);
        if ($existing) {
            $errors[] = 'This email address is already in use by another account.';
        }
    }

    // Optional ID Document update
    $idProofFilename = $recruiter['id_proof'];
    if (empty($errors) && !empty($_FILES['id_proof']['name'])) {
        $file = $_FILES['id_proof'];
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExtensions, true)) {
            $errors[] = 'ID Proof must be a PDF, JPG, or PNG document.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'ID Proof file size cannot exceed 5MB.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload failed with error: ' . $file['error'];
        } else {
            $uploadDir = dirname(__DIR__) . '/uploads/recruiters';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $idProofFilename = 'id_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $destination = $uploadDir . '/' . $idProofFilename;
            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                $errors[] = 'Failed to save updated ID document.';
            }
        }
    }

    if (empty($errors)) {
        // Update users table
        Database::update('users', [
            'name'  => $contactPerson,
            'email' => $email,
        ], 'id = :id', [':id' => $recruiterId]);

        // Update recruiter_profiles table
        RecruiterProfile::saveProfile($recruiterId, [
            'company'        => $company,
            'contact_person' => $contactPerson,
            'email'          => $email,
            'id_proof'       => $idProofFilename,
        ]);

        $_SESSION['recruiter_company'] = $company;
        $_SESSION['recruiter_name'] = $contactPerson;
        $_SESSION['recruiter_email'] = $email;

        ActivityLog::log($recruiterId, 'recruiter_update_profile', "Updated company profile", $_SERVER['REMOTE_ADDR'] ?? null);

        set_flash('success', 'Company profile details updated successfully.');
        header('Location: profile.php');
        exit;
    }
}

// Refresh profile
$profile = RecruiterProfile::findByUserId($recruiterId);
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1 text-dark">Company Profile</h3>
                <p class="text-muted mb-0">Update establishment information and verified business contact credentials.</p>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 py-2 px-3">
                <i class="bi bi-shield-check me-1"></i> Verified Employer
            </span>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm mb-4">
                <ul class="mb-0 small ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card table-card mb-4">
            <div class="card-header">
                <span class="fw-bold text-dark">Employer Information</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="profile.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Company / Establishment Name <span class="text-danger">*</span></label>
                            <input type="text" name="company" class="form-control" value="<?= e($profile['company'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Primary Contact Person <span class="text-danger">*</span></label>
                            <input type="text" name="contact_person" class="form-control" value="<?= e($profile['contact_person'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Official Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="<?= e($profile['email'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Registered Mobile Number</label>
                            <input type="text" class="form-control bg-light" value="<?= e($profile['mobile'] ?? '') ?>" disabled readonly>
                            <div class="form-text small">Mobile number is linked to primary authentication and cannot be changed here.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Business Registration Document / ID Proof</label>
                            <?php if (!empty($profile['id_proof'])): ?>
                                <div class="mb-2 p-2 bg-light rounded border d-flex align-items-center justify-content-between small">
                                    <span><i class="bi bi-file-earmark-check text-success me-2"></i><?= e($profile['id_proof']) ?></span>
                                    <span class="badge bg-secondary">Current File</span>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="id_proof" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <div class="form-text small">Upload only if you wish to replace the current registration document (PDF, JPG, PNG).</div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                        <button type="submit" class="btn btn-brand px-4 shadow-sm">
                            <i class="bi bi-check-lg me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
