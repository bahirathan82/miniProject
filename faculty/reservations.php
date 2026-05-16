<?php
$pageTitle = 'My Reservations';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['faculty', 'admin']);

$myReservations = getUserReservations($_SESSION['user_id']);
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>My Reservations</h2>
            <p>Your personal equipment reservations.</p>
        </div>
        <a href="../student/book.php" class="btn btn-gradient">
            <i class="bi bi-plus-circle me-2"></i>New Reservation
        </a>
    </div>

    <div class="glass-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Equipment</th>
                        <th>Lab</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($myReservations)): ?>
                        <tr><td colspan="7">
                            <div class="empty-state">
                                <i class="bi bi-calendar-x"></i>
                                <h5>No reservations yet</h5>
                                <a href="../student/book.php" class="btn btn-gradient btn-sm mt-2">Book Equipment</a>
                            </div>
                        </td></tr>
                    <?php else: foreach ($myReservations as $res): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($res['receipt_number']) ?></code></td>
                            <td><?= htmlspecialchars($res['equipment_name']) ?></td>
                            <td><?= htmlspecialchars($res['lab_name']) ?></td>
                            <td><?= formatDate($res['reservation_date']) ?></td>
                            <td><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></td>
                            <td><?= getStatusBadge($res['status']) ?></td>
                            <td>
                                <?php if (in_array($res['status'], ['pending', 'approved'])): ?>
                                    <button class="btn btn-sm btn-outline-danger" onclick="cancelReservation(<?= $res['id'] ?>)">
                                        <i class="bi bi-x-circle"></i>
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

<script>
function cancelReservation(id) {
    if (!confirm('Cancel this reservation?')) return;
    fetch('../ajax/cancel_reservation.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Reservation cancelled', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(data.message, 'danger');
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
