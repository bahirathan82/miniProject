<?php
$pageTitle = 'All Reservations';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['admin', 'faculty']);

$filters = [
    'status' => $_GET['status'] ?? '',
    'date' => $_GET['date'] ?? '',
    'lab_id' => $_GET['lab'] ?? '',
];

$reservations = getAllReservations($filters);
$labs = getLabs();
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>All Reservations</h2>
        <p>View and manage all system reservations.</p>
    </div>

    <!-- Filters -->
    <div class="glass-card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="approved" <?= $filters['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="rejected" <?= $filters['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        <option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($filters['date']) ?>">
                </div>
                <div class="col-md-3">
                    <select name="lab" class="form-select">
                        <option value="">All Labs</option>
                        <?php foreach ($labs as $lab): ?>
                            <option value="<?= $lab['id'] ?>" <?= $filters['lab_id'] == $lab['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lab['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-gradient w-100">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="glass-card">
        <div class="card-header">
            <h5><i class="bi bi-calendar-check me-2"></i>Reservations (<?= count($reservations) ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>User</th>
                        <th>Equipment</th>
                        <th>Lab</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr><td colspan="8">
                            <div class="empty-state">
                                <i class="bi bi-calendar-x"></i>
                                <h5>No reservations found</h5>
                            </div>
                        </td></tr>
                    <?php else: foreach ($reservations as $res): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($res['receipt_number']) ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($res['user_name']) ?></strong>
                                <br><small class="text-muted"><?= ucfirst($res['user_role']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($res['equipment_name']) ?></td>
                            <td><?= htmlspecialchars($res['lab_name']) ?></td>
                            <td><?= formatDate($res['reservation_date']) ?></td>
                            <td><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></td>
                            <td><?= getStatusBadge($res['status']) ?></td>
                            <td>
                                <?php if ($res['status'] === 'pending'): ?>
                                    <button class="btn btn-sm btn-success" onclick="approveReservation(<?= $res['id'] ?>, 'approved')">
                                        <i class="bi bi-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="approveReservation(<?= $res['id'] ?>, 'rejected')">
                                        <i class="bi bi-x"></i>
                                    </button>
                                <?php endif; ?>
                                <?php if (in_array($res['status'], ['pending', 'approved'])): ?>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="cancelRes(<?= $res['id'] ?>)">
                                        <i class="bi bi-slash-circle"></i>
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
function approveReservation(id, status) {
    fetch('../ajax/approve_reservation.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id, status, reason: ''})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Reservation ' + status, 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(data.message, 'danger');
        }
    });
}

function cancelRes(id) {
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
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
