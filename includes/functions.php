<?php
// ============================================================
// General Helper Functions
// ============================================================

require_once 'db.php';

/**
 * Get all labs
 */
function getLabs($status = null) {
    $db = getDB();
    if ($status) {
        $stmt = $db->prepare("SELECT * FROM labs WHERE status = ? ORDER BY name");
        $stmt->execute([$status]);
    } else {
        $stmt = $db->query("SELECT * FROM labs ORDER BY name");
    }
    return $stmt->fetchAll();
}

/**
 * Get all equipment with filters
 */
function getEquipment($filters = []) {
    $db = getDB();
    $where = ['1=1'];
    $params = [];
    
    if (!empty($filters['lab_id'])) {
        $where[] = 'e.lab_id = ?';
        $params[] = $filters['lab_id'];
    }
    if (!empty($filters['category_id'])) {
        $where[] = 'e.category_id = ?';
        $params[] = $filters['category_id'];
    }
    if (!empty($filters['status'])) {
        $where[] = 'e.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['search'])) {
        $where[] = '(e.name LIKE ? OR e.description LIKE ? OR e.model LIKE ?)';
        $params[] = '%' . $filters['search'] . '%';
        $params[] = '%' . $filters['search'] . '%';
        $params[] = '%' . $filters['search'] . '%';
    }
    
    $sql = "SELECT e.*, l.name as lab_name, c.name as category_name, c.icon as category_icon, c.color as category_color
            FROM equipment e
            LEFT JOIN labs l ON e.lab_id = l.id
            LEFT JOIN equipment_categories c ON e.category_id = c.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.name";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Get single equipment by ID
 */
function getEquipmentById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT e.*, l.name as lab_name, c.name as category_name, c.icon as category_icon
                          FROM equipment e
                          LEFT JOIN labs l ON e.lab_id = l.id
                          LEFT JOIN equipment_categories c ON e.category_id = c.id
                          WHERE e.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Check if equipment is available for a given time slot
 */
function checkAvailability($equipmentId, $date, $startTime, $endTime, $excludeReservationId = null) {
    $db = getDB();
    
    // Get equipment quantity
    $stmt = $db->prepare("SELECT available_quantity, quantity FROM equipment WHERE id = ?");
    $stmt->execute([$equipmentId]);
    $equipment = $stmt->fetch();
    
    if (!$equipment || $equipment['available_quantity'] <= 0) {
        return ['available' => false, 'reason' => 'Equipment is not available'];
    }
    
    // Count overlapping reservations
    $sql = "SELECT COUNT(*) FROM reservations 
            WHERE equipment_id = ? 
            AND reservation_date = ? 
            AND status IN ('pending', 'approved')
            AND (
                (start_time < ? AND end_time > ?) OR
                (start_time < ? AND end_time > ?) OR
                (start_time >= ? AND end_time <= ?)
            )";
    $params = [$equipmentId, $date, $endTime, $startTime, $startTime, $startTime, $startTime, $endTime];
    
    if ($excludeReservationId) {
        $sql .= " AND id != ?";
        $params[] = $excludeReservationId;
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $overlappingCount = $stmt->fetchColumn();
    
    $availableSlots = $equipment['available_quantity'] - $overlappingCount;
    
    if ($availableSlots <= 0) {
        return ['available' => false, 'reason' => 'All units are booked for this time slot'];
    }
    
    return ['available' => true, 'slots_remaining' => $availableSlots];
}

/**
 * Get booked slots for equipment on a date
 */
function getBookedSlots($equipmentId, $date) {
    $db = getDB();
    $stmt = $db->prepare("SELECT r.start_time, r.end_time, r.status, u.name as user_name
                          FROM reservations r
                          JOIN users u ON r.user_id = u.id
                          WHERE r.equipment_id = ? AND r.reservation_date = ?
                          AND r.status IN ('pending', 'approved')
                          ORDER BY r.start_time");
    $stmt->execute([$equipmentId, $date]);
    return $stmt->fetchAll();
}

/**
 * Create reservation
 */
function createReservation($data) {
    $db = getDB();
    
    // Check availability
    $availability = checkAvailability(
        $data['equipment_id'],
        $data['reservation_date'],
        $data['start_time'],
        $data['end_time']
    );
    
    if (!$availability['available']) {
        return ['success' => false, 'message' => $availability['reason']];
    }
    
    // Get equipment lab
    $stmt = $db->prepare("SELECT lab_id FROM equipment WHERE id = ?");
    $stmt->execute([$data['equipment_id']]);
    $equipment = $stmt->fetch();
    
    // Generate receipt number
    $receiptNumber = 'RES-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Determine priority based on role
    $priority = 'normal';
    if ($_SESSION['user_role'] === 'faculty') $priority = 'high';
    if ($_SESSION['user_role'] === 'admin') $priority = 'urgent';
    
    // Auto-approve for faculty and admin
    $status = 'pending';
    $approvedBy = null;
    if (in_array($_SESSION['user_role'], ['faculty', 'admin'])) {
        $status = 'approved';
        $approvedBy = $_SESSION['user_id'];
    }
    
    $stmt = $db->prepare("INSERT INTO reservations 
        (user_id, equipment_id, lab_id, reservation_date, start_time, end_time, purpose, status, priority, approved_by, receipt_number)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->execute([
        $_SESSION['user_id'],
        $data['equipment_id'],
        $equipment['lab_id'],
        $data['reservation_date'],
        $data['start_time'],
        $data['end_time'],
        sanitize($data['purpose'] ?? ''),
        $status,
        $priority,
        $approvedBy,
        $receiptNumber
    ]);
    
    $reservationId = $db->lastInsertId();
    
    // Notify faculty/admin about pending reservation
    if ($status === 'pending') {
        $facultyStmt = $db->query("SELECT id FROM users WHERE role IN ('faculty', 'admin') AND status = 'active'");
        $faculty = $facultyStmt->fetchAll();
        foreach ($faculty as $f) {
            createNotification($f['id'], 'New Reservation Request', 
                'A new reservation request has been submitted for approval.', 'info');
        }
    }
    
    // Notify user
    $msg = $status === 'approved' ? 'Your reservation has been automatically approved.' : 'Your reservation is pending approval.';
    createNotification($_SESSION['user_id'], 'Reservation ' . ucfirst($status), $msg, $status === 'approved' ? 'success' : 'info');
    
    logActivity($_SESSION['user_id'], 'reservation_created', "Created reservation $receiptNumber");
    
    return ['success' => true, 'reservation_id' => $reservationId, 'receipt_number' => $receiptNumber, 'status' => $status];
}

/**
 * Get user reservations
 */
function getUserReservations($userId, $status = null, $limit = null) {
    $db = getDB();
    $where = 'r.user_id = ?';
    $params = [$userId];
    
    if ($status) {
        $where .= ' AND r.status = ?';
        $params[] = $status;
    }
    
    $limitClause = $limit ? "LIMIT $limit" : '';
    
    $stmt = $db->prepare("SELECT r.*, e.name as equipment_name, e.image as equipment_image,
                          l.name as lab_name, u.name as approved_by_name
                          FROM reservations r
                          JOIN equipment e ON r.equipment_id = e.id
                          JOIN labs l ON r.lab_id = l.id
                          LEFT JOIN users u ON r.approved_by = u.id
                          WHERE $where
                          ORDER BY r.created_at DESC $limitClause");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Get all reservations (admin/faculty)
 */
function getAllReservations($filters = [], $limit = null) {
    $db = getDB();
    $where = ['1=1'];
    $params = [];
    
    if (!empty($filters['status'])) {
        $where[] = 'r.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['date'])) {
        $where[] = 'r.reservation_date = ?';
        $params[] = $filters['date'];
    }
    if (!empty($filters['lab_id'])) {
        $where[] = 'r.lab_id = ?';
        $params[] = $filters['lab_id'];
    }
    
    $limitClause = $limit ? "LIMIT $limit" : '';
    
    $stmt = $db->prepare("SELECT r.*, e.name as equipment_name, l.name as lab_name,
                          u.name as user_name, u.role as user_role, u.student_id,
                          a.name as approved_by_name
                          FROM reservations r
                          JOIN equipment e ON r.equipment_id = e.id
                          JOIN labs l ON r.lab_id = l.id
                          JOIN users u ON r.user_id = u.id
                          LEFT JOIN users a ON r.approved_by = a.id
                          WHERE " . implode(' AND ', $where) . "
                          ORDER BY r.created_at DESC $limitClause");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Approve or reject reservation
 */
function updateReservationStatus($reservationId, $status, $reason = '') {
    $db = getDB();
    
    $stmt = $db->prepare("UPDATE reservations SET status = ?, approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE id = ?");
    $stmt->execute([$status, $_SESSION['user_id'], $reason, $reservationId]);
    
    // Get reservation details for notification
    $res = $db->prepare("SELECT r.*, u.id as uid, e.name as ename FROM reservations r JOIN users u ON r.user_id = u.id JOIN equipment e ON r.equipment_id = e.id WHERE r.id = ?");
    $res->execute([$reservationId]);
    $reservation = $res->fetch();
    
    if ($reservation) {
        $type = $status === 'approved' ? 'success' : 'danger';
        $msg = "Your reservation for {$reservation['ename']} has been $status.";
        if ($status === 'rejected' && $reason) $msg .= " Reason: $reason";
        createNotification($reservation['uid'], 'Reservation ' . ucfirst($status), $msg, $type);
        logActivity($_SESSION['user_id'], "reservation_$status", "Reservation #{$reservationId} $status");
    }
    
    return ['success' => true];
}

/**
 * Get dashboard statistics
 */
function getDashboardStats() {
    $db = getDB();
    
    $stats = [];
    $stats['total_equipment'] = $db->query("SELECT COUNT(*) FROM equipment")->fetchColumn();
    $stats['available_equipment'] = $db->query("SELECT COUNT(*) FROM equipment WHERE status = 'available'")->fetchColumn();
    $stats['total_labs'] = $db->query("SELECT COUNT(*) FROM labs WHERE status = 'active'")->fetchColumn();
    $stats['total_users'] = $db->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
    $stats['total_reservations'] = $db->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
    $stats['pending_reservations'] = $db->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
    $stats['today_reservations'] = $db->query("SELECT COUNT(*) FROM reservations WHERE reservation_date = CURDATE()")->fetchColumn();
    $stats['maintenance_count'] = $db->query("SELECT COUNT(*) FROM equipment WHERE status = 'maintenance'")->fetchColumn();
    
    return $stats;
}

/**
 * Get equipment categories
 */
function getCategories() {
    $db = getDB();
    return $db->query("SELECT * FROM equipment_categories ORDER BY name")->fetchAll();
}

/**
 * Format time for display
 */
function formatTime($time) {
    return date('h:i A', strtotime($time));
}

/**
 * Format date for display
 */
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning text-dark">Pending</span>',
        'approved' => '<span class="badge bg-success">Approved</span>',
        'rejected' => '<span class="badge bg-danger">Rejected</span>',
        'cancelled' => '<span class="badge bg-secondary">Cancelled</span>',
        'completed' => '<span class="badge bg-info">Completed</span>',
        'available' => '<span class="badge bg-success">Available</span>',
        'in_use' => '<span class="badge bg-primary">In Use</span>',
        'maintenance' => '<span class="badge bg-warning text-dark">Maintenance</span>',
        'retired' => '<span class="badge bg-secondary">Retired</span>',
    ];
    return $badges[$status] ?? "<span class='badge bg-secondary'>$status</span>";
}

/**
 * Generate QR code data URL (simple text-based)
 */
function generateQRData($receiptNumber) {
    return APP_URL . '/verify.php?receipt=' . $receiptNumber;
}

/**
 * Get monthly reservation data for charts
 */
function getMonthlyReservationData() {
    $db = getDB();
    $stmt = $db->query("SELECT MONTH(reservation_date) as month, COUNT(*) as count 
                        FROM reservations 
                        WHERE YEAR(reservation_date) = YEAR(CURDATE())
                        GROUP BY MONTH(reservation_date)
                        ORDER BY month");
    $data = array_fill(1, 12, 0);
    foreach ($stmt->fetchAll() as $row) {
        $data[$row['month']] = (int)$row['count'];
    }
    return array_values($data);
}

/**
 * Get top equipment by usage
 */
function getTopEquipment($limit = 5) {
    $db = getDB();
    $stmt = $db->prepare("SELECT e.name, COUNT(r.id) as reservation_count
                          FROM equipment e
                          LEFT JOIN reservations r ON e.id = r.equipment_id
                          GROUP BY e.id, e.name
                          ORDER BY reservation_count DESC
                          LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * Check if equipment needs maintenance (used > 200 times)
 */
function needsMaintenance($equipment) {
    return $equipment['usage_count'] > 200 || 
           ($equipment['maintenance_due'] && strtotime($equipment['maintenance_due']) < time());
}

/**
 * Suggest alternative equipment
 */
function suggestAlternatives($equipmentId, $date, $startTime, $endTime) {
    $db = getDB();
    $stmt = $db->prepare("SELECT category_id FROM equipment WHERE id = ?");
    $stmt->execute([$equipmentId]);
    $eq = $stmt->fetch();
    
    if (!$eq) return [];
    
    $stmt = $db->prepare("SELECT e.*, l.name as lab_name FROM equipment e 
                          JOIN labs l ON e.lab_id = l.id
                          WHERE e.category_id = ? AND e.id != ? AND e.status = 'available'
                          LIMIT 3");
    $stmt->execute([$eq['category_id'], $equipmentId]);
    $alternatives = $stmt->fetchAll();
    
    $available = [];
    foreach ($alternatives as $alt) {
        $check = checkAvailability($alt['id'], $date, $startTime, $endTime);
        if ($check['available']) {
            $available[] = $alt;
        }
    }
    
    return $available;
}
