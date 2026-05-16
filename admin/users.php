<?php
$pageTitle = 'Manage Users';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['admin']);

$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $result = registerUser([
            'name' => $_POST['name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'password' => $_POST['password'] ?? 'password123',
            'role' => $_POST['role'] ?? 'student',
            'department' => $_POST['department'] ?? '',
            'student_id' => $_POST['student_id'] ?? '',
            'phone' => $_POST['phone'] ?? '',
        ]);
        $message = $result['success'] ? 'User added successfully!' : $result['message'];
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $stmt = $db->prepare("UPDATE users SET name=?, email=?, role=?, department=?, student_id=?, phone=?, status=? WHERE id=?");
        $stmt->execute([
            sanitize($_POST['name']),
            sanitize($_POST['email']),
            $_POST['role'],
            sanitize($_POST['department'] ?? ''),
            sanitize($_POST['student_id'] ?? ''),
            sanitize($_POST['phone'] ?? ''),
            $_POST['status'],
            $id
        ]);
        $message = 'User updated successfully!';
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        if ($id !== $_SESSION['user_id']) {
            $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            $message = 'User deleted.';
        } else {
            $message = 'Cannot delete your own account.';
        }
    } elseif ($action === 'toggle_status') {
        $id = intval($_POST['id']);
        $db->prepare("UPDATE users SET status = IF(status='active','suspended','active') WHERE id = ?")->execute([$id]);
        $message = 'User status updated.';
    }
}

$users = $db->query("SELECT u.*, COUNT(r.id) as reservation_count 
                     FROM users u 
                     LEFT JOIN reservations r ON u.id = r.user_id 
                     GROUP BY u.id 
                     ORDER BY u.created_at DESC")->fetchAll();
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>Manage Users</h2>
            <p>View and manage all system users.</p>
        </div>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetUserForm()">
            <i class="bi bi-person-plus me-2"></i>Add User
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <i class="bi bi-info-circle me-2"></i><?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Role Stats -->
    <div class="row g-3 mb-4">
        <?php
        $roleCounts = $db->query("SELECT role, COUNT(*) as cnt FROM users GROUP BY role")->fetchAll();
        $roleMap = array_column($roleCounts, 'cnt', 'role');
        $roleColors = ['admin' => 'danger', 'faculty' => 'purple', 'student' => 'info', 'assistant' => 'success'];
        foreach (['admin', 'faculty', 'student', 'assistant'] as $r):
        ?>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-icon bg-<?= $roleColors[$r] ?? 'info' ?>">
                        <i class="bi bi-<?= $r === 'admin' ? 'shield' : ($r === 'faculty' ? 'person-badge' : ($r === 'student' ? 'mortarboard' : 'tools')) ?>"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= $roleMap[$r] ?? 0 ?></h3>
                        <p><?= ucfirst($r) ?>s</p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="glass-card">
        <div class="card-header">
            <h5><i class="bi bi-people me-2"></i>All Users (<?= count($users) ?>)</h5>
            <input type="text" id="userSearch" class="form-control form-control-sm" placeholder="Search users..." style="width:200px;" oninput="filterUsers()">
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="usersTable">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>ID</th>
                        <th>Reservations</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-placeholder" style="width:32px;height:32px;font-size:0.8rem;">
                                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                    </div>
                                    <strong><?= htmlspecialchars($user['name']) ?></strong>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><span class="role-badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span></td>
                            <td><?= htmlspecialchars($user['department'] ?? '–') ?></td>
                            <td><code><?= htmlspecialchars($user['student_id'] ?? '–') ?></code></td>
                            <td><span class="badge bg-info"><?= $user['reservation_count'] ?></span></td>
                            <td>
                                <?php if ($user['status'] === 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php elseif ($user['status'] === 'suspended'): ?>
                                    <span class="badge bg-danger">Suspended</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-info" onclick="editUser(<?= htmlspecialchars(json_encode($user)) ?>)" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Status">
                                                <i class="bi bi-toggle-<?= $user['status'] === 'active' ? 'on' : 'off' ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this user?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- User Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" id="userAction" value="add">
                    <input type="hidden" name="id" id="userId">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" id="uName" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" id="uEmail" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select name="role" id="uRole" class="form-select">
                                <option value="student">Student</option>
                                <option value="faculty">Faculty</option>
                                <option value="assistant">Assistant</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="uStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" id="uDept" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Student/Faculty ID</label>
                            <input type="text" name="student_id" id="uStudentId" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" id="uPhone" class="form-control">
                        </div>
                        <div class="col-12 add-only">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Default: password123">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetUserForm() {
    document.getElementById('userAction').value = 'add';
    document.getElementById('userModalTitle').textContent = 'Add User';
    document.getElementById('userId').value = '';
    document.querySelectorAll('.add-only').forEach(el => el.style.display = '');
    ['uName','uEmail','uDept','uStudentId','uPhone'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('uRole').value = 'student';
    document.getElementById('uStatus').value = 'active';
}

function editUser(user) {
    document.getElementById('userAction').value = 'edit';
    document.getElementById('userModalTitle').textContent = 'Edit User';
    document.getElementById('userId').value = user.id;
    document.getElementById('uName').value = user.name;
    document.getElementById('uEmail').value = user.email;
    document.getElementById('uRole').value = user.role;
    document.getElementById('uStatus').value = user.status;
    document.getElementById('uDept').value = user.department || '';
    document.getElementById('uStudentId').value = user.student_id || '';
    document.getElementById('uPhone').value = user.phone || '';
    document.querySelectorAll('.add-only').forEach(el => el.style.display = 'none');
    new bootstrap.Modal(document.getElementById('userModal')).show();
}

function filterUsers() {
    const search = document.getElementById('userSearch').value.toLowerCase();
    document.querySelectorAll('#usersTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(search) ? '' : 'none';
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
