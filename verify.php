<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$receipt = sanitize($_GET['receipt'] ?? '');
$reservation = null;

if ($receipt) {
    $db = getDB();
    $stmt = $db->prepare("SELECT r.*, e.name as equipment_name, l.name as lab_name, u.name as user_name, u.student_id
                          FROM reservations r
                          JOIN equipment e ON r.equipment_id = e.id
                          JOIN labs l ON r.lab_id = l.id
                          JOIN users u ON r.user_id = u.id
                          WHERE r.receipt_number = ?");
    $stmt->execute([$receipt]);
    $reservation = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Reservation – LabSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/landing.css">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .verify-card {
            background: rgba(13,33,55,0.9);
            border: 1px solid rgba(0,212,255,0.2);
            border-radius: 24px;
            padding: 40px;
            max-width: 480px;
            width: 100%;
            backdrop-filter: blur(20px);
        }
    </style>
</head>
<body>
    <div class="verify-card">
        <div class="text-center mb-4">
            <h3 style="color:#00d4ff;"><i class="bi bi-qr-code-scan me-2"></i>Reservation Verification</h3>
        </div>

        <?php if (!$receipt): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-2"></i>No receipt number provided.
            </div>
        <?php elseif (!$reservation): ?>
            <div class="alert alert-danger text-center">
                <i class="bi bi-x-circle" style="font-size:3rem;display:block;margin-bottom:10px;"></i>
                <h5>Reservation Not Found</h5>
                <p>Receipt: <code><?= htmlspecialchars($receipt) ?></code></p>
            </div>
        <?php else: ?>
            <?php $isValid = $reservation['status'] === 'approved' && strtotime($reservation['reservation_date']) >= strtotime('today'); ?>
            <div class="alert alert-<?= $isValid ? 'success' : 'warning' ?> text-center mb-4">
                <i class="bi bi-<?= $isValid ? 'check-circle' : 'exclamation-circle' ?>" style="font-size:3rem;display:block;margin-bottom:10px;"></i>
                <h5><?= $isValid ? 'Valid Reservation' : 'Reservation Status: ' . ucfirst($reservation['status']) ?></h5>
            </div>
            <div class="receipt-card">
                <div class="receipt-header">
                    <h5 style="color:#0a1628;"><i class="bi bi-lightning-charge-fill"></i> LabSync</h5>
                    <p style="color:#4a5568;font-size:0.85rem;">Reservation Receipt</p>
                </div>
                <div class="receipt-row">
                    <strong>Receipt #</strong>
                    <span><?= htmlspecialchars($reservation['receipt_number']) ?></span>
                </div>
                <div class="receipt-row">
                    <strong>Student</strong>
                    <span><?= htmlspecialchars($reservation['user_name']) ?></span>
                </div>
                <div class="receipt-row">
                    <strong>ID</strong>
                    <span><?= htmlspecialchars($reservation['student_id'] ?? 'N/A') ?></span>
                </div>
                <div class="receipt-row">
                    <strong>Equipment</strong>
                    <span><?= htmlspecialchars($reservation['equipment_name']) ?></span>
                </div>
                <div class="receipt-row">
                    <strong>Lab</strong>
                    <span><?= htmlspecialchars($reservation['lab_name']) ?></span>
                </div>
                <div class="receipt-row">
                    <strong>Date</strong>
                    <span><?= formatDate($reservation['reservation_date']) ?></span>
                </div>
                <div class="receipt-row">
                    <strong>Time</strong>
                    <span><?= formatTime($reservation['start_time']) ?> – <?= formatTime($reservation['end_time']) ?></span>
                </div>
                <div class="receipt-row">
                    <strong>Status</strong>
                    <span style="color:<?= $reservation['status'] === 'approved' ? '#10b981' : '#f59e0b' ?>;font-weight:700;">
                        <?= ucfirst($reservation['status']) ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="index.php" style="color:#00d4ff;text-decoration:none;font-size:0.9rem;">
                <i class="bi bi-arrow-left me-1"></i>Back to LabSync
            </a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
