<?php
$pageTitle = 'Manage Labs';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['admin']);

$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $name = sanitize($_POST['name'] ?? '');
        $location = sanitize($_POST['location'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 20);
        $status = $_POST['status'] ?? 'active';
        
        if ($action === 'add') {
            $stmt = $db->prepare("INSERT INTO labs (name, location, description, capacity, status) VALUES (?,?,?,?,?)");
            $stmt->execute([$name, $location, $description, $capacity, $status]);
            $message = 'Lab added successfully!';
        } else {
            $id = intval($_POST['id']);
            $stmt = $db->prepare("UPDATE labs SET name=?, location=?, description=?, capacity=?, status=? WHERE id=?");
            $stmt->execute([$name, $location, $description, $capacity, $status, $id]);
            $message = 'Lab updated!';
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $db->prepare("DELETE FROM labs WHERE id = ?")->execute([$id]);
        $message = 'Lab deleted.';
    }
}

$labs = $db->query("SELECT l.*, COUNT(e.id) as equipment_count FROM labs l LEFT JOIN equipment e ON l.id = e.lab_id GROUP BY l.id ORDER BY l.name")->fetchAll();
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>Manage Labs</h2>
            <p>Add and manage laboratory facilities.</p>
        </div>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#labModal" onclick="resetLabForm()">
            <i class="bi bi-plus-circle me-2"></i>Add Lab
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($labs as $lab): ?>
            <div class="col-md-4">
                <div class="glass-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="mb-1"><?= htmlspecialchars($lab['name']) ?></h5>
                                <small class="text-secondary"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($lab['location'] ?? 'N/A') ?></small>
                            </div>
                            <?= getStatusBadge($lab['status']) ?>
                        </div>
                        <?php if ($lab['description']): ?>
                            <p class="text-secondary small mb-3"><?= htmlspecialchars($lab['description']) ?></p>
                        <?php endif; ?>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div style="background:rgba(0,212,255,0.05);border:1px solid rgba(0,212,255,0.15);border-radius:8px;padding:10px;text-align:center;">
                                    <strong><?= $lab['capacity'] ?></strong>
                                    <br><small class="text-secondary">Capacity</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div style="background:rgba(0,212,255,0.05);border:1px solid rgba(0,212,255,0.15);border-radius:8px;padding:10px;text-align:center;">
                                    <strong><?= $lab['equipment_count'] ?></strong>
                                    <br><small class="text-secondary">Equipment</small>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-outline-info flex-grow-1" onclick="editLab(<?= htmlspecialchars(json_encode($lab)) ?>)">
                                <i class="bi bi-pencil me-1"></i>Edit
                            </button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this lab?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $lab['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Lab Modal -->
<div class="modal fade" id="labModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="labModalTitle">Add Lab</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" id="labAction" value="add">
                    <input type="hidden" name="id" id="labId">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Lab Name *</label>
                            <input type="text" name="name" id="labName" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" id="labLocation" class="form-control" placeholder="Block A, Room 101">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Capacity</label>
                            <input type="number" name="capacity" id="labCapacity" class="form-control" value="20" min="1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="labStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="maintenance">Maintenance</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="labDesc" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Save Lab</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetLabForm() {
    document.getElementById('labAction').value = 'add';
    document.getElementById('labModalTitle').textContent = 'Add Lab';
    document.getElementById('labId').value = '';
    ['labName','labLocation','labDesc'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('labCapacity').value = 20;
    document.getElementById('labStatus').value = 'active';
}

function editLab(lab) {
    document.getElementById('labAction').value = 'edit';
    document.getElementById('labModalTitle').textContent = 'Edit Lab';
    document.getElementById('labId').value = lab.id;
    document.getElementById('labName').value = lab.name;
    document.getElementById('labLocation').value = lab.location || '';
    document.getElementById('labCapacity').value = lab.capacity;
    document.getElementById('labStatus').value = lab.status;
    document.getElementById('labDesc').value = lab.description || '';
    new bootstrap.Modal(document.getElementById('labModal')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
