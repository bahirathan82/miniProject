<?php
$pageTitle = 'Student Dashboard';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$stats = getDashboardStats();
$myReservations = getUserReservations($_SESSION['user_id'], null, 5);
$totalMine = count(getUserReservations($_SESSION['user_id']));
$approvedMine = count(getUserReservations($_SESSION['user_id'], 'approved'));
$pendingMine = count(getUserReservations($_SESSION['user_id'], 'pending'));
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h2>Welcome back, <?= htmlspecialchars(explode(' ', $currentUser['name'])[0]) ?>! 👋</h2>
        <p>Here's what's happening with your lab reservations today.</p>
    </div>

    <!-- Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card animate-fade">
                <div class="stat-icon bg-primary"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-details">
                    <h3><?= $totalMine ?></h3>
                    <p>Total Reservations</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card animate-fade">
                <div class="stat-icon bg-success"><i class="bi bi-check-circle"></i></div>
                <div class="stat-details">
                    <h3><?= $approvedMine ?></h3>
                    <p>Approved</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card animate-fade">
                <div class="stat-icon bg-warning"><i class="bi bi-clock-history"></i></div>
                <div class="stat-details">
                    <h3><?= $pendingMine ?></h3>
                    <p>Pending</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card animate-fade">
                <div class="stat-icon bg-info"><i class="bi bi-tools"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['available_equipment'] ?></h3>
                    <p>Available Equipment</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Recent Reservations -->
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-calendar3 me-2 text-info"></i>Recent Reservations</h5>
                    <a href="reservations.php" class="btn btn-gradient btn-sm">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Equipment</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($myReservations)): ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state py-4">
                                            <i class="bi bi-calendar-x"></i>
                                            <h5>No reservations yet</h5>
                                            <p>Start by booking your first equipment</p>
                                            <a href="book.php" class="btn btn-gradient btn-sm mt-2">Book Now</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: foreach ($myReservations as $res): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($res['equipment_name']) ?></strong>
                                        <br><small class="text-muted"><?= htmlspecialchars($res['lab_name']) ?></small>
                                    </td>
                                    <td><?= formatDate($res['reservation_date']) ?></td>
                                    <td><?= formatTime($res['start_time']) ?> – <?= formatTime($res['end_time']) ?></td>
                                    <td><?= getStatusBadge($res['status']) ?></td>
                                    <td>
                                        <a href="view_reservation.php?id=<?= $res['id'] ?>" class="btn btn-sm btn-outline-info">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if ($res['status'] === 'pending'): ?>
                                            <button class="btn btn-sm btn-outline-danger" onclick="cancelReservation(<?= $res['id'] ?>)">
                                                <i class="bi bi-x"></i>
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

        <!-- Quick Actions + Upcoming -->
        <div class="col-lg-4">
            <div class="glass-card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-lightning me-2 text-warning"></i>Quick Actions</h5>
                </div>
                <div class="quick-actions">
                    <a href="book.php" class="action-btn">
                        <i class="bi bi-plus-circle"></i>
                        <span>Book Equipment</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                    <a href="equipment.php" class="action-btn">
                        <i class="bi bi-search"></i>
                        <span>Browse Equipment</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                    <a href="reservations.php" class="action-btn">
                        <i class="bi bi-calendar-check"></i>
                        <span>My Reservations</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                    <a href="calendar.php" class="action-btn">
                        <i class="bi bi-calendar3"></i>
                        <span>View Calendar</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </a>
                </div>
            </div>

            <!-- System Stats -->
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-bar-chart me-2 text-success"></i>Lab Overview</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-secondary">Total Labs</span>
                        <strong><?= $stats['total_labs'] ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-secondary">Total Equipment</span>
                        <strong><?= $stats['total_equipment'] ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-secondary">Available Now</span>
                        <strong class="text-success"><?= $stats['available_equipment'] ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">In Maintenance</span>
                        <strong class="text-warning"><?= $stats['maintenance_count'] ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function cancelReservation(id) {
    if (!confirm('Are you sure you want to cancel this reservation?')) return;
    fetch('../ajax/cancel_reservation.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Reservation cancelled successfully', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(data.message || 'Error cancelling reservation', 'danger');
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
