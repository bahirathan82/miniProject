<?php
$pageTitle = 'Analytics';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['faculty', 'admin']);

// Reuse admin analytics
require_once '../admin/analytics.php';
