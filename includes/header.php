<?php
// This file is included at the top of every dashboard page
// $pageTitle should be set before including this file
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();

$currentUser = getCurrentUser();
$unreadCount = getUnreadNotificationCount($_SESSION['user_id']);
$role = $_SESSION['user_role'];

// Determine base path for assets
$basePath = '../';
if (basename(dirname($_SERVER['PHP_SELF'])) === 'labsync') {
    $basePath = '';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> – LabSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/dashboard.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <a href="<?= $basePath ?>index.php">
                <i class="bi bi-lightning-charge-fill"></i>
                <span>LabSync</span>
            </a>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar">
                <?php if ($currentUser['avatar']): ?>
                    <img src="<?= $basePath ?>uploads/<?= htmlspecialchars($currentUser['avatar']) ?>" alt="Avatar">
                <?php else: ?>
                    <div class="avatar-placeholder"><?= strtoupper(substr($currentUser['name'], 0, 1)) ?></div>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <h6><?= htmlspecialchars($currentUser['name']) ?></h6>
                <span class="role-badge role-<?= $role ?>"><?= ucfirst($role) ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <?php if ($role === 'admin'): ?>
                <a href="<?= $basePath ?>admin/dashboard.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'admin/dashboard') !== false ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
                <a href="<?= $basePath ?>admin/users.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'admin/users') !== false ? 'active' : '' ?>">
                    <i class="bi bi-people"></i><span>Users</span>
                </a>
                <a href="<?= $basePath ?>admin/labs.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'admin/labs') !== false ? 'active' : '' ?>">
                    <i class="bi bi-building"></i><span>Labs</span>
                </a>
                <a href="<?= $basePath ?>admin/equipment.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'admin/equipment') !== false ? 'active' : '' ?>">
                    <i class="bi bi-tools"></i><span>Equipment</span>
                </a>
                <a href="<?= $basePath ?>admin/reservations.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'admin/reservations') !== false ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i><span>Reservations</span>
                </a>
                <a href="<?= $basePath ?>admin/analytics.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'admin/analytics') !== false ? 'active' : '' ?>">
                    <i class="bi bi-graph-up"></i><span>Analytics</span>
                </a>
                <a href="<?= $basePath ?>admin/maintenance.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'admin/maintenance') !== false ? 'active' : '' ?>">
                    <i class="bi bi-wrench"></i><span>Maintenance</span>
                </a>
                <a href="<?= $basePath ?>admin/activity.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'admin/activity') !== false ? 'active' : '' ?>">
                    <i class="bi bi-clock-history"></i><span>Activity Logs</span>
                </a>
            <?php elseif ($role === 'faculty'): ?>
                <a href="<?= $basePath ?>faculty/dashboard.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'faculty/dashboard') !== false ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
                <a href="<?= $basePath ?>faculty/reservations.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'faculty/reservations') !== false ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i><span>Reservations</span>
                </a>
                <a href="<?= $basePath ?>faculty/approve.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'faculty/approve') !== false ? 'active' : '' ?>">
                    <i class="bi bi-check-circle"></i><span>Approvals</span>
                    <?php $pending = getDB()->query("SELECT COUNT(*) FROM reservations WHERE status='pending'")->fetchColumn(); ?>
                    <?php if ($pending > 0): ?><span class="badge-count"><?= $pending ?></span><?php endif; ?>
                </a>
                <a href="<?= $basePath ?>student/book.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'book') !== false ? 'active' : '' ?>">
                    <i class="bi bi-plus-circle"></i><span>Book Equipment</span>
                </a>
                <a href="<?= $basePath ?>faculty/analytics.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'faculty/analytics') !== false ? 'active' : '' ?>">
                    <i class="bi bi-graph-up"></i><span>Analytics</span>
                </a>
            <?php elseif ($role === 'student'): ?>
                <a href="<?= $basePath ?>student/dashboard.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'student/dashboard') !== false ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
                <a href="<?= $basePath ?>student/equipment.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'student/equipment') !== false ? 'active' : '' ?>">
                    <i class="bi bi-tools"></i><span>Browse Equipment</span>
                </a>
                <a href="<?= $basePath ?>student/book.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'student/book') !== false ? 'active' : '' ?>">
                    <i class="bi bi-plus-circle"></i><span>Book Equipment</span>
                </a>
                <a href="<?= $basePath ?>student/reservations.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'student/reservations') !== false ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i><span>My Reservations</span>
                </a>
                <a href="<?= $basePath ?>student/calendar.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'student/calendar') !== false ? 'active' : '' ?>">
                    <i class="bi bi-calendar3"></i><span>Calendar</span>
                </a>
            <?php elseif ($role === 'assistant'): ?>
                <a href="<?= $basePath ?>assistant/dashboard.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'assistant/dashboard') !== false ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
                <a href="<?= $basePath ?>assistant/equipment.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'assistant/equipment') !== false ? 'active' : '' ?>">
                    <i class="bi bi-tools"></i><span>Equipment</span>
                </a>
                <a href="<?= $basePath ?>assistant/reservations.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'assistant/reservations') !== false ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i><span>Reservations</span>
                </a>
                <a href="<?= $basePath ?>assistant/maintenance.php" class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'assistant/maintenance') !== false ? 'active' : '' ?>">
                    <i class="bi bi-wrench"></i><span>Maintenance</span>
                </a>
            <?php endif; ?>

            <div class="nav-divider"></div>
            <a href="<?= $basePath ?>notifications.php" class="nav-item">
                <i class="bi bi-bell"></i><span>Notifications</span>
                <?php if ($unreadCount > 0): ?><span class="badge-count"><?= $unreadCount ?></span><?php endif; ?>
            </a>
            <a href="<?= $basePath ?>profile.php" class="nav-item">
                <i class="bi bi-person-circle"></i><span>Profile</span>
            </a>
            <a href="<?= $basePath ?>logout.php" class="nav-item nav-logout">
                <i class="bi bi-box-arrow-right"></i><span>Logout</span>
            </a>
        </nav>
    </div>

    <!-- Main Content Wrapper -->
    <div class="main-wrapper" id="mainWrapper">
        <!-- Top Navbar -->
        <nav class="top-navbar">
            <button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></div>
            <div class="navbar-actions">
                <!-- Theme Toggle -->
                <button class="theme-toggle" onclick="toggleTheme()" title="Toggle Theme">
                    <i class="bi bi-moon-stars" id="themeIcon"></i>
                </button>
                <!-- Notifications -->
                <div class="dropdown">
                    <button class="notif-btn" data-bs-toggle="dropdown">
                        <i class="bi bi-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="notif-badge"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notif-dropdown">
                        <div class="notif-header">
                            <h6>Notifications</h6>
                            <a href="<?= $basePath ?>ajax/mark_read.php" class="mark-all-read">Mark all read</a>
                        </div>
                        <div id="notifList">
                            <?php
                            $db = getDB();
                            $notifs = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
                            $notifs->execute([$_SESSION['user_id']]);
                            $notifications = $notifs->fetchAll();
                            if (empty($notifications)):
                            ?>
                                <div class="notif-empty">No notifications</div>
                            <?php else: foreach ($notifications as $n): ?>
                                <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
                                    <div class="notif-icon notif-<?= $n['type'] ?>">
                                        <i class="bi bi-<?= $n['type'] === 'success' ? 'check-circle' : ($n['type'] === 'danger' ? 'x-circle' : ($n['type'] === 'warning' ? 'exclamation-triangle' : 'info-circle')) ?>"></i>
                                    </div>
                                    <div class="notif-content">
                                        <strong><?= htmlspecialchars($n['title']) ?></strong>
                                        <p><?= htmlspecialchars($n['message']) ?></p>
                                        <small><?= date('M d, h:i A', strtotime($n['created_at'])) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>
                        <div class="notif-footer">
                            <a href="<?= $basePath ?>notifications.php">View all notifications</a>
                        </div>
                    </div>
                </div>
                <!-- User Menu -->
                <div class="dropdown">
                    <button class="user-menu-btn" data-bs-toggle="dropdown">
                        <div class="user-avatar-sm">
                            <?= strtoupper(substr($currentUser['name'], 0, 1)) ?>
                        </div>
                        <span><?= htmlspecialchars(explode(' ', $currentUser['name'])[0]) ?></span>
                        <i class="bi bi-chevron-down"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end user-dropdown">
                        <li><a class="dropdown-item" href="<?= $basePath ?>profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= $basePath ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="page-content">
