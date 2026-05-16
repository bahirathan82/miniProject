<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $equipmentId = intval($input['equipment_id'] ?? 0);
    $date = $input['date'] ?? '';
    $startTime = $input['start_time'] ?? '';
    $endTime = $input['end_time'] ?? '';
    
    if (!$equipmentId || !$date || !$startTime || !$endTime) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit();
    }
    
    $result = checkAvailability($equipmentId, $date, $startTime, $endTime);
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
