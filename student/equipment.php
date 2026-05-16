<?php
$pageTitle = 'Browse Equipment';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'category_id' => $_GET['category'] ?? '',
    'lab_id' => $_GET['lab'] ?? '',
    'status' => $_GET['status'] ?? 'available',
];

$equipment = getEquipment($filters);
$categories = getCategories();
$labs = getLabs('active');
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>Browse Equipment</h2>
        <p>Find and reserve lab equipment for your research and experiments.</p>
    </div>

    <!-- Search & Filters -->
    <div class="glass-card mb-4">
        <div class="card-body">
            <form method="GET" action="">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="search-bar">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" class="form-control" placeholder="Search equipment..."
                                   value="<?= htmlspecialchars($filters['search']) ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $filters['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="lab" class="form-select">
                            <option value="">All Labs</option>
                            <?php foreach ($labs as $lab): ?>
                                <option value="<?= $lab['id'] ?>" <?= $filters['lab_id'] == $lab['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($lab['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="available" <?= $filters['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="in_use" <?= $filters['status'] === 'in_use' ? 'selected' : '' ?>>In Use</option>
                            <option value="maintenance" <?= $filters['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-gradient w-100">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Count -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-secondary mb-0">Showing <strong><?= count($equipment) ?></strong> equipment</p>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-secondary" onclick="setView('grid')" id="gridBtn">
                <i class="bi bi-grid"></i>
            </button>
            <button class="btn btn-sm btn-outline-secondary" onclick="setView('list')" id="listBtn">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </div>

    <!-- Equipment Grid -->
    <div class="row g-4" id="equipmentGrid">
        <?php if (empty($equipment)): ?>
            <div class="col-12">
                <div class="empty-state">
                    <i class="bi bi-tools"></i>
                    <h5>No equipment found</h5>
                    <p>Try adjusting your search filters</p>
                </div>
            </div>
        <?php else: foreach ($equipment as $eq): ?>
            <div class="col-md-4 col-lg-3">
                <div class="equipment-card">
                    <div class="equipment-img">
                        <?php if ($eq['image'] && file_exists('../uploads/equipment/' . $eq['image'])): ?>
                            <img src="../uploads/equipment/<?= htmlspecialchars($eq['image']) ?>" alt="<?= htmlspecialchars($eq['name']) ?>">
                        <?php else: ?>
                            <i class="bi <?= htmlspecialchars($eq['category_icon'] ?? 'bi-tools') ?>"></i>
                        <?php endif; ?>
                    </div>
                    <div class="equipment-body">
                        <h5><?= htmlspecialchars($eq['name']) ?></h5>
                        <div class="equipment-meta">
                            <span><i class="bi bi-building me-1"></i><?= htmlspecialchars($eq['lab_name']) ?></span>
                            <span><?= htmlspecialchars($eq['category_name'] ?? 'General') ?></span>
                        </div>
                        <?php if ($eq['description']): ?>
                            <p class="text-secondary small mb-2"><?= htmlspecialchars(substr($eq['description'], 0, 80)) ?>...</p>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary small">
                                <i class="bi bi-layers me-1"></i><?= $eq['available_quantity'] ?>/<?= $eq['quantity'] ?> available
                            </span>
                            <?= getStatusBadge($eq['status']) ?>
                        </div>
                        <?php if (needsMaintenance($eq)): ?>
                            <div class="maintenance-warning mb-2">
                                <i class="bi bi-exclamation-triangle"></i>
                                High usage – maintenance may be needed
                            </div>
                        <?php endif; ?>
                        <?php if ($eq['status'] === 'available' && $eq['available_quantity'] > 0): ?>
                            <a href="book.php?equipment_id=<?= $eq['id'] ?>" class="btn btn-gradient w-100">
                                <i class="bi bi-calendar-plus me-1"></i>Reserve Now
                            </a>
                        <?php else: ?>
                            <button class="btn btn-secondary w-100" disabled>
                                <i class="bi bi-x-circle me-1"></i>Unavailable
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<script>
function setView(type) {
    const grid = document.getElementById('equipmentGrid');
    if (type === 'list') {
        grid.querySelectorAll('.col-md-4').forEach(col => {
            col.className = 'col-12';
        });
    } else {
        grid.querySelectorAll('.col-12').forEach(col => {
            col.className = 'col-md-4 col-lg-3';
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
