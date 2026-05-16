<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Invalid reservation ID']);
        exit();
    }
    
    $db = getDB();
    
    // Verify ownership (students can only cancel their own)
    if ($_SESSION['user_role'] === 'student') {
        $stmt = $db->prepare("SELECT id, status FROM reservations WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
    } else {
        $stmt = $db->prepare("SELECT id, status FROM reservations WHERE id = ?");
        $stmt->execute([$id]);
    }
    
    $reservation = $stmt->fetch();
    
    if (!$reservation) {
        echo json_encode(['success' => false, 'message' => 'Reservation not found']);
        exit();
    }
    
    if (!in_array($reservation['status'], ['pending', 'approved'])) {
        echo json_encode(['success' => false, 'message' => 'Cannot cancel this reservation']);
        exit();
    }
    
    $db->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?")->execute([$id]);
    
    logActivity($_SESSION['user_id'], 'reservation_cancelled', "Cancelled reservation #$id");
    
    echo json_encode(['success' => true, 'message' => 'Reservation cancelled successfully']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
