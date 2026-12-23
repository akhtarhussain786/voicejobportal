<?php
declare(strict_types=1);

$pageTitle = 'Broadcast Announcements';
require_once __DIR__ . '/includes/auth.php';
require_permission('send_announcements');

use App\Core\Database;
use App\Core\PushService;
use App\Models\ActivityLog;

// 1. Handle Broadcast POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $title    = trim($_POST['title'] ?? '');
    $message  = trim($_POST['message'] ?? '');
    $target   = $_POST['target'] ?? 'all'; // all, seekers, recruiters
    $type     = $_POST['type'] ?? 'broadcast';
    $sendPush = isset($_POST['send_push']) ? 1 : 0;

    if (empty($title) || empty($message)) {
        set_flash('danger', 'Please provide both an announcement title and message content.');
    } else {
        // Find recipient user IDs based on target audience
        $sqlUsers = match ($target) {
            'seekers'    => "SELECT id FROM users WHERE role = 'seeker' AND status = 'active'",
            'recruiters' => "SELECT id FROM users WHERE role = 'recruiter' AND status = 'active'",
            default      => "SELECT id FROM users WHERE role IN ('seeker', 'recruiter') AND status = 'active'",
        };
        $users = Database::fetchAll($sqlUsers);
        $userIds = array_column($users, 'id');

        $insertedCount = 0;
        if (!empty($userIds)) {
            // Batch insert notifications
            foreach ($userIds as $uid) {
                Database::insert('notifications', [
                    'user_id' => $uid,
                    'title'   => $title,
                    'message' => $message,
                    'type'    => $type,
                    'is_read' => 0,
                ]);
                $insertedCount++;
            }
        }

        // FCM Push Notification dispatch (HTTP v1). No-op unless configured.
        $pushCount = 0;
        $pushResult = ['enabled' => false, 'sent' => 0, 'failed' => 0];
        if ($sendPush) {
            // Query registered FCM tokens for the targeted users
            if ($target === 'all') {
                $tokenSql = "SELECT fcm_token FROM device_tokens";
                $rows = Database::fetchAll($tokenSql);
            } else {
                $roleFilter = ($target === 'seekers') ? 'seeker' : 'recruiter';
                $tokenSql = "SELECT dt.fcm_token
                             FROM device_tokens dt
                             INNER JOIN users u ON u.id = dt.user_id
                             WHERE u.role = :role";
                $rows = Database::fetchAll($tokenSql, [':role' => $roleFilter]);
            }
            $fcmTokens = array_column($rows, 'fcm_token');
            $pushCount = count($fcmTokens);

            // Actually dispatch via FCM when credentials are configured.
            $pushResult = PushService::send(
                $fcmTokens,
                $title,
                $message,
                ['type' => $type, 'target' => $target]
            );

            ActivityLog::log(
                current_admin()['id'],
                'fcm_push_dispatched',
                json_encode([
                    'target'      => $target,
                    'token_count' => $pushCount,
                    'enabled'     => $pushResult['enabled'],
                    'sent'        => $pushResult['sent'],
                    'failed'      => $pushResult['failed'],
                    'timestamp'   => time(),
                ]),
                $_SERVER['REMOTE_ADDR']
            );
        }

        // Log general announcement activity
        ActivityLog::log(
            current_admin()['id'],
            'send_announcement',
            "Broadcast '{$title}' sent to {$insertedCount} users (Target: {$target}, FCM Push: " . ($sendPush ? "{$pushCount} devices" : "Disabled") . ")",
            $_SERVER['REMOTE_ADDR']
        );

        $pushNote = '';
        if ($sendPush) {
            if (!$pushResult['enabled']) {
                $pushNote = " Push is not configured, so {$pushCount} device(s) were not notified (in-app only).";
            } elseif ($pushCount === 0) {
                $pushNote = ' No registered devices for push.';
            } else {
                $pushNote = " Push: {$pushResult['sent']} delivered, {$pushResult['failed']} failed of {$pushCount} device(s).";
            }
        }
        set_flash('success', "Announcement sent to {$insertedCount} users successfully." . $pushNote);
        header('Location: announcements.php');
        exit;
    }
}

// 2. Fetch Notification History (Distinct Announcements grouped)
$historySql = "SELECT title, message, type, COUNT(id) as recipient_count, MIN(created_at) as sent_at
               FROM notifications
               GROUP BY title, message, type
               ORDER BY sent_at DESC
               LIMIT 25";
$announcements = Database::fetchAll($historySql);

// Fetch total registered FCM devices count
$totalFcmTokens = (int)Database::fetchColumn("SELECT COUNT(*) FROM device_tokens");

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1">Push Broadcasts & Announcements</h3>
        <p class="text-muted mb-0">Send in-app alerts and broadcast notifications to candidates and hiring partners.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <span class="badge bg-light text-dark border p-2">
            <i class="bi bi-phone text-primary me-1"></i><strong><?= $totalFcmTokens ?></strong> Registered Devices
        </span>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Broadcast Form Card -->
    <div class="col-lg-5">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-megaphone text-primary me-2"></i>Compose Announcement</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="announcements.php">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Audience <span class="text-danger">*</span></label>
                        <select name="target" class="form-select" required>
                            <option value="all">Everyone (All Job Seekers & Recruiters)</option>
                            <option value="seekers">Job Seekers Only</option>
                            <option value="recruiters">Recruiters Only</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Announcement Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Mega Job Fair in Patna this Sunday!" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Message Body <span class="text-danger">*</span></label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Type your broadcast message here..." required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notification Type</label>
                        <select name="type" class="form-select">
                            <option value="broadcast">General Broadcast</option>
                            <option value="job_alert">New Job Alert</option>
                            <option value="urgent_update">Urgent Platform Update</option>
                        </select>
                    </div>

                    <div class="form-check form-switch mb-4 p-2 bg-light rounded border">
                        <input class="form-check-input ms-0 me-2" type="checkbox" id="sendPushCheck" name="send_push" value="1" checked>
                        <label class="form-check-label fw-semibold small" for="sendPushCheck">
                            <i class="bi bi-bell-fill text-warning me-1"></i>Dispatch FCM Mobile Push Notification
                        </label>
                        <div class="text-muted small ps-4">Delivers push notifications to Android smartphones with registered FCM tokens.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 shadow-sm" onclick="return confirm('Send this announcement to the selected audience?');">
                        <i class="bi bi-send-fill me-2"></i>Send Announcement Now
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Past Broadcasts History -->
    <div class="col-lg-7">
        <div class="card table-card h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-secondary me-2"></i>Recent Broadcast History (<?= count($announcements) ?>)</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th>Announcement</th>
                                <th>Type</th>
                                <th>Recipients</th>
                                <th>Sent Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($announcements)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No announcements broadcast yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($announcements as $a): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($a['title']) ?></div>
                                            <small class="text-muted d-inline-block text-truncate" style="max-width: 250px;">
                                                <?= e($a['message']) ?>
                                            </small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= e(ucfirst(str_replace('_', ' ', $a['type']))) ?></span></td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <i class="bi bi-people me-1"></i><?= $a['recipient_count'] ?> users
                                            </span>
                                        </td>
                                        <td class="small text-muted"><?= format_date($a['sent_at']) ?></td>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
