<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . getRoleDashboard($_SESSION['user_role']));
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'role' => $_POST['role'] ?? 'student',
        'department' => trim($_POST['department'] ?? ''),
        'student_id' => trim($_POST['student_id'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
    ];
    
    if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($data['password']) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($data['password'] !== ($_POST['confirm_password'] ?? '')) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($data['role'], ['student', 'faculty', 'assistant'])) {
        $error = 'Invalid role selected.';
    } else {
        $result = registerUser($data);
        if ($result['success']) {
            $success = 'Account created successfully! You can now login.';
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register – LabSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/landing.css">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
        .auth-card {
            background: rgba(13, 33, 55, 0.9);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 24px;
            padding: 50px 40px;
            width: 100%;
            max-width: 560px;
            backdrop-filter: blur(20px);
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.6s ease;
        }
        .auth-logo { text-align: center; margin-bottom: 30px; }
        .auth-logo h2 { color: #00d4ff; font-weight: 800; font-size: 2rem; }
        .form-control, .form-select {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(0, 212, 255, 0.05);
            border-color: #00d4ff;
            box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.1);
            color: #e2e8f0;
        }
        .form-control::placeholder { color: #64748b; }
        .form-select option { background: #0d2137; }
        .form-label { color: #94a3b8; font-weight: 500; font-size: 0.9rem; }
        .input-group-text {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: #00d4ff;
        }
        .role-card {
            background: rgba(255,255,255,0.03);
            border: 2px solid rgba(0, 212, 255, 0.15);
            border-radius: 12px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        .role-card:hover, .role-card.selected {
            border-color: #00d4ff;
            background: rgba(0, 212, 255, 0.08);
        }
        .role-card i { font-size: 1.8rem; color: #00d4ff; display: block; margin-bottom: 8px; }
        .role-card span { font-size: 0.85rem; color: #e2e8f0; font-weight: 600; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-logo">
            <h2><i class="bi bi-lightning-charge-fill"></i> LabSync</h2>
            <p style="color:#94a3b8;">Create your account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?>
                <a href="login.php" class="alert-link ms-2">Login now</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- Role Selection -->
            <div class="mb-4">
                <label class="form-label">Select Your Role</label>
                <div class="row g-2">
                    <div class="col-4">
                        <div class="role-card <?= ($_POST['role'] ?? 'student') === 'student' ? 'selected' : '' ?>" onclick="selectRole('student')">
                            <i class="bi bi-mortarboard"></i>
                            <span>Student</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="role-card <?= ($_POST['role'] ?? '') === 'faculty' ? 'selected' : '' ?>" onclick="selectRole('faculty')">
                            <i class="bi bi-person-badge"></i>
                            <span>Faculty</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="role-card <?= ($_POST['role'] ?? '') === 'assistant' ? 'selected' : '' ?>" onclick="selectRole('assistant')">
                            <i class="bi bi-tools"></i>
                            <span>Assistant</span>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($_POST['role'] ?? 'student') ?>">
            </div>

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="John Doe"
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" placeholder="john@university.edu"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Department</label>
                    <input type="text" name="department" class="form-control" placeholder="Physics"
                           value="<?= htmlspecialchars($_POST['department'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Student/Faculty ID</label>
                    <input type="text" name="student_id" class="form-control" placeholder="STU2024001"
                           value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" name="phone" class="form-control" placeholder="+1 555-0100"
                           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
                </div>
            </div>

            <div class="form-check mt-3 mb-4">
                <input class="form-check-input" type="checkbox" id="terms" required>
                <label class="form-check-label" for="terms" style="color:#94a3b8;font-size:0.9rem;">
                    I agree to the <a href="#" style="color:#00d4ff;">Terms of Service</a> and <a href="#" style="color:#00d4ff;">Privacy Policy</a>
                </label>
            </div>

            <button type="submit" class="btn btn-gradient w-100 py-3">
                <i class="bi bi-person-plus me-2"></i>Create Account
            </button>
        </form>

        <div class="text-center mt-4">
            <p style="color:#94a3b8;font-size:0.9rem;">Already have an account? 
                <a href="login.php" style="color:#00d4ff;text-decoration:none;font-weight:600;">Sign in</a>
            </p>
            <a href="index.php" style="color:#64748b;font-size:0.85rem;text-decoration:none;">
                <i class="bi bi-arrow-left me-1"></i>Back to Home
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectRole(role) {
            document.querySelectorAll('.role-card').forEach(c => c.classList.remove('selected'));
            event.currentTarget.classList.add('selected');
            document.getElementById('roleInput').value = role;
        }
    </script>
</body>
</html>
