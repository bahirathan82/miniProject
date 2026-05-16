<?php
$pageTitle = 'Assistant Dashboard';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['assistant', 'admin']);

$db = getDB();
$stats = getDashboardStats();
$todayReservations = getAllReservations(['date' => date('Y-m-d')]);
$maintenanceLogs = $db->query("SELECT ml.*, e.name as equipment_name FROM maintenance_logs ml JOIN equipment e ON ml.equipment_id = e.id WHERE ml.status != 'resolved' ORDER BY ml.created_at DESC LIMIT 5")->fetchAll();
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>Lab Assistant Dashboard</h2>
        <p>Monitor equipment and manage lab operations.</p>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-info"><i class="bi bi-calendar-day"></i></div>
                <div class="stat-details">
                    <h3><?= count($todayReservations) ?></h3>
                    <p>Today's Reservations</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-success"><i class="bi bi-tools"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['available_equipment'] ?></h3>
                    <p>Available Equipment</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-warning"><i class="bi bi-wrench"></i></div>
                <div class="stat-details">
                    <h3><?= count($maintenanceLogs) ?></h3>
                    <p>Open Maintenance</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-primary"><i class="bi bi-building"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['total_labs'] ?></h3>
                    <p>Active Labs</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-calendar-day me-2 text-info"></i>Today's Reservations</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Equipment</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>QR Verify</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($todayReservations)): ?>
                                <tr><td colspan="5">
                                    <div class="empty-state py-3">
                                        <i class="bi bi-calendar-x"></i>
                                        <p>No reservations today</p>
                                    </div>
                                </td></tr>
                            <?php else: foreach ($todayReservations as $res): ?>
                                <tr>
                                    <td><?= htmlspecialchars($res['user_name']) ?></td>
                                    <td><?= htmlspecialchars($res['equipment_name']) ?></td>
                                    <td><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></td>
                                    <td><?= getStatusBadge($res['status']) ?></td>
                                    <td>
                                        <?php if ($res['status'] === 'approved'): ?>
                                            <button class="btn btn-sm btn-outline-info" onclick="verifyQR('<?= htmlspecialchars($res['receipt_number']) ?>')">
                                                <i class="bi bi-qr-code-scan"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="glass-card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-wrench me-2 text-warning"></i>Open Maintenance</h5>
                    <a href="maintenance.php" class="btn btn-sm btn-gradient">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($maintenanceLogs)): ?>
                        <div class="empty-state py-2">
                            <i class="bi bi-check-circle text-success"></i>
                            <p>All equipment operational</p>
                        </div>
                    <?php else: foreach ($maintenanceLogs as $log): ?>
                        <div class="d-flex gap-3 mb-3 p-2" style="background:rgba(245,158,11,0.05);border:1px solid rgba(245,158,11,0.2);border-radius:8px;">
                            <i class="bi bi-exclamation-triangle text-warning mt-1"></i>
                            <div>
                                <strong style="font-size:0.9rem;"><?= htmlspecialchars($log['equipment_name']) ?></strong>
                                <p class="text-secondary small mb-0"><?= htmlspecialchars(substr($log['issue_description'], 0, 60)) ?>...</p>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-lightning me-2 text-warning"></i>Quick Actions</h5>
                </div>
                <div class="quick-actions">
                    <a href="equipment.php" class="action-btn">
                        <i class="bi bi-tools"></i>
                        <span>Manage Equipment</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                    <a href="maintenance.php" class="action-btn">
                        <i class="bi bi-wrench"></i>
                        <span>Maintenance Logs</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                    <a href="reservations.php" class="action-btn">
                        <i class="bi bi-calendar-check"></i>
                        <span>All Reservations</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function verifyQR(receipt) {
    window.open('../verify.php?receipt=' + receipt, '_blank', 'width=400,height=300');
}
</script>

<?php require_once '../includes/footer.php'; ?>
