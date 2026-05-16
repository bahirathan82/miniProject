<?php
/**
 * LabSync – Password Fix Script
 * Run this ONCE if you already imported the database and can't log in.
 * Access: http://localhost/labsync/fix_passwords.php
 * DELETE this file after running it.
 */

require_once 'includes/db.php';

$newHash = password_hash('password123', PASSWORD_BCRYPT);

try {
    $db = getDB();

    // Update all demo user passwords to 'password123'
    $emails = [
        'admin@labsync.edu',
        'faculty@labsync.edu',
        'student@labsync.edu',
        'assistant@labsync.edu',
        'emma@labsync.edu',
        'david@labsync.edu',
        'ryan@labsync.edu',
    ];

    $stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
    $updated = 0;
    foreach ($emails as $email) {
        $stmt->execute([$newHash, $email]);
        $updated += $stmt->rowCount();
    }

    // Verify it works
    $check = $db->prepare("SELECT email, password FROM users WHERE email = 'admin@labsync.edu'");
    $check->execute();
    $user = $check->fetch();
    $verified = $user && password_verify('password123', $user['password']);

    echo '<!DOCTYPE html><html><head>
    <title>LabSync – Password Fix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{background:#0a1628;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;}</style>
    </head><body><div class="text-center p-5">';

    if ($verified) {
        echo '<div class="alert alert-success" style="max-width:500px;">
            <h4>✅ Passwords Fixed Successfully!</h4>
            <p>Updated <strong>' . $updated . '</strong> user accounts.</p>
            <p>All accounts now use password: <code>password123</code></p>
            <hr>
            <p><strong>Demo Login Credentials:</strong></p>
            <table class="table table-sm text-start">
                <tr><td>Admin</td><td><code>admin@labsync.edu</code></td></tr>
                <tr><td>Faculty</td><td><code>faculty@labsync.edu</code></td></tr>
                <tr><td>Student</td><td><code>student@labsync.edu</code></td></tr>
                <tr><td>Assistant</td><td><code>assistant@labsync.edu</code></td></tr>
            </table>
            <p class="text-warning">⚠️ Please delete this file after use!</p>
            <a href="login.php" class="btn btn-success">Go to Login</a>
        </div>';
    } else {
        echo '<div class="alert alert-danger" style="max-width:500px;">
            <h4>❌ Fix Failed</h4>
            <p>Could not verify the password update. Check your database connection.</p>
        </div>';
    }

    echo '</div></body></html>';

} catch (Exception $e) {
    echo '<div style="color:red;padding:20px;">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
