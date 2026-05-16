<?php
$pageTitle = 'Reservation Calendar';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$myReservations = getUserReservations($_SESSION['user_id']);
$events = [];
foreach ($myReservations as $res) {
    $color = match($res['status']) {
        'approved' => '#10b981',
        'pending' => '#f59e0b',
        'rejected' => '#ef4444',
        'cancelled' => '#94a3b8',
        default => '#00d4ff'
    };
    $events[] = [
        'title' => $res['equipment_name'],
        'start' => $res['reservation_date'] . 'T' . $res['start_time'],
        'end' => $res['reservation_date'] . 'T' . $res['end_time'],
        'color' => $color,
        'url' => 'view_reservation.php?id=' . $res['id'],
        'extendedProps' => ['status' => $res['status'], 'lab' => $res['lab_name']]
    ];
}
?>

<div class="container-fluid">
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h2>Reservation Calendar</h2>
            <p>Visual overview of all your reservations.</p>
        </div>
        <a href="book.php" class="btn btn-gradient">
            <i class="bi bi-plus-circle me-2"></i>New Reservation
        </a>
    </div>

    <!-- Legend -->
    <div class="d-flex gap-3 mb-4 flex-wrap">
        <span class="d-flex align-items-center gap-2">
            <span style="width:14px;height:14px;background:#10b981;border-radius:3px;display:inline-block;"></span>
            <small>Approved</small>
        </span>
        <span class="d-flex align-items-center gap-2">
            <span style="width:14px;height:14px;background:#f59e0b;border-radius:3px;display:inline-block;"></span>
            <small>Pending</small>
        </span>
        <span class="d-flex align-items-center gap-2">
            <span style="width:14px;height:14px;background:#ef4444;border-radius:3px;display:inline-block;"></span>
            <small>Rejected</small>
        </span>
        <span class="d-flex align-items-center gap-2">
            <span style="width:14px;height:14px;background:#94a3b8;border-radius:3px;display:inline-block;"></span>
            <small>Cancelled</small>
        </span>
    </div>

    <div class="glass-card">
        <div class="card-body">
            <div id="calendar"></div>
        </div>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
<style>
    .fc { color: var(--text-primary); }
    .fc-toolbar-title { font-size: 1.2rem !important; font-weight: 700; }
    .fc-button { background: var(--glass-bg) !important; border: 1px solid var(--border-color) !important; color: var(--text-primary) !important; }
    .fc-button:hover { background: rgba(0,212,255,0.1) !important; border-color: var(--accent) !important; }
    .fc-button-active { background: rgba(0,212,255,0.2) !important; border-color: var(--accent) !important; }
    .fc-daygrid-day { background: transparent; }
    .fc-daygrid-day:hover { background: rgba(0,212,255,0.03); }
    .fc-col-header-cell { background: rgba(0,212,255,0.05); }
    .fc-scrollgrid { border-color: var(--border-color) !important; }
    .fc-scrollgrid td, .fc-scrollgrid th { border-color: var(--border-color) !important; }
    .fc-day-today { background: rgba(0,212,255,0.05) !important; }
    .fc-event { border-radius: 6px; border: none; padding: 2px 6px; font-size: 0.8rem; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: <?= json_encode($events) ?>,
        eventClick: function(info) {
            if (info.event.url) {
                window.location.href = info.event.url;
                info.jsEvent.preventDefault();
            }
        },
        eventDidMount: function(info) {
            const tooltip = new bootstrap.Tooltip(info.el, {
                title: `${info.event.title} - ${info.event.extendedProps.status}`,
                placement: 'top',
                trigger: 'hover'
            });
        }
    });
    calendar.render();
});
</script>

<?php require_once '../includes/footer.php'; ?>
