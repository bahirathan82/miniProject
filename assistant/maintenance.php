<?php
$pageTitle = 'Maintenance';
require_once '../includes/header.php';
require_once '../includes/functions.php';
requireRole(['assistant', 'admin']);

// Reuse admin maintenance page logic
require_once '../admin/maintenance.php';
