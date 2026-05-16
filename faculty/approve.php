<?php
$pageTitle = 'Manage Approvals';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['faculty', 'admin']);

$statusFilter = $_GET['status'] ?? 'pending';
$reservations = getAllReservations(['status' => $statusFilter ?: null]);
$db = getDB();
$pendingCount = $db->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>Reservation Approvals</h2>
            <p>Review and approve student reservation requests.</p>
        </div>
        <?php if ($pendingCount > 0): ?>
            <button class="btn btn-gradient" onclick="approveAll()">
                <i class="bi bi-check-all me-2"></i>Approve All Pending
            </button>
        <?php endif; ?>
    </div>

    <!-- Filter Tabs -->
    <div class="filter-chips mb-4">
        <a href="?status=pending" class="filter-chip <?= $statusFilter === 'pending' ? 'active' : '' ?>">
            Pending <?php if ($pendingCount > 0): ?><span class="badge-count ms-1"><?= $pendingCount ?></span><?php endif; ?>
        </a>
        <a href="?status=approved" class="filter-chip <?= $statusFilter === 'approved' ? 'active' : '' ?>">Approved</a>
        <a href="?status=rejected" class="filter-chip <?= $statusFilter === 'rejected' ? 'active' : '' ?>">Rejected</a>
        <a href="?status=" class="filter-chip <?= !$statusFilter ? 'active' : '' ?>">All</a>
    </div>

    <div class="glass-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Student</th>
                        <th>Equipment</th>
                        <th>Lab</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr><td colspan="10">
                            <div class="empty-state">
                                <i class="bi bi-calendar-check"></i>
                                <h5>No reservations found</h5>
                            </div>
                        </td></tr>
                    <?php else: foreach ($reservations as $res): ?>
                        <tr id="row-<?= $res['id'] ?>">
                            <td><code><?= htmlspecialchars($res['receipt_number']) ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($res['user_name']) ?></strong>
                                <br><small class="text-muted"><?= ucfirst($res['user_role']) ?> · <?= htmlspecialchars($res['student_id'] ?? '') ?></small>
                            </td>
                            <td><?= htmlspecialchars($res['equipment_name']) ?></td>
                            <td><?= htmlspecialchars($res['lab_name']) ?></td>
                            <td><?= formatDate($res['reservation_date']) ?></td>
                            <td><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></td>
                            <td>
                                <span title="<?= htmlspecialchars($res['purpose']) ?>">
                                    <?= htmlspecialchars(substr($res['purpose'] ?? '–', 0, 40)) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $res['priority'] === 'urgent' ? 'danger' : ($res['priority'] === 'high' ? 'warning' : 'secondary') ?>">
                                    <?= ucfirst($res['priority']) ?>
                                </span>
                            </td>
                            <td><?= getStatusBadge($res['status']) ?></td>
                            <td>
                                <?php if ($res['status'] === 'pending'): ?>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-success" onclick="approveReservation(<?= $res['id'] ?>, 'approved')" title="Approve">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="showRejectModal(<?= $res['id'] ?>)" title="Reject">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                <?php elseif ($res['approved_by_name']): ?>
                                    <small class="text-muted">by <?= htmlspecialchars($res['approved_by_name']) ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reject Reservation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="rejectId">
                <label class="form-label">Reason for rejection *</label>
                <textarea class="form-control" id="rejectReason" rows="3" placeholder="Provide a clear reason..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="confirmReject()">
                    <i class="bi bi-x-circle me-1"></i>Reject
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function approveReservation(id, status, reason = '') {
    fetch('../ajax/approve_reservation.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id, status, reason})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Reservation ' + status + ' successfully', status === 'approved' ? 'success' : 'warning');
            const row = document.getElementById('row-' + id);
            if (row) row.style.opacity = '0.5';
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(data.message || 'Error', 'danger');
        }
    });
}

function showRejectModal(id) {
    document.getElementById('rejectId').value = id;
    document.getElementById('rejectReason').value = '';
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

function confirmReject() {
    const id = document.getElementById('rejectId').value;
    const reason = document.getElementById('rejectReason').value.trim();
    if (!reason) { showToast('Please provide a rejection reason', 'warning'); return; }
    bootstrap.Modal.getInstance(document.getElementById('rejectModal')).hide();
    approveReservation(id, 'rejected', reason);
}

function approveAll() {
    if (!confirm('Approve all pending reservations?')) return;
    const pendingRows = document.querySelectorAll('tr[id^="row-"]');
    pendingRows.forEach(row => {
        const approveBtn = row.querySelector('.btn-success');
        if (approveBtn) approveBtn.click();
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
