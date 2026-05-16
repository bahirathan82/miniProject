<?php
$pageTitle = 'Activity Logs';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['admin']);

$db = getDB();
$logs = $db->query("SELECT al.*, u.name as user_name, u.role as user_role
                    FROM activity_logs al
                    LEFT JOIN users u ON al.user_id = u.id
                    ORDER BY al.created_at DESC
                    LIMIT 200")->fetchAll();
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>Activity Logs</h2>
        <p>System-wide user activity audit trail.</p>
    </div>

    <div class="glass-card">
        <div class="card-header">
            <h5><i class="bi bi-clock-history me-2"></i>Recent Activity (<?= count($logs) ?> entries)</h5>
            <input type="text" id="logSearch" class="form-control form-control-sm" placeholder="Search logs..." style="width:200px;" oninput="filterLogs()">
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="logsTable">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><small><?= date('M d, Y H:i:s', strtotime($log['created_at'])) ?></small></td>
                            <td>
                                <?php if ($log['user_name']): ?>
                                    <strong><?= htmlspecialchars($log['user_name']) ?></strong>
                                    <br><span class="role-badge role-<?= $log['user_role'] ?>"><?= ucfirst($log['user_role'] ?? '') ?></span>
                                <?php else: ?>
                                    <span class="text-secondary">System</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= str_contains($log['action'], 'login') ? 'info' : (str_contains($log['action'], 'delete') ? 'danger' : (str_contains($log['action'], 'approved') ? 'success' : 'secondary')) ?>">
                                    <?= htmlspecialchars(str_replace('_', ' ', $log['action'])) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($log['description'] ?? '–') ?></td>
                            <td><code><?= htmlspecialchars($log['ip_address'] ?? '–') ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function filterLogs() {
    const search = document.getElementById('logSearch').value.toLowerCase();
    document.querySelectorAll('#logsTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(search) ? '' : 'none';
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
