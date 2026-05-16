<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // In a real app, send email with reset link
            // For demo, just show success message
            $message = 'If this email exists in our system, you will receive a password reset link shortly. For demo purposes, please use the default password: password123';
        } else {
            $message = 'If this email exists in our system, you will receive a password reset link shortly.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password – LabSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/landing.css">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .auth-card {
            background: rgba(13,33,55,0.9);
            border: 1px solid rgba(0,212,255,0.2);
            border-radius: 24px;
            padding: 50px 40px;
            width: 100%;
            max-width: 440px;
            backdrop-filter: blur(20px);
        }
        .form-control {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(0,212,255,0.2);
            color: #e2e8f0;
            border-radius: 12px;
            padding: 14px 18px;
        }
        .form-control:focus {
            background: rgba(0,212,255,0.05);
            border-color: #00d4ff;
            box-shadow: 0 0 0 3px rgba(0,212,255,0.1);
            color: #e2e8f0;
        }
        .form-control::placeholder { color: #64748b; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="text-center mb-4">
            <h2 style="color:#00d4ff;font-weight:800;"><i class="bi bi-lightning-charge-fill"></i> LabSync</h2>
            <h5 style="color:#e2e8f0;">Reset Password</h5>
            <p style="color:#94a3b8;font-size:0.9rem;">Enter your email to receive a reset link</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-4">
                <label style="color:#94a3b8;font-size:0.9rem;" class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="your@email.edu" required>
            </div>
            <button type="submit" class="btn btn-gradient w-100 py-3">
                <i class="bi bi-envelope me-2"></i>Send Reset Link
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="login.php" style="color:#00d4ff;text-decoration:none;font-size:0.9rem;">
                <i class="bi bi-arrow-left me-1"></i>Back to Login
            </a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
