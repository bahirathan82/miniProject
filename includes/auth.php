<?php
// ============================================================
// Authentication Helper Functions
// ============================================================

require_once 'db.php';

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require login - redirect if not authenticated
 */
function requireLogin($redirect = '../login.php') {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit();
    }
}

/**
 * Require specific role
 */
function requireRole($roles, $redirect = '../dashboard.php') {
    requireLogin();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array($_SESSION['user_role'], $roles)) {
        header("Location: $redirect");
        exit();
    }
}

/**
 * Get current user data
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Login user
 */
function loginUser($email, $password, $remember = false) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_avatar'] = $user['avatar'];
    
    // Update last login
    $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
    
    // Remember me cookie
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
        setcookie('remember_token', $token, time() + (REMEMBER_ME_DAYS * 86400), '/', '', false, true);
    }
    
    // Log activity
    logActivity($user['id'], 'login', 'User logged in');
    
    return ['success' => true, 'role' => $user['role'], 'user' => $user];
}

/**
 * Register new user
 */
function registerUser($data) {
    $db = getDB();
    
    // Check if email exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Email already registered.'];
    }
    
    $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
    
    $stmt = $db->prepare("INSERT INTO users (name, email, password, role, department, student_id, phone) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        sanitize($data['name']),
        sanitize($data['email']),
        $hashedPassword,
        $data['role'] ?? 'student',
        sanitize($data['department'] ?? ''),
        sanitize($data['student_id'] ?? ''),
        sanitize($data['phone'] ?? '')
    ]);
    
    $userId = $db->lastInsertId();
    logActivity($userId, 'register', 'New user registered');
    
    return ['success' => true, 'user_id' => $userId];
}

/**
 * Logout user
 */
function logoutUser() {
    if (isLoggedIn()) {
        logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    }
    
    // Clear remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        $db = getDB();
        $db->prepare("UPDATE users SET remember_token = NULL WHERE remember_token = ?")->execute([$_COOKIE['remember_token']]);
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

/**
 * Check remember me token
 */
function checkRememberMe() {
    if (!isLoggedIn() && isset($_COOKIE['remember_token'])) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE remember_token = ? AND status = 'active'");
        $stmt->execute([$_COOKIE['remember_token']]);
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_avatar'] = $user['avatar'];
        }
    }
}

/**
 * Log user activity
 */
function logActivity($userId, $action, $description = '') {
    try {
        $db = getDB();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $description, $ip, $ua]);
    } catch (Exception $e) {
        // Silently fail for logging
    }
}

/**
 * Sanitize input
 */
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

/**
 * Create notification
 */
function createNotification($userId, $title, $message, $type = 'info', $link = '') {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

/**
 * Get role dashboard URL
 */
function getRoleDashboard($role) {
    $dashboards = [
        'admin' => 'admin/dashboard.php',
        'faculty' => 'faculty/dashboard.php',
        'student' => 'student/dashboard.php',
        'assistant' => 'assistant/dashboard.php',
    ];
    return $dashboards[$role] ?? 'dashboard.php';
}

// Auto-check remember me on every page load
checkRememberMe();
