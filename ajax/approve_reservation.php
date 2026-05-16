<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(['admin', 'faculty']);

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    $status = $input['status'] ?? '';
    $reason = $input['reason'] ?? '';
    
    if (!$id || !in_array($status, ['approved', 'rejected'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit();
    }
    
    $result = updateReservationStatus($id, $status, $reason);
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
