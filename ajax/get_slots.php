<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

try {
    $equipmentId = intval($_GET['equipment_id'] ?? 0);
    $date = $_GET['date'] ?? '';
    
    if (!$equipmentId || !$date) {
        echo json_encode(['success' => false, 'slots' => []]);
        exit();
    }
    
    $slots = getBookedSlots($equipmentId, $date);
    
    $formattedSlots = array_map(function($slot) {
        return [
            'start_time' => formatTime($slot['start_time']),
            'end_time' => formatTime($slot['end_time']),
            'status' => $slot['status'],
            'user' => $slot['user_name']
        ];
    }, $slots);
    
    echo json_encode(['success' => true, 'slots' => $formattedSlots]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
