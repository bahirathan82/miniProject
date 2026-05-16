<?php
$pageTitle = 'Analytics & Reports';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['admin', 'faculty']);

$db = getDB();
$monthlyData = getMonthlyReservationData();
$topEquipment = getTopEquipment(8);
$stats = getDashboardStats();

// Status distribution
$statusData = $db->query("SELECT status, COUNT(*) as cnt FROM reservations GROUP BY status")->fetchAll();
$statusLabels = array_column($statusData, 'status');
$statusCounts = array_column($statusData, 'cnt');

// Lab usage
$labUsage = $db->query("SELECT l.name, COUNT(r.id) as cnt FROM labs l LEFT JOIN reservations r ON l.id = r.lab_id GROUP BY l.id, l.name ORDER BY cnt DESC")->fetchAll();

// Peak hours
$peakHours = $db->query("SELECT HOUR(start_time) as hour, COUNT(*) as cnt FROM reservations GROUP BY HOUR(start_time) ORDER BY hour")->fetchAll();
$hourLabels = array_fill(0, 24, 0);
foreach ($peakHours as $ph) { $hourLabels[$ph['hour']] = (int)$ph['cnt']; }

// Category usage
$categoryUsage = $db->query("SELECT c.name, COUNT(r.id) as cnt FROM equipment_categories c LEFT JOIN equipment e ON c.id = e.category_id LEFT JOIN reservations r ON e.id = r.equipment_id GROUP BY c.id, c.name ORDER BY cnt DESC LIMIT 6")->fetchAll();
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>Analytics & Reports</h2>
            <p>Comprehensive usage statistics and insights.</p>
        </div>
        <button class="btn btn-gradient" onclick="window.print()">
            <i class="bi bi-printer me-2"></i>Print Report
        </button>
    </div>

    <!-- Summary Stats -->
    <div class="row g-4 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-primary"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['total_reservations'] ?></h3>
                    <p>Total Reservations</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-success"><i class="bi bi-people"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['total_users'] ?></h3>
                    <p>Active Users</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-info"><i class="bi bi-tools"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['total_equipment'] ?></h3>
                    <p>Equipment Items</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon bg-warning"><i class="bi bi-building"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['total_labs'] ?></h3>
                    <p>Active Labs</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-bar-chart me-2 text-info"></i>Monthly Reservations (<?= date('Y') ?>)</h5>
                </div>
                <div class="card-body">
                    <canvas id="monthlyChart" height="100"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-pie-chart me-2 text-warning"></i>Reservation Status</h5>
                </div>
                <div class="card-body">
                    <canvas id="statusChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-clock me-2 text-success"></i>Peak Booking Hours</h5>
                </div>
                <div class="card-body">
                    <canvas id="peakChart" height="120"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-building me-2 text-purple"></i>Lab Usage</h5>
                </div>
                <div class="card-body">
                    <canvas id="labChart" height="120"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Equipment Table -->
    <div class="glass-card">
        <div class="card-header">
            <h5><i class="bi bi-trophy me-2 text-warning"></i>Top Equipment by Usage</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Equipment</th>
                        <th>Reservations</th>
                        <th>Usage Bar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $maxCount = $topEquipment[0]['reservation_count'] ?? 1; ?>
                    <?php foreach ($topEquipment as $i => $eq): ?>
                        <tr>
                            <td>
                                <div style="width:28px;height:28px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;color:#fff;">
                                    <?= $i + 1 ?>
                                </div>
                            </td>
                            <td><strong><?= htmlspecialchars($eq['name']) ?></strong></td>
                            <td><span class="badge bg-info"><?= $eq['reservation_count'] ?></span></td>
                            <td style="width:40%;">
                                <div class="availability-bar">
                                    <div class="availability-fill" style="width:<?= $maxCount > 0 ? ($eq['reservation_count'] / $maxCount * 100) : 0 ?>%"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const chartDefaults = {
    plugins: { legend: { labels: { color: '#e2e8f0' } } },
    scales: {
        y: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(0,212,255,0.08)' } },
        x: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(0,212,255,0.08)' } }
    }
};

// Monthly Chart
new Chart(document.getElementById('monthlyChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        datasets: [{
            label: 'Reservations',
            data: <?= json_encode($monthlyData) ?>,
            backgroundColor: 'rgba(0,212,255,0.4)',
            borderColor: '#00d4ff',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: { responsive: true, ...chartDefaults }
});

// Status Pie Chart
new Chart(document.getElementById('statusChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_map('ucfirst', $statusLabels)) ?>,
        datasets: [{
            data: <?= json_encode($statusCounts) ?>,
            backgroundColor: ['#f59e0b','#10b981','#ef4444','#94a3b8','#00d4ff'],
            borderWidth: 0,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { labels: { color: '#e2e8f0' }, position: 'bottom' } }
    }
});

// Peak Hours Chart
const hourLabels = Array.from({length: 24}, (_, i) => i + ':00');
new Chart(document.getElementById('peakChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: hourLabels,
        datasets: [{
            label: 'Bookings',
            data: <?= json_encode(array_values($hourLabels)) ?>,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16,185,129,0.1)',
            fill: true,
            tension: 0.4,
        }]
    },
    options: { responsive: true, ...chartDefaults }
});

// Lab Usage Chart
new Chart(document.getElementById('labChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($labUsage, 'name')) ?>,
        datasets: [{
            label: 'Reservations',
            data: <?= json_encode(array_column($labUsage, 'cnt')) ?>,
            backgroundColor: 'rgba(124,58,237,0.4)',
            borderColor: '#7c3aed',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: { responsive: true, ...chartDefaults }
});
</script>

<?php require_once '../includes/footer.php'; ?>
