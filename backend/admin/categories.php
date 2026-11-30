<?php
declare(strict_types=1);

$pageTitle = 'Manage Vocational Categories';
require_once __DIR__ . '/includes/auth.php';
require_permission('manage_master');

use App\Core\Database;
use App\Models\ActivityLog;

// 1. Handle POST Actions (Add / Edit / Delete / Toggle Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name   = trim($_POST['name'] ?? '');
        $slug   = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['slug'] ?: $name), '-'));
        $icon   = trim($_POST['icon'] ?? 'icon-briefcase');
        $status = $_POST['status'] ?? 'active';

        if (empty($name) || empty($slug)) {
            set_flash('danger', 'Category name and slug are required.');
        } else {
            $existing = Database::fetchOne("SELECT id FROM categories WHERE slug = :s LIMIT 1", [':s' => $slug]);
            if ($existing) {
                set_flash('danger', "A category with the slug '{$slug}' already exists.");
            } else {
                Database::insert('categories', [
                    'name'   => $name,
                    'slug'   => $slug,
                    'icon'   => $icon,
                    'status' => $status,
                ]);
                ActivityLog::log(current_admin()['id'], 'create_category', "Created category {$name} ({$slug})", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Category '{$name}' created successfully.");
            }
        }
    } elseif ($action === 'update') {
        $id     = (int)($_POST['category_id'] ?? 0);
        $name   = trim($_POST['name'] ?? '');
        $slug   = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['slug'] ?: $name), '-'));
        $icon   = trim($_POST['icon'] ?? 'icon-briefcase');
        $status = $_POST['status'] ?? 'active';

        if ($id > 0 && !empty($name)) {
            Database::update('categories', [
                'name'   => $name,
                'slug'   => $slug,
                'icon'   => $icon,
                'status' => $status,
            ], 'id = :id', [':id' => $id]);
            ActivityLog::log(current_admin()['id'], 'update_category', "Updated category #{$id} ({$name})", $_SERVER['REMOTE_ADDR']);
            set_flash('success', "Category #{$id} updated successfully.");
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['category_id'] ?? 0);
        if ($id > 0) {
            $jobsUsing = (int)Database::fetchColumn("SELECT COUNT(*) FROM jobs WHERE category_id = :id", [':id' => $id]);
            if ($jobsUsing > 0) {
                set_flash('danger', "Cannot delete category: {$jobsUsing} active jobs are associated with it. Please reassign or delete those jobs first.");
            } else {
                Database::run("DELETE FROM categories WHERE id = :id", [':id' => $id]);
                ActivityLog::log(current_admin()['id'], 'delete_category', "Deleted category #{$id}", $_SERVER['REMOTE_ADDR']);
                set_flash('success', "Category #{$id} deleted successfully.");
            }
        }
    }
    header('Location: categories.php');
    exit;
}

// Fetch all categories with jobs count
$sql = "SELECT c.*, 
               (SELECT COUNT(*) FROM jobs j WHERE j.category_id = c.id) as jobs_count
        FROM categories c
        ORDER BY c.name ASC";
$categories = Database::fetchAll($sql);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Vocational Skills & Categories</h3>
        <p class="text-muted mb-0">Manage the 15+ job skills powering candidate matching and voice recognition.</p>
    </div>
    <div class="mt-2 mt-md-0">
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="bi bi-plus-circle me-1"></i>Add New Skill Category
        </button>
    </div>
</div>

<div class="card table-card">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0">Active Vocational Categories (<?= count($categories) ?>)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-hover align-middle datatable mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Category Name</th>
                        <th>Slug</th>
                        <th>Icon Identifier</th>
                        <th>Active Jobs</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td class="fw-bold">
                                <i class="bi bi-tag-fill text-primary me-2"></i><?= e($cat['name']) ?>
                            </td>
                            <td><code><?= e($cat['slug']) ?></code></td>
                            <td><span class="badge bg-light text-muted border"><?= e($cat['icon'] ?: 'N/A') ?></span></td>
                            <td>
                                <a href="jobs.php?category_id=<?= $cat['id'] ?>" class="badge bg-primary-subtle text-primary border text-decoration-none">
                                    <?= $cat['jobs_count'] ?> Jobs
                                </a>
                            </td>
                            <td><?= status_badge($cat['status']) ?></td>
                            <td class="small text-muted"><?= format_date($cat['created_at']) ?></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $cat['id'] ?>" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="categories.php" class="d-inline" onsubmit="return confirm('Delete category \'<?= e($cat['name']) ?>\'?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                <!-- Edit Modal -->
                                <div class="modal fade text-start" id="editModal<?= $cat['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="categories.php">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">Edit Skill Category #<?= $cat['id'] ?></h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Category Name</label>
                                                        <input type="text" name="name" class="form-control" value="<?= e($cat['name']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Slug</label>
                                                        <input type="text" name="slug" class="form-control" value="<?= e($cat['slug']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Icon Identifier</label>
                                                        <input type="text" name="icon" class="form-control" value="<?= e($cat['icon']) ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Status</label>
                                                        <select name="status" class="form-select">
                                                            <option value="active" <?= $cat['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                            <option value="inactive" <?= $cat['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Update Category</button>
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
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="categories.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Add New Vocational Category</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category / Skill Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Solar Panel Installer" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Slug (auto-generated if empty)</label>
                        <input type="text" name="slug" class="form-control" placeholder="e.g. solar-installer">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Icon Identifier</label>
                        <input type="text" name="icon" class="form-control" placeholder="e.g. icon-sun" value="icon-briefcase">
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
                    <button type="submit" class="btn btn-primary btn-sm">Create Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
