<?php
$pageTitle = 'Notifications';
require_once 'includes/header.php';
require_once 'includes/functions.php';

$db = getDB();

// Mark all as read
if (isset($_GET['mark_all'])) {
    $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$_SESSION['user_id']]);
    header('Location: notifications.php');
    exit();
}

$notifications = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$notifications->execute([$_SESSION['user_id']]);
$notifications = $notifications->fetchAll();
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>Notifications</h2>
            <p>All your system notifications.</p>
        </div>
        <a href="?mark_all=1" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-check-all me-1"></i>Mark All Read
        </a>
    </div>

    <div class="glass-card">
        <?php if (empty($notifications)): ?>
            <div class="empty-state py-5">
                <i class="bi bi-bell-slash"></i>
                <h5>No notifications</h5>
                <p>You're all caught up!</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>" style="border-bottom:1px solid rgba(0,212,255,0.08);">
                    <div class="notif-icon notif-<?= $n['type'] ?>">
                        <i class="bi bi-<?= $n['type'] === 'success' ? 'check-circle' : ($n['type'] === 'danger' ? 'x-circle' : ($n['type'] === 'warning' ? 'exclamation-triangle' : 'info-circle')) ?>"></i>
                    </div>
                    <div class="notif-content flex-grow-1">
                        <strong><?= htmlspecialchars($n['title']) ?></strong>
                        <?php if (!$n['is_read']): ?>
                            <span class="badge bg-info ms-2" style="font-size:0.65rem;">New</span>
                        <?php endif; ?>
                        <p><?= htmlspecialchars($n['message']) ?></p>
                        <small><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
