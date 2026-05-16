<?php
$pageTitle = 'View Reservation';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: reservations.php'); exit(); }

$db = getDB();
$stmt = $db->prepare("SELECT r.*, e.name as equipment_name, e.description as equipment_desc, e.model,
                      l.name as lab_name, l.location as lab_location,
                      u.name as user_name, u.email as user_email, u.student_id,
                      a.name as approved_by_name
                      FROM reservations r
                      JOIN equipment e ON r.equipment_id = e.id
                      JOIN labs l ON r.lab_id = l.id
                      JOIN users u ON r.user_id = u.id
                      LEFT JOIN users a ON r.approved_by = a.id
                      WHERE r.id = ? AND r.user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$reservation = $stmt->fetch();

if (!$reservation) { header('Location: reservations.php'); exit(); }
?>

<div class="container-fluid">
    <div class="page-header">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="reservations.php">Reservations</a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($reservation['receipt_number']) ?></li>
            </ol>
        </nav>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-receipt me-2 text-info"></i>Reservation Details</h5>
                    <?= getStatusBadge($reservation['status']) ?>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="text-secondary mb-3">Equipment Information</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Equipment</span>
                                <strong><?= htmlspecialchars($reservation['equipment_name']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Model</span>
                                <strong><?= htmlspecialchars($reservation['model'] ?? 'N/A') ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Lab</span>
                                <strong><?= htmlspecialchars($reservation['lab_name']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Location</span>
                                <strong><?= htmlspecialchars($reservation['lab_location']) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-secondary mb-3">Booking Information</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Receipt #</span>
                                <code><?= htmlspecialchars($reservation['receipt_number']) ?></code>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Date</span>
                                <strong><?= formatDate($reservation['reservation_date']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Time</span>
                                <strong><?= formatTime($reservation['start_time']) ?> – <?= formatTime($reservation['end_time']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Priority</span>
                                <span class="badge bg-info"><?= ucfirst($reservation['priority']) ?></span>
                            </div>
                        </div>
                        <?php if ($reservation['purpose']): ?>
                            <div class="col-12">
                                <h6 class="text-secondary mb-2">Purpose</h6>
                                <p class="mb-0"><?= htmlspecialchars($reservation['purpose']) ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if ($reservation['status'] === 'rejected' && $reservation['rejection_reason']): ?>
                            <div class="col-12">
                                <div class="alert alert-danger">
                                    <strong>Rejection Reason:</strong> <?= htmlspecialchars($reservation['rejection_reason']) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if ($reservation['approved_by_name']): ?>
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <span class="text-secondary">Approved By</span>
                                    <strong><?= htmlspecialchars($reservation['approved_by_name']) ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <?php if ($reservation['status'] === 'approved'): ?>
                <div class="glass-card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-qr-code me-2 text-success"></i>QR Code</h5>
                    </div>
                    <div class="card-body text-center">
                        <canvas id="qrCanvas"></canvas>
                        <p class="text-secondary small mt-2">Show this QR code at the lab</p>
                        <button class="btn btn-gradient btn-sm mt-2" onclick="printReceipt()">
                            <i class="bi bi-printer me-1"></i>Print Receipt
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-gear me-2"></i>Actions</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <?php if (in_array($reservation['status'], ['pending', 'approved'])): ?>
                        <button class="btn btn-outline-danger" onclick="cancelReservation(<?= $reservation['id'] ?>)">
                            <i class="bi bi-x-circle me-2"></i>Cancel Reservation
                        </button>
                    <?php endif; ?>
                    <a href="reservations.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-2"></i>Back to Reservations
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    <?php if ($reservation['status'] === 'approved'): ?>
    const canvas = document.getElementById('qrCanvas');
    if (canvas && typeof QRCode !== 'undefined') {
        QRCode.toCanvas(canvas, 'http://localhost/labsync/verify.php?receipt=<?= $reservation['receipt_number'] ?>', {
            width: 180,
            color: { dark: '#000000', light: '#ffffff' }
        });
    }
    <?php endif; ?>
});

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
            setTimeout(() => location.href = 'reservations.php', 1500);
        } else {
            showToast(data.message, 'danger');
        }
    });
}

function printReceipt() {
    window.print();
}
</script>

<?php require_once '../includes/footer.php'; ?>
