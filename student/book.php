<?php
$pageTitle = 'Book Equipment';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$equipment = getEquipment(['status' => 'available']);
$labs = getLabs('active');
$categories = getCategories();
$selectedEquipmentId = $_GET['equipment_id'] ?? '';
$selectedEquipment = $selectedEquipmentId ? getEquipmentById($selectedEquipmentId) : null;

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'equipment_id' => $_POST['equipment_id'] ?? '',
        'reservation_date' => $_POST['reservation_date'] ?? '',
        'start_time' => $_POST['start_time'] ?? '',
        'end_time' => $_POST['end_time'] ?? '',
        'purpose' => $_POST['purpose'] ?? '',
    ];
    
    if (empty($data['equipment_id']) || empty($data['reservation_date']) || empty($data['start_time']) || empty($data['end_time'])) {
        $error = 'Please fill in all required fields.';
    } elseif (strtotime($data['reservation_date']) < strtotime('today')) {
        $error = 'Reservation date cannot be in the past.';
    } elseif (strtotime($data['start_time']) >= strtotime($data['end_time'])) {
        $error = 'End time must be after start time.';
    } else {
        $result = createReservation($data);
        if ($result['success']) {
            $success = "Reservation created successfully! Receipt: <strong>{$result['receipt_number']}</strong>. Status: " . ucfirst($result['status']);
        } else {
            $error = $result['message'];
            // Get alternatives
            $alternatives = suggestAlternatives($data['equipment_id'], $data['reservation_date'], $data['start_time'], $data['end_time']);
        }
    }
}
?>

<div class="container-fluid">
    <div class="page-header">
        <h2>Book Equipment</h2>
        <p>Reserve lab equipment for your research and experiments.</p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i><?= $success ?>
            <a href="reservations.php" class="alert-link ms-2">View Reservations</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php if (!empty($alternatives)): ?>
            <div class="glass-card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-lightbulb me-2 text-warning"></i>Alternative Equipment Available</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach ($alternatives as $alt): ?>
                            <div class="col-md-4">
                                <div class="equipment-card">
                                    <div class="equipment-body">
                                        <h5><?= htmlspecialchars($alt['name']) ?></h5>
                                        <p class="text-secondary small"><?= htmlspecialchars($alt['lab_name']) ?></p>
                                        <a href="book.php?equipment_id=<?= $alt['id'] ?>" class="btn btn-gradient btn-sm w-100">
                                            Book This Instead
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-calendar-plus me-2 text-info"></i>Reservation Details</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="bookingForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Select Equipment *</label>
                                <select name="equipment_id" id="equipmentSelect" class="form-select" required onchange="loadEquipmentInfo(this.value)">
                                    <option value="">-- Choose Equipment --</option>
                                    <?php foreach ($equipment as $eq): ?>
                                        <option value="<?= $eq['id'] ?>"
                                                data-lab="<?= htmlspecialchars($eq['lab_name']) ?>"
                                                data-qty="<?= $eq['available_quantity'] ?>"
                                                <?= ($selectedEquipmentId == $eq['id'] || ($_POST['equipment_id'] ?? '') == $eq['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($eq['name']) ?> (<?= htmlspecialchars($eq['lab_name']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Reservation Date *</label>
                                <input type="date" name="reservation_date" id="reservationDate" class="form-control"
                                       min="<?= date('Y-m-d') ?>"
                                       value="<?= htmlspecialchars($_POST['reservation_date'] ?? date('Y-m-d')) ?>"
                                       required onchange="checkAvailability()">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Start Time *</label>
                                <select name="start_time" id="startTime" class="form-select" required onchange="checkAvailability()">
                                    <option value="">-- Select Start Time --</option>
                                    <option value="08:00">8:00 AM</option>
                                    <option value="09:00">9:00 AM</option>
                                    <option value="10:00">10:00 AM</option>
                                    <option value="11:00">11:00 AM</option>
                                    <option value="12:00">12:00 PM</option>
                                    <option value="13:00">1:00 PM</option>
                                    <option value="14:00">2:00 PM</option>
                                    <option value="15:00">3:00 PM</option>
                                    <option value="16:00">4:00 PM</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">End Time *</label>
                                <select name="end_time" id="endTime" class="form-select" required onchange="checkAvailability()">
                                    <option value="">-- Select End Time --</option>
                                    <option value="09:00">9:00 AM</option>
                                    <option value="10:00">10:00 AM</option>
                                    <option value="11:00">11:00 AM</option>
                                    <option value="12:00">12:00 PM</option>
                                    <option value="13:00">1:00 PM</option>
                                    <option value="14:00">2:00 PM</option>
                                    <option value="15:00">3:00 PM</option>
                                    <option value="16:00">4:00 PM</option>
                                    <option value="17:00">5:00 PM</option>
                                    <option value="18:00">6:00 PM</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Purpose / Description</label>
                                <textarea name="purpose" class="form-control" rows="3"
                                          placeholder="Describe the purpose of your reservation..."><?= htmlspecialchars($_POST['purpose'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- Availability Status -->
                        <div id="availabilityStatus" class="mt-3" style="display:none;"></div>

                        <!-- Booked Slots -->
                        <div id="bookedSlots" class="mt-3" style="display:none;">
                            <h6 class="text-secondary mb-2">Booked Slots for Selected Date:</h6>
                            <div id="slotsContainer"></div>
                        </div>

                        <div class="mt-4 d-flex gap-3">
                            <button type="submit" class="btn btn-gradient px-5" id="submitBtn">
                                <i class="bi bi-calendar-check me-2"></i>Confirm Reservation
                            </button>
                            <a href="equipment.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Equipment Info Panel -->
        <div class="col-lg-4">
            <div class="glass-card" id="equipmentInfoPanel">
                <div class="card-header">
                    <h5><i class="bi bi-info-circle me-2 text-info"></i>Equipment Info</h5>
                </div>
                <div class="card-body" id="equipmentInfoBody">
                    <div class="empty-state py-3">
                        <i class="bi bi-tools"></i>
                        <p>Select equipment to see details</p>
                    </div>
                </div>
            </div>

            <!-- Booking Tips -->
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-lightbulb me-2 text-warning"></i>Booking Tips</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled" style="font-size:0.9rem;color:var(--text-secondary);">
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Book at least 24 hours in advance</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Faculty reservations are auto-approved</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Cancel at least 2 hours before</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Bring your QR code for check-in</li>
                        <li><i class="bi bi-check-circle text-success me-2"></i>Report any equipment issues immediately</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function loadEquipmentInfo(id) {
    if (!id) {
        document.getElementById('equipmentInfoBody').innerHTML = '<div class="empty-state py-3"><i class="bi bi-tools"></i><p>Select equipment to see details</p></div>';
        return;
    }
    
    fetch('../ajax/get_equipment_info.php?id=' + id)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const eq = data.equipment;
                document.getElementById('equipmentInfoBody').innerHTML = `
                    <div class="text-center mb-3">
                        <div style="width:80px;height:80px;background:linear-gradient(135deg,rgba(0,212,255,0.1),rgba(124,58,237,0.1));border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto;font-size:2rem;color:var(--accent);">
                            <i class="bi bi-tools"></i>
                        </div>
                    </div>
                    <h5 class="text-center mb-3">${eq.name}</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Lab</span>
                        <strong>${eq.lab_name}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Category</span>
                        <strong>${eq.category_name || 'General'}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Available</span>
                        <strong class="text-success">${eq.available_quantity}/${eq.quantity}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Status</span>
                        <span class="badge bg-success">${eq.status}</span>
                    </div>
                    ${eq.description ? `<p class="text-secondary small mt-3">${eq.description}</p>` : ''}
                `;
            }
        });
    
    checkAvailability();
}

function checkAvailability() {
    const equipmentId = document.getElementById('equipmentSelect').value;
    const date = document.getElementById('reservationDate').value;
    const startTime = document.getElementById('startTime').value;
    const endTime = document.getElementById('endTime').value;
    
    if (!equipmentId || !date) return;
    
    // Load booked slots
    fetch(`../ajax/get_slots.php?equipment_id=${equipmentId}&date=${date}`)
        .then(r => r.json())
        .then(data => {
            const container = document.getElementById('slotsContainer');
            const panel = document.getElementById('bookedSlots');
            
            if (data.slots && data.slots.length > 0) {
                panel.style.display = 'block';
                container.innerHTML = data.slots.map(slot => `
                    <div class="d-flex justify-content-between align-items-center mb-2 p-2" 
                         style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);border-radius:8px;">
                        <span style="font-size:0.85rem;">${slot.start_time} – ${slot.end_time}</span>
                        <span class="badge bg-danger">Booked</span>
                    </div>
                `).join('');
            } else {
                panel.style.display = 'none';
            }
        });
    
    // Check specific slot availability
    if (startTime && endTime) {
        fetch('../ajax/check_availability.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({equipment_id: equipmentId, date, start_time: startTime, end_time: endTime})
        })
        .then(r => r.json())
        .then(data => {
            const status = document.getElementById('availabilityStatus');
            status.style.display = 'block';
            if (data.available) {
                status.innerHTML = `<div class="alert alert-success py-2"><i class="bi bi-check-circle me-2"></i>Time slot is available! ${data.slots_remaining} unit(s) remaining.</div>`;
                document.getElementById('submitBtn').disabled = false;
            } else {
                status.innerHTML = `<div class="alert alert-danger py-2"><i class="bi bi-x-circle me-2"></i>${data.reason || 'Time slot is not available.'}</div>`;
                document.getElementById('submitBtn').disabled = true;
            }
        });
    }
}

// Auto-load if equipment pre-selected
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('equipmentSelect');
    if (sel.value) loadEquipmentInfo(sel.value);
});
</script>

<?php require_once '../includes/footer.php'; ?>
