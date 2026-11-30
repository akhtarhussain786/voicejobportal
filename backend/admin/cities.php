<?php
declare(strict_types=1);

$pageTitle = 'Manage Cities & Districts';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_master');

use App\Core\Database;
use App\Models\ActivityLog;

// 1. Handle POST Actions (Create / Update / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name     = trim($_POST['name'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $state    = trim($_POST['state'] ?? 'Bihar');
        $status   = $_POST['status'] ?? 'active';

        if (empty($name) || empty($district)) {
            set_flash('danger', 'City name and District are required.');
        } else {
            $existing = Database::fetchOne("SELECT id FROM cities WHERE name = :n AND district = :d LIMIT 1", [':n' => $name, ':d' => $district]);
            if ($existing) {
                set_flash('danger', "City '{$name}' in district '{$district}' already exists.");
            } else {
                Database::insert('cities', [
                    'name'     => $name,
                    'district' => $district,
                    'state'    => $state,
                    'status'   => $status,
                ]);
                ActivityLog::log(current_admin()['id'], 'create_city', "Added city {$name}, {$district}", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "City '{$name}' added successfully.");
            }
        }
    } elseif ($action === 'update') {
        $id       = (int)($_POST['city_id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $state    = trim($_POST['state'] ?? 'Bihar');
        $status   = $_POST['status'] ?? 'active';

        if ($id > 0 && !empty($name) && !empty($district)) {
            Database::update('cities', [
                'name'     => $name,
                'district' => $district,
                'state'    => $state,
                'status'   => $status,
            ], 'id = :id', [':id' => $id]);
            ActivityLog::log(current_admin()['id'], 'update_city', "Updated city #{$id} ({$name})", $_SERVER['REMOTE_ADDR']);
            set_flash('success', "City '{$name}' updated successfully.");
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['city_id'] ?? 0);
        if ($id > 0) {
            Database::run("DELETE FROM cities WHERE id = :id", [':id' => $id]);
            ActivityLog::log(current_admin()['id'], 'delete_city', "Deleted city #{$id}", $_SERVER['REMOTE_ADDR']);
            set_flash('success', "City deleted successfully.");
        }
    }
    header('Location: cities.php');
    exit;
}

// Fetch all cities with job and candidate counts
$sql = "SELECT c.*,
               (SELECT COUNT(*) FROM jobs j WHERE j.city = c.name) as jobs_count,
               (SELECT COUNT(*) FROM seeker_profiles sp WHERE sp.city = c.name) as seekers_count
        FROM cities c
        ORDER BY c.name ASC";
$cities = Database::fetchAll($sql);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Bihar Cities & Districts Directory</h3>
        <p class="text-muted mb-0">Manage regional hubs, districts, and geographic mapping across Bihar.</p>
    </div>
    <div class="mt-2 mt-md-0">
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCityModal">
            <i class="bi bi-plus-circle me-1"></i>Add New City
        </button>
    </div>
</div>

<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0">Total Cities Registered: <?= count($cities) ?></h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>City Name</th>
                        <th>District</th>
                        <th>State</th>
                        <th>Available Jobs</th>
                        <th>Registered Seekers</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cities as $ct): ?>
                        <tr>
                            <td class="fw-bold"><i class="bi bi-geo-alt-fill text-danger me-2"></i><?= e($ct['name']) ?></td>
                            <td><?= e($ct['district']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e($ct['state']) ?></span></td>
                            <td>
                                <a href="jobs.php?city=<?= urlencode($ct['name']) ?>" class="badge bg-primary-subtle text-primary border text-decoration-none">
                                    <?= $ct['jobs_count'] ?> Jobs
                                </a>
                            </td>
                            <td>
                                <a href="seekers.php?city=<?= urlencode($ct['name']) ?>" class="badge bg-secondary-subtle text-secondary text-decoration-none">
                                    <?= $ct['seekers_count'] ?> Candidates
                                </a>
                            </td>
                            <td><?= status_badge($ct['status']) ?></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $ct['id'] ?>" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="cities.php" class="d-inline" onsubmit="return confirm('Delete city \'<?= e($ct['name']) ?>\'?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="city_id" value="<?= $ct['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                <!-- Edit Modal -->
                                <div class="modal fade text-start" id="editModal<?= $ct['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="cities.php">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="city_id" value="<?= $ct['id'] ?>">
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">Edit City #<?= $ct['id'] ?></h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">City Name</label>
                                                        <input type="text" name="name" class="form-control" value="<?= e($ct['name']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">District</label>
                                                        <input type="text" name="district" class="form-control" value="<?= e($ct['district']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">State</label>
                                                        <input type="text" name="state" class="form-control" value="<?= e($ct['state']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Status</label>
                                                        <select name="status" class="form-select">
                                                            <option value="active" <?= $ct['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                            <option value="inactive" <?= $ct['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Update City</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addCityModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="cities.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Add New City</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">City Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Madhubani" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">District <span class="text-danger">*</span></label>
                        <input type="text" name="district" class="form-control" placeholder="e.g. Madhubani" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">State</label>
                        <input type="text" name="state" class="form-control" value="Bihar" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save City</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
