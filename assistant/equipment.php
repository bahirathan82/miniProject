<?php
$pageTitle = 'Equipment Management';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['assistant', 'admin']);

$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($id && in_array($status, ['available', 'in_use', 'maintenance', 'retired'])) {
        $db->prepare("UPDATE equipment SET status = ? WHERE id = ?")->execute([$status, $id]);
        $message = 'Equipment status updated!';
        logActivity($_SESSION['user_id'], 'equipment_status_updated', "Updated equipment #$id to $status");
    }
}

$equipment = getEquipment();
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>Equipment Management</h2>
        <p>Monitor and update equipment availability status.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="glass-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Lab</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Status</th>
                        <th>Usage</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($equipment as $eq): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($eq['name']) ?></strong>
                                <?php if (needsMaintenance($eq)): ?>
                                    <span class="badge bg-warning ms-1"><i class="bi bi-exclamation-triangle"></i></span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($eq['lab_name']) ?></td>
                            <td><?= htmlspecialchars($eq['category_name'] ?? '–') ?></td>
                            <td><?= $eq['available_quantity'] ?>/<?= $eq['quantity'] ?></td>
                            <td><?= getStatusBadge($eq['status']) ?></td>
                            <td><?= $eq['usage_count'] ?> uses</td>
                            <td>
                                <form method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="id" value="<?= $eq['id'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="width:130px;">
                                        <option value="available" <?= $eq['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                                        <option value="in_use" <?= $eq['status'] === 'in_use' ? 'selected' : '' ?>>In Use</option>
                                        <option value="maintenance" <?= $eq['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                        <option value="retired" <?= $eq['status'] === 'retired' ? 'selected' : '' ?>>Retired</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-gradient">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
