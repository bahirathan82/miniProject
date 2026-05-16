<?php
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . getRoleDashboard($_SESSION['user_role']));
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $result = loginUser($email, $password, $remember);
        if ($result['success']) {
            header('Location: ' . getRoleDashboard($result['role']));
            exit();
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
    <title>Login – LabSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/landing.css">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .auth-card {
            background: rgba(13, 33, 55, 0.9);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 24px;
            padding: 50px 40px;
            width: 100%;
            max-width: 460px;
            backdrop-filter: blur(20px);
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.6s ease;
        }
        .auth-logo { text-align: center; margin-bottom: 30px; }
        .auth-logo h2 { color: #00d4ff; font-weight: 800; font-size: 2rem; }
        .auth-logo p { color: #94a3b8; font-size: 0.9rem; }
        .form-control {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: #e2e8f0;
            border-radius: 12px;
            padding: 14px 18px;
            transition: all 0.3s;
        }
        .form-control:focus {
            background: rgba(0, 212, 255, 0.05);
            border-color: #00d4ff;
            box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.1);
            color: #e2e8f0;
        }
        .form-control::placeholder { color: #64748b; }
        .form-label { color: #94a3b8; font-weight: 500; font-size: 0.9rem; }
        .input-group-text {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: #00d4ff;
            border-radius: 12px 0 0 12px;
        }
        .input-group .form-control { border-radius: 0 12px 12px 0; }
        .divider { text-align: center; color: #64748b; margin: 20px 0; position: relative; }
        .divider::before, .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: rgba(0, 212, 255, 0.15);
        }
        .divider::before { left: 0; }
        .divider::after { right: 0; }
        .demo-accounts { background: rgba(0,212,255,0.05); border: 1px solid rgba(0,212,255,0.15); border-radius: 12px; padding: 15px; margin-top: 20px; }
        .demo-accounts h6 { color: #00d4ff; font-size: 0.85rem; margin-bottom: 10px; }
        .demo-btn { background: rgba(0,212,255,0.1); border: 1px solid rgba(0,212,255,0.2); color: #e2e8f0; border-radius: 8px; padding: 6px 12px; font-size: 0.8rem; cursor: pointer; transition: all 0.2s; }
        .demo-btn:hover { background: rgba(0,212,255,0.2); }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-logo">
            <h2><i class="bi bi-lightning-charge-fill"></i> LabSync</h2>
            <p>Smart Lab Resource Reservation System</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="your@email.edu"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="passwordField" class="form-control" placeholder="Enter password" required>
                    <button class="btn" type="button" onclick="togglePassword()" style="background:rgba(255,255,255,0.05);border:1px solid rgba(0,212,255,0.2);color:#00d4ff;border-radius:0 12px 12px 0;">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember" style="color:#94a3b8;font-size:0.9rem;">Remember me</label>
                </div>
                <a href="forgot_password.php" style="color:#00d4ff;font-size:0.9rem;text-decoration:none;">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-gradient w-100 py-3">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>

        <div class="divider">or</div>

        <div class="text-center">
            <p style="color:#94a3b8;font-size:0.9rem;">Don't have an account? 
                <a href="register.php" style="color:#00d4ff;text-decoration:none;font-weight:600;">Register here</a>
            </p>
        </div>

        <div class="demo-accounts">
            <h6><i class="bi bi-info-circle me-1"></i>Demo Accounts (password: password123)</h6>
            <div class="d-flex flex-wrap gap-2">
                <button class="demo-btn" onclick="fillDemo('admin@labsync.edu')">Admin</button>
                <button class="demo-btn" onclick="fillDemo('faculty@labsync.edu')">Faculty</button>
                <button class="demo-btn" onclick="fillDemo('student@labsync.edu')">Student</button>
                <button class="demo-btn" onclick="fillDemo('assistant@labsync.edu')">Assistant</button>
            </div>
        </div>

        <div class="text-center mt-3">
            <a href="index.php" style="color:#64748b;font-size:0.85rem;text-decoration:none;">
                <i class="bi bi-arrow-left me-1"></i>Back to Home
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const field = document.getElementById('passwordField');
            const icon = document.getElementById('eyeIcon');
            if (field.type === 'password') {
                field.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                field.type = 'password';
                icon.className = 'bi bi-eye';
            }
        }
        function fillDemo(email) {
            document.querySelector('input[name="email"]').value = email;
            document.getElementById('passwordField').value = 'password123';
        }
    </script>
</body>
</html>
