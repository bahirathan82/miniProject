<?php
$pageTitle = 'Manage Equipment';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['admin']);

$db = getDB();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $lab_id = intval($_POST['lab_id'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0) ?: null;
        $model = sanitize($_POST['model'] ?? '');
        $serial = sanitize($_POST['serial_number'] ?? '');
        $quantity = intval($_POST['quantity'] ?? 1);
        $status = $_POST['status'] ?? 'available';
        
        // Handle image upload
        $imageName = $_POST['existing_image'] ?? '';
        if (!empty($_FILES['image']['name'])) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $imageName = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/equipment/' . $imageName);
        }
        
        if ($action === 'add') {
            $stmt = $db->prepare("INSERT INTO equipment (lab_id, category_id, name, description, model, serial_number, quantity, available_quantity, status, image) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$lab_id, $category_id, $name, $description, $model, $serial, $quantity, $quantity, $status, $imageName]);
            $message = 'Equipment added successfully!';
            logActivity($_SESSION['user_id'], 'equipment_added', "Added equipment: $name");
        } else {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $db->prepare("UPDATE equipment SET lab_id=?, category_id=?, name=?, description=?, model=?, serial_number=?, quantity=?, status=?, image=? WHERE id=?");
            $stmt->execute([$lab_id, $category_id, $name, $description, $model, $serial, $quantity, $status, $imageName, $id]);
            $message = 'Equipment updated successfully!';
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM equipment WHERE id = ?")->execute([$id]);
        $message = 'Equipment deleted.';
        logActivity($_SESSION['user_id'], 'equipment_deleted', "Deleted equipment ID: $id");
    }
}

$equipment = getEquipment();
$labs = getLabs();
$categories = getCategories();
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>Manage Equipment</h2>
            <p>Add, edit, and manage all laboratory equipment.</p>
        </div>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#equipmentModal" onclick="resetForm()">
            <i class="bi bi-plus-circle me-2"></i>Add Equipment
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="glass-card">
        <div class="card-header">
            <h5><i class="bi bi-tools me-2"></i>Equipment List (<?= count($equipment) ?> items)</h5>
            <div class="d-flex gap-2">
                <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search..." style="width:200px;" oninput="filterTable()">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="equipmentTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Lab</th>
                        <th>Category</th>
                        <th>Qty</th>
                        <th>Status</th>
                        <th>Usage</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($equipment as $eq): ?>
                        <tr>
                            <td><small class="text-secondary">#<?= $eq['id'] ?></small></td>
                            <td>
                                <?php if ($eq['image'] && file_exists('../uploads/equipment/' . $eq['image'])): ?>
                                    <img src="../uploads/equipment/<?= htmlspecialchars($eq['image']) ?>" width="40" height="40" style="border-radius:8px;object-fit:cover;">
                                <?php else: ?>
                                    <div style="width:40px;height:40px;background:rgba(0,212,255,0.1);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                                        <i class="bi bi-tools text-info"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($eq['name']) ?></strong>
                                <?php if ($eq['model']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($eq['model']) ?></small>
                                <?php endif; ?>
                                <?php if (needsMaintenance($eq)): ?>
                                    <span class="badge bg-warning ms-1" title="Maintenance needed"><i class="bi bi-exclamation-triangle"></i></span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($eq['lab_name']) ?></td>
                            <td><?= htmlspecialchars($eq['category_name'] ?? '–') ?></td>
                            <td>
                                <span class="text-success"><?= $eq['available_quantity'] ?></span>/<span><?= $eq['quantity'] ?></span>
                            </td>
                            <td><?= getStatusBadge($eq['status']) ?></td>
                            <td>
                                <span class="badge bg-secondary"><?= $eq['usage_count'] ?> uses</span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-info" onclick="editEquipment(<?= htmlspecialchars(json_encode($eq)) ?>)" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this equipment?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $eq['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Equipment Modal -->
<div class="modal fade" id="equipmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add Equipment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="equipmentId">
                    <input type="hidden" name="existing_image" id="existingImage">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Equipment Name *</label>
                            <input type="text" name="name" id="eqName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Model</label>
                            <input type="text" name="model" id="eqModel" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lab *</label>
                            <select name="lab_id" id="eqLab" class="form-select" required>
                                <option value="">Select Lab</option>
                                <?php foreach ($labs as $lab): ?>
                                    <option value="<?= $lab['id'] ?>"><?= htmlspecialchars($lab['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select name="category_id" id="eqCategory" class="form-select">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" id="eqQty" class="form-control" value="1" min="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" id="eqSerial" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" id="eqStatus" class="form-select">
                                <option value="available">Available</option>
                                <option value="in_use">In Use</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="retired">Retired</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="eqDesc" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Equipment Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Save Equipment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('formAction').value = 'add';
    document.getElementById('modalTitle').textContent = 'Add Equipment';
    document.getElementById('equipmentId').value = '';
    document.getElementById('eqName').value = '';
    document.getElementById('eqModel').value = '';
    document.getElementById('eqLab').value = '';
    document.getElementById('eqCategory').value = '';
    document.getElementById('eqQty').value = 1;
    document.getElementById('eqSerial').value = '';
    document.getElementById('eqStatus').value = 'available';
    document.getElementById('eqDesc').value = '';
}

function editEquipment(eq) {
    document.getElementById('formAction').value = 'edit';
    document.getElementById('modalTitle').textContent = 'Edit Equipment';
    document.getElementById('equipmentId').value = eq.id;
    document.getElementById('eqName').value = eq.name;
    document.getElementById('eqModel').value = eq.model || '';
    document.getElementById('eqLab').value = eq.lab_id;
    document.getElementById('eqCategory').value = eq.category_id || '';
    document.getElementById('eqQty').value = eq.quantity;
    document.getElementById('eqSerial').value = eq.serial_number || '';
    document.getElementById('eqStatus').value = eq.status;
    document.getElementById('eqDesc').value = eq.description || '';
    document.getElementById('existingImage').value = eq.image || '';
    new bootstrap.Modal(document.getElementById('equipmentModal')).show();
}

function filterTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#equipmentTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(search) ? '' : 'none';
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
