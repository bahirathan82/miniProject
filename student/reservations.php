<?php
$pageTitle = 'My Reservations';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$statusFilter = $_GET['status'] ?? '';
$myReservations = getUserReservations($_SESSION['user_id'], $statusFilter ?: null);
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>My Reservations</h2>
            <p>Track all your equipment reservations.</p>
        </div>
        <a href="book.php" class="btn btn-gradient">
            <i class="bi bi-plus-circle me-2"></i>New Reservation
        </a>
    </div>

    <!-- Status Filter Tabs -->
    <div class="filter-chips mb-4">
        <a href="?status=" class="filter-chip <?= !$statusFilter ? 'active' : '' ?>">All</a>
        <a href="?status=pending" class="filter-chip <?= $statusFilter === 'pending' ? 'active' : '' ?>">Pending</a>
        <a href="?status=approved" class="filter-chip <?= $statusFilter === 'approved' ? 'active' : '' ?>">Approved</a>
        <a href="?status=rejected" class="filter-chip <?= $statusFilter === 'rejected' ? 'active' : '' ?>">Rejected</a>
        <a href="?status=cancelled" class="filter-chip <?= $statusFilter === 'cancelled' ? 'active' : '' ?>">Cancelled</a>
        <a href="?status=completed" class="filter-chip <?= $statusFilter === 'completed' ? 'active' : '' ?>">Completed</a>
    </div>

    <div class="glass-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Receipt #</th>
                        <th>Equipment</th>
                        <th>Lab</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($myReservations)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="bi bi-calendar-x"></i>
                                    <h5>No reservations found</h5>
                                    <p>You haven't made any reservations yet.</p>
                                    <a href="book.php" class="btn btn-gradient btn-sm mt-2">Book Equipment</a>
                                </div>
                            </td>
                        </tr>
                    <?php else: foreach ($myReservations as $res): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($res['receipt_number']) ?></code></td>
                            <td><strong><?= htmlspecialchars($res['equipment_name']) ?></strong></td>
                            <td><?= htmlspecialchars($res['lab_name']) ?></td>
                            <td><?= formatDate($res['reservation_date']) ?></td>
                            <td><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></td>
                            <td>
                                <span title="<?= htmlspecialchars($res['purpose']) ?>">
                                    <?= htmlspecialchars(substr($res['purpose'] ?? 'N/A', 0, 30)) ?>
                                    <?= strlen($res['purpose'] ?? '') > 30 ? '...' : '' ?>
                                </span>
                            </td>
                            <td><?= getStatusBadge($res['status']) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="view_reservation.php?id=<?= $res['id'] ?>" class="btn btn-sm btn-outline-info" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($res['status'] === 'approved'): ?>
                                        <button class="btn btn-sm btn-outline-success" onclick="showQR('<?= htmlspecialchars($res['receipt_number']) ?>')" title="QR Code">
                                            <i class="bi bi-qr-code"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if (in_array($res['status'], ['pending', 'approved'])): ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="cancelReservation(<?= $res['id'] ?>)" title="Cancel">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- QR Code Modal -->
<div class="modal fade" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-qr-code me-2"></i>Reservation QR Code</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="qr-container">
                    <canvas id="qrCanvas"></canvas>
                    <p class="mt-3 text-secondary small" id="qrReceiptNum"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-gradient" onclick="printQR()">
                    <i class="bi bi-printer me-1"></i>Print
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function showQR(receiptNumber) {
    document.getElementById('qrReceiptNum').textContent = receiptNumber;
    const modal = new bootstrap.Modal(document.getElementById('qrModal'));
    modal.show();
    
    document.getElementById('qrModal').addEventListener('shown.bs.modal', function() {
        const canvas = document.getElementById('qrCanvas');
        QRCode.toCanvas(canvas, 'http://localhost/labsync/verify.php?receipt=' + receiptNumber, {
            width: 200,
            color: { dark: '#000000', light: '#ffffff' }
        });
    }, {once: true});
}

function printQR() {
    const canvas = document.getElementById('qrCanvas');
    const win = window.open('');
    win.document.write('<img src="' + canvas.toDataURL() + '" style="width:200px;"><br><p>' + document.getElementById('qrReceiptNum').textContent + '</p>');
    win.print();
    win.close();
}

function cancelReservation(id) {
    if (!confirm('Cancel this reservation?')) return;
    fetch('../ajax/cancel_reservation.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id})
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
