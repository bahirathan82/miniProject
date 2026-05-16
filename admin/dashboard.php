<?php
$pageTitle = 'Admin Dashboard';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['admin']);

$stats = getDashboardStats();
$recentReservations = getAllReservations([], 8);
$topEquipment = getTopEquipment(5);
$monthlyData = getMonthlyReservationData();
$db = getDB();

// Additional stats
$newUsersThisMonth = $db->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn();
$revenueEquipment = $db->query("SELECT COUNT(*) FROM equipment WHERE status = 'available'")->fetchColumn();
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>Admin Dashboard</h2>
        <p>System overview and management center.</p>
    </div>

    <!-- Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card animate-fade">
                <div class="stat-icon bg-primary"><i class="bi bi-people"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['total_users'] ?></h3>
                    <p>Total Users</p>
                    <small class="text-success">+<?= $newUsersThisMonth ?> this month</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card animate-fade">
                <div class="stat-icon bg-info"><i class="bi bi-tools"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['total_equipment'] ?></h3>
                    <p>Total Equipment</p>
                    <small class="text-success"><?= $stats['available_equipment'] ?> available</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card animate-fade">
                <div class="stat-icon bg-success"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['total_reservations'] ?></h3>
                    <p>Total Reservations</p>
                    <small class="text-warning"><?= $stats['pending_reservations'] ?> pending</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card animate-fade">
                <div class="stat-icon bg-warning"><i class="bi bi-wrench"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['maintenance_count'] ?></h3>
                    <p>In Maintenance</p>
                    <small class="text-secondary"><?= $stats['total_labs'] ?> labs active</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Monthly Chart -->
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-graph-up me-2 text-info"></i>Monthly Reservations (<?= date('Y') ?>)</h5>
                    <a href="analytics.php" class="btn btn-sm btn-gradient">Full Analytics</a>
                </div>
                <div class="card-body">
                    <canvas id="monthlyChart" height="100"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Equipment -->
        <div class="col-lg-4">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-trophy me-2 text-warning"></i>Top Equipment</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($topEquipment as $i => $eq): ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div style="width:28px;height:28px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;color:#fff;flex-shrink:0;">
                                <?= $i + 1 ?>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <span style="font-size:0.9rem;font-weight:600;"><?= htmlspecialchars($eq['name']) ?></span>
                                    <span class="text-secondary small"><?= $eq['reservation_count'] ?></span>
                                </div>
                                <div class="availability-bar mt-1">
                                    <div class="availability-fill" style="width:<?= min(100, ($eq['reservation_count'] / max(1, $topEquipment[0]['reservation_count'])) * 100) ?>%"></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Reservations -->
    <div class="glass-card mb-4">
        <div class="card-header">
            <h5><i class="bi bi-clock-history me-2 text-success"></i>Recent Reservations</h5>
            <a href="reservations.php" class="btn btn-sm btn-gradient">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>User</th>
                        <th>Equipment</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentReservations as $res): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($res['receipt_number']) ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($res['user_name']) ?></strong>
                                <br><small class="text-muted"><?= ucfirst($res['user_role']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($res['equipment_name']) ?></td>
                            <td><?= formatDate($res['reservation_date']) ?></td>
                            <td><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></td>
                            <td><?= getStatusBadge($res['status']) ?></td>
                            <td>
                                <?php if ($res['status'] === 'pending'): ?>
                                    <button class="btn btn-sm btn-success" onclick="approveReservation(<?= $res['id'] ?>, 'approved')">
                                        <i class="bi bi-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="showRejectModal(<?= $res['id'] ?>)">
                                        <i class="bi bi-x"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Admin Actions -->
    <div class="row g-4">
        <div class="col-md-3">
            <a href="users.php" class="glass-card d-block text-decoration-none p-4 text-center" style="transition:all 0.3s;">
                <i class="bi bi-people" style="font-size:2rem;color:var(--accent);"></i>
                <h6 class="mt-2 mb-0">Manage Users</h6>
                <small class="text-secondary"><?= $stats['total_users'] ?> users</small>
            </a>
        </div>
        <div class="col-md-3">
            <a href="equipment.php" class="glass-card d-block text-decoration-none p-4 text-center" style="transition:all 0.3s;">
                <i class="bi bi-tools" style="font-size:2rem;color:#10b981;"></i>
                <h6 class="mt-2 mb-0">Manage Equipment</h6>
                <small class="text-secondary"><?= $stats['total_equipment'] ?> items</small>
            </a>
        </div>
        <div class="col-md-3">
            <a href="labs.php" class="glass-card d-block text-decoration-none p-4 text-center" style="transition:all 0.3s;">
                <i class="bi bi-building" style="font-size:2rem;color:#7c3aed;"></i>
                <h6 class="mt-2 mb-0">Manage Labs</h6>
                <small class="text-secondary"><?= $stats['total_labs'] ?> labs</small>
            </a>
        </div>
        <div class="col-md-3">
            <a href="analytics.php" class="glass-card d-block text-decoration-none p-4 text-center" style="transition:all 0.3s;">
                <i class="bi bi-graph-up" style="font-size:2rem;color:#f59e0b;"></i>
                <h6 class="mt-2 mb-0">Analytics</h6>
                <small class="text-secondary">View reports</small>
            </a>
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
                <label class="form-label">Reason for rejection</label>
                <textarea class="form-control" id="rejectReason" rows="3" placeholder="Provide a reason..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="confirmReject()">Reject</button>
            </div>
        </div>
    </div>
</div>

<script>
// Monthly Chart
const ctx = document.getElementById('monthlyChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        datasets: [{
            label: 'Reservations',
            data: <?= json_encode($monthlyData) ?>,
            backgroundColor: 'rgba(0, 212, 255, 0.3)',
            borderColor: 'rgba(0, 212, 255, 1)',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { labels: { color: '#e2e8f0' } }
        },
        scales: {
            y: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(0,212,255,0.08)' } },
            x: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(0,212,255,0.08)' } }
        }
    }
});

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

function showRejectModal(id) {
    document.getElementById('rejectId').value = id;
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

function confirmReject() {
    const id = document.getElementById('rejectId').value;
    const reason = document.getElementById('rejectReason').value;
    approveReservation(id, 'rejected');
    bootstrap.Modal.getInstance(document.getElementById('rejectModal')).hide();
}
</script>

<?php require_once '../includes/footer.php'; ?>
