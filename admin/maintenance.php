<?php
$pageTitle = 'Maintenance Logs';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['admin', 'assistant']);

$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $stmt = $db->prepare("INSERT INTO maintenance_logs (equipment_id, reported_by, issue_description, priority, status) VALUES (?,?,?,?,?)");
        $stmt->execute([
            intval($_POST['equipment_id']),
            $_SESSION['user_id'],
            sanitize($_POST['issue_description']),
            $_POST['priority'] ?? 'medium',
            'reported'
        ]);
        // Update equipment status
        $db->prepare("UPDATE equipment SET status = 'maintenance' WHERE id = ?")->execute([intval($_POST['equipment_id'])]);
        $message = 'Maintenance request submitted!';
    } elseif ($action === 'resolve') {
        $id = intval($_POST['id']);
        $stmt = $db->prepare("UPDATE maintenance_logs SET status = 'resolved', resolution = ?, resolved_at = NOW() WHERE id = ?");
        $stmt->execute([sanitize($_POST['resolution'] ?? ''), $id]);
        // Get equipment ID and restore status
        $log = $db->prepare("SELECT equipment_id FROM maintenance_logs WHERE id = ?");
        $log->execute([$id]);
        $logData = $log->fetch();
        if ($logData) {
            $db->prepare("UPDATE equipment SET status = 'available' WHERE id = ?")->execute([$logData['equipment_id']]);
        }
        $message = 'Maintenance resolved!';
    }
}

$logs = $db->query("SELECT ml.*, e.name as equipment_name, u.name as reporter_name
                    FROM maintenance_logs ml
                    JOIN equipment e ON ml.equipment_id = e.id
                    LEFT JOIN users u ON ml.reported_by = u.id
                    ORDER BY ml.created_at DESC")->fetchAll();

$equipment = getEquipment();
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>Maintenance Logs</h2>
            <p>Track and manage equipment maintenance requests.</p>
        </div>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#maintenanceModal">
            <i class="bi bi-plus-circle me-2"></i>Report Issue
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Maintenance Prediction Alert -->
    <?php
    $highUsage = $db->query("SELECT name, usage_count FROM equipment WHERE usage_count > 200 AND status = 'available' ORDER BY usage_count DESC LIMIT 3")->fetchAll();
    if (!empty($highUsage)):
    ?>
        <div class="alert alert-warning mb-4">
            <h6><i class="bi bi-exclamation-triangle me-2"></i>Maintenance Prediction Alert</h6>
            <p class="mb-1">The following equipment may need maintenance soon based on usage:</p>
            <?php foreach ($highUsage as $eq): ?>
                <span class="badge bg-warning text-dark me-2"><?= htmlspecialchars($eq['name']) ?> (<?= $eq['usage_count'] ?> uses)</span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="glass-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Issue</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Reported By</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="7">
                            <div class="empty-state">
                                <i class="bi bi-wrench"></i>
                                <h5>No maintenance logs</h5>
                            </div>
                        </td></tr>
                    <?php else: foreach ($logs as $log): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($log['equipment_name']) ?></strong></td>
                            <td><?= htmlspecialchars(substr($log['issue_description'], 0, 60)) ?>...</td>
                            <td>
                                <span class="badge bg-<?= $log['priority'] === 'critical' ? 'danger' : ($log['priority'] === 'high' ? 'warning' : ($log['priority'] === 'medium' ? 'info' : 'secondary')) ?>">
                                    <?= ucfirst($log['priority']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $log['status'] === 'resolved' ? 'success' : ($log['status'] === 'in_progress' ? 'info' : 'warning') ?>">
                                    <?= ucfirst(str_replace('_', ' ', $log['status'])) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($log['reporter_name'] ?? 'System') ?></td>
                            <td><?= date('M d, Y', strtotime($log['created_at'])) ?></td>
                            <td>
                                <?php if ($log['status'] !== 'resolved'): ?>
                                    <button class="btn btn-sm btn-success" onclick="resolveLog(<?= $log['id'] ?>)">
                                        <i class="bi bi-check me-1"></i>Resolve
                                    </button>
                                <?php else: ?>
                                    <span class="text-success small"><i class="bi bi-check-circle me-1"></i>Resolved</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Report Modal -->
<div class="modal fade" id="maintenanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Report Maintenance Issue</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Equipment *</label>
                        <select name="equipment_id" class="form-select" required>
                            <option value="">Select Equipment</option>
                            <?php foreach ($equipment as $eq): ?>
                                <option value="<?= $eq['id'] ?>"><?= htmlspecialchars($eq['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Issue Description *</label>
                        <textarea name="issue_description" class="form-control" rows="4" required placeholder="Describe the issue in detail..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Resolve Modal -->
<div class="modal fade" id="resolveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Resolve Maintenance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="resolve">
                    <input type="hidden" name="id" id="resolveId">
                    <div class="mb-3">
                        <label class="form-label">Resolution Notes</label>
                        <textarea name="resolution" class="form-control" rows="3" placeholder="Describe how the issue was resolved..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Mark Resolved</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resolveLog(id) {
    document.getElementById('resolveId').value = id;
    new bootstrap.Modal(document.getElementById('resolveModal')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
