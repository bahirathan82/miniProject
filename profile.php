<?php
$pageTitle = 'My Profile';
require_once 'includes/header.php';
require_once 'includes/functions.php';

$db = getDB();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $stmt = $db->prepare("UPDATE users SET name=?, phone=?, department=? WHERE id=?");
        $stmt->execute([
            sanitize($_POST['name']),
            sanitize($_POST['phone'] ?? ''),
            sanitize($_POST['department'] ?? ''),
            $_SESSION['user_id']
        ]);
        $_SESSION['user_name'] = sanitize($_POST['name']);
        $message = 'Profile updated successfully!';
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_BCRYPT), $_SESSION['user_id']]);
            $message = 'Password changed successfully!';
        }
    }
}

$user = getCurrentUser();
$reservationCount = count(getUserReservations($_SESSION['user_id']));
$db2 = getDB();
$activityCount = $db2->prepare("SELECT COUNT(*) FROM activity_logs WHERE user_id = ?");
$activityCount->execute([$_SESSION['user_id']]);
$activityCount = $activityCount->fetchColumn();
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>My Profile</h2>
        <p>Manage your account settings.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Profile Card -->
        <div class="col-lg-4">
            <div class="glass-card">
                <div class="card-body text-center">
                    <div class="avatar-placeholder mx-auto mb-3" style="width:80px;height:80px;font-size:2rem;">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <h4><?= htmlspecialchars($user['name']) ?></h4>
                    <span class="role-badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
                    <p class="text-secondary mt-2"><?= htmlspecialchars($user['email']) ?></p>
                    <hr style="border-color:var(--border-color);">
                    <div class="row g-3">
                        <div class="col-6">
                            <h5 class="text-info mb-0"><?= $reservationCount ?></h5>
                            <small class="text-secondary">Reservations</small>
                        </div>
                        <div class="col-6">
                            <h5 class="text-success mb-0"><?= $activityCount ?></h5>
                            <small class="text-secondary">Activities</small>
                        </div>
                    </div>
                    <hr style="border-color:var(--border-color);">
                    <div class="text-start">
                        <?php if ($user['department']): ?>
                            <p class="mb-1"><i class="bi bi-building me-2 text-info"></i><?= htmlspecialchars($user['department']) ?></p>
                        <?php endif; ?>
                        <?php if ($user['student_id']): ?>
                            <p class="mb-1"><i class="bi bi-card-text me-2 text-info"></i><?= htmlspecialchars($user['student_id']) ?></p>
                        <?php endif; ?>
                        <?php if ($user['phone']): ?>
                            <p class="mb-1"><i class="bi bi-telephone me-2 text-info"></i><?= htmlspecialchars($user['phone']) ?></p>
                        <?php endif; ?>
                        <p class="mb-0"><i class="bi bi-calendar me-2 text-info"></i>Joined <?= date('M Y', strtotime($user['created_at'])) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Forms -->
        <div class="col-lg-8">
            <!-- Update Profile -->
            <div class="glass-card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-person-gear me-2"></i>Update Profile</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($user['department'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-gradient mt-3">
                            <i class="bi bi-save me-2"></i>Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-lock me-2"></i>Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-gradient mt-3">
                            <i class="bi bi-key me-2"></i>Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
