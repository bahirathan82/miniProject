<?php
require_once 'includes/auth.php';
requireLogin();

// Route to role-specific dashboard
$role = $_SESSION['user_role'];
$dashboards = [
    'admin' => 'admin/dashboard.php',
    'faculty' => 'faculty/dashboard.php',
    'student' => 'student/dashboard.php',
    'assistant' => 'assistant/dashboard.php',
];

if (isset($dashboards[$role])) {
    header('Location: ' . $dashboards[$role]);
    exit();
}

// Fallback
header('Location: login.php');
exit();
