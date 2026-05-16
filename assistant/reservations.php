<?php
$pageTitle = 'Reservations';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['assistant', 'admin']);

$reservations = getAllReservations(['date' => date('Y-m-d')]);
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>Today's Reservations</h2>
        <p>Monitor all reservations for today.</p>
    </div>

    <div class="glass-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>User</th>
                        <th>Equipment</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Verify</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr><td colspan="6">
                            <div class="empty-state">
                                <i class="bi bi-calendar-x"></i>
                                <h5>No reservations today</h5>
                            </div>
                        </td></tr>
                    <?php else: foreach ($reservations as $res): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($res['receipt_number']) ?></code></td>
                            <td><?= htmlspecialchars($res['user_name']) ?></td>
                            <td><?= htmlspecialchars($res['equipment_name']) ?></td>
                            <td><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></td>
                            <td><?= getStatusBadge($res['status']) ?></td>
                            <td>
                                <a href="../verify.php?receipt=<?= urlencode($res['receipt_number']) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-qr-code-scan me-1"></i>Verify
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
