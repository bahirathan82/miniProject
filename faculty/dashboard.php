<?php
$pageTitle = 'Faculty Dashboard';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['faculty', 'admin']);

$db = getDB();
$stats = getDashboardStats();
$pendingReservations = getAllReservations(['status' => 'pending'], 5);
$myReservations = getUserReservations($_SESSION['user_id'], null, 5);
$pendingCount = $db->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
$monthlyData = getMonthlyReservationData();
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>Faculty Dashboard</h2>
        <p>Manage reservations and monitor lab usage.</p>
    </div>

    <!-- Stats -->
    <div class="row g-4 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-warning"><i class="bi bi-clock-history"></i></div>
                <div class="stat-details">
                    <h3><?= $pendingCount ?></h3>
                    <p>Pending Approvals</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-success"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['today_reservations'] ?></h3>
                    <p>Today's Reservations</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-info"><i class="bi bi-tools"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['available_equipment'] ?></h3>
                    <p>Available Equipment</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-danger"><i class="bi bi-wrench"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['maintenance_count'] ?></h3>
                    <p>In Maintenance</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Pending Approvals -->
        <div class="col-lg-7">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-check-circle me-2 text-warning"></i>Pending Approvals</h5>
                    <a href="approve.php" class="btn btn-sm btn-gradient">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Equipment</th>
                                <th>Date & Time</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pendingReservations)): ?>
                                <tr><td colspan="4">
                                    <div class="empty-state py-3">
                                        <i class="bi bi-check-all"></i>
                                        <p>No pending approvals</p>
                                    </div>
                                </td></tr>
                            <?php else: foreach ($pendingReservations as $res): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($res['user_name']) ?></strong>
                                        <br><small class="text-muted"><?= htmlspecialchars($res['student_id'] ?? '') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($res['equipment_name']) ?></td>
                                    <td>
                                        <?= formatDate($res['reservation_date']) ?>
                                        <br><small><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></small>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="approveRes(<?= $res['id'] ?>, 'approved')">
                                            <i class="bi bi-check"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="approveRes(<?= $res['id'] ?>, 'rejected')">
                                            <i class="bi bi-x"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-5">
            <div class="glass-card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-lightning me-2 text-warning"></i>Quick Actions</h5>
                </div>
                <div class="quick-actions">
                    <a href="../student/book.php" class="action-btn">
                        <i class="bi bi-plus-circle"></i>
                        <span>Book Equipment (Priority)</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                    <a href="approve.php" class="action-btn">
                        <i class="bi bi-check-circle"></i>
                        <span>Manage Approvals</span>
                        <?php if ($pendingCount > 0): ?>
                            <span class="badge-count"><?= $pendingCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="analytics.php" class="action-btn">
                        <i class="bi bi-graph-up"></i>
                        <span>View Analytics</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                    <a href="reservations.php" class="action-btn">
                        <i class="bi bi-calendar-check"></i>
                        <span>All Reservations</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                </div>
            </div>

            <!-- Monthly Mini Chart -->
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-bar-chart me-2 text-info"></i>Monthly Trend</h5>
                </div>
                <div class="card-body">
                    <canvas id="miniChart" height="120"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('miniChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        datasets: [{
            label: 'Reservations',
            data: <?= json_encode($monthlyData) ?>,
            borderColor: '#00d4ff',
            backgroundColor: 'rgba(0,212,255,0.1)',
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#00d4ff',
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(0,212,255,0.08)' } },
            x: { ticks: { color: '#94a3b8' }, grid: { display: false } }
        }
    }
});

function approveRes(id, status) {
    if (status === 'rejected' && !confirm('Reject this reservation?')) return;
    fetch('../ajax/approve_reservation.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id, status, reason: ''})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Reservation ' + status, status === 'approved' ? 'success' : 'warning');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(data.message, 'danger');
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
