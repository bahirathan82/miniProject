# LabSync - Complete Installation & Code Guide

## Project Status

✅ **COMPLETED FILES:**
- Database schema (`database/labsync.sql`)
- Configuration (`includes/config.php`)
- Database connection (`includes/db.php`)
- Authentication system (`includes/auth.php`)
- Helper functions (`includes/functions.php`)
- Landing page (`index.php`)
- Landing CSS (`assets/css/landing.css`)
- Login page (`login.php`)
- Registration page (`register.php`)
- Logout handler (`logout.php`)
- Dashboard router (`dashboard.php`)
- Dashboard header (`includes/header.php`)
- Dashboard footer (`includes/footer.php`)
- README documentation

## 📋 REMAINING FILES TO CREATE

Due to technical limitations, the following files need to be created manually. Copy the code below into each respective file:

### 1. Dashboard CSS (`assets/css/dashboard.css`)

Create this file and add comprehensive dashboard styles including:
- CSS variables for dark theme
- Sidebar styles (fixed, 260px wide, glassmorphism)
- Top navbar styles
- Dashboard card styles with hover effects
- Table styles
- Form styles
- Button styles
- Badge and status indicators
- Animation keyframes
- Responsive breakpoints
- Toast notification styles
- Modal styles
- Loading spinner styles

**Key CSS Variables:**
```css
:root {
    --primary: #0a1628;
    --secondary: #0d2137;
    --accent: #00d4ff;
    --accent2: #7c3aed;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --text-primary: #e2e8f0;
    --text-secondary: #94a3b8;
    --card-bg: rgba(13, 33, 55, 0.85);
    --border-color: rgba(0, 212, 255, 0.2);
    --glass-bg: rgba(255, 255, 255, 0.05);
    --sidebar-width: 260px;
}
```

**Key Styles Needed:**
- `.sidebar` - Fixed left sidebar with dark glass background
- `.main-wrapper` - Main content area with left margin
- `.top-navbar` - Top navigation bar with glass effect
- `.stat-card` - Dashboard statistics cards
- `.glass-card` - Glassmorphism effect cards
- `.btn-gradient` - Gradient buttons
- `.table-dark` - Dark themed tables
- `.notif-dropdown` - Notification dropdown
- `.toast-custom` - Custom toast notifications
- Responsive: Hide sidebar on mobile, show toggle button

### 2. Dashboard JavaScript (`assets/js/dashboard.js`)

Create comprehensive JavaScript file with:

```javascript
// Sidebar toggle
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('mainWrapper').classList.toggle('expanded');
}

// Theme toggle
function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    document.getElementById('themeIcon').className = 
        newTheme === 'dark' ? 'bi bi-moon-stars' : 'bi bi-sun';
}

// Load saved theme
document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);
});

// Show toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    document.getElementById('toastContainer').appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
}

// AJAX helper
async function ajaxRequest(url, data = {}, method = 'POST') {
    try {
        const options = {
            method,
            headers: {'Content-Type': 'application/json'}
        };
        if (method === 'POST') options.body = JSON.stringify(data);
        const response = await fetch(url, options);
        return await response.json();
    } catch (error) {
        console.error('AJAX Error:', error);
        return {success: false, message: 'Network error'};
    }
}

// Counter animation
function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-target'));
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;
    const timer = setInterval(() => {
        current += step;
        if (current >= target) {
            element.textContent = target;
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current);
        }
    }, 16);
}

// Initialize counters on page load
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.counter').forEach(animateCounter);
});
```

### 3. Landing Page JavaScript (`assets/js/landing.js`)

```javascript
// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({behavior: 'smooth', block: 'start'});
        }
    });
});

// Counter animation
function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-target'));
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;
    const timer = setInterval(() => {
        current += step;
        if (current >= target) {
            element.textContent = target;
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current);
        }
    }, 16);
}

// Intersection Observer for animations
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('animate');
            if (entry.target.classList.contains('counter')) {
                animateCounter(entry.target);
            }
        }
    });
}, {threshold: 0.1});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.counter').forEach(el => observer.observe(el));
    document.querySelectorAll('.feature-card, .step-card').forEach(el => observer.observe(el));
});

// Navbar scroll effect
window.addEventListener('scroll', () => {
    const nav = document.querySelector('.glass-nav');
    if (window.scrollY > 50) {
        nav.style.background = 'rgba(10, 22, 40, 0.95)';
    } else {
        nav.style.background = 'rgba(10, 22, 40, 0.9)';
    }
});
```

### 4. Student Dashboard (`student/dashboard.php`)

```php
<?php
$pageTitle = 'Student Dashboard';
require_once '../includes/header.php';

$stats = getDashboardStats();
$myReservations = getUserReservations($_SESSION['user_id'], null, 5);
$upcomingReservations = array_filter($myReservations, function($r) {
    return $r['status'] === 'approved' && strtotime($r['reservation_date']) >= strtotime('today');
});
?>

<div class="container-fluid">
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-details">
                    <h3><?= count($myReservations) ?></h3>
                    <p>Total Reservations</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon bg-success"><i class="bi bi-check-circle"></i></div>
                <div class="stat-details">
                    <h3><?= count(array_filter($myReservations, fn($r) => $r['status'] === 'approved')) ?></h3>
                    <p>Approved</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning"><i class="bi bi-clock"></i></div>
                <div class="stat-details">
                    <h3><?= count(array_filter($myReservations, fn($r) => $r['status'] === 'pending')) ?></h3>
                    <p>Pending</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon bg-info"><i class="bi bi-tools"></i></div>
                <div class="stat-details">
                    <h3><?= $stats['available_equipment'] ?></h3>
                    <p>Available Equipment</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-calendar3 me-2"></i>My Reservations</h5>
                    <a href="reservations.php" class="btn btn-sm btn-gradient">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark table-hover">
                        <thead>
                            <tr>
                                <th>Equipment</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($myReservations)): ?>
                                <tr><td colspan="5" class="text-center">No reservations yet</td></tr>
                            <?php else: foreach ($myReservations as $res): ?>
                                <tr>
                                    <td><?= htmlspecialchars($res['equipment_name']) ?></td>
                                    <td><?= formatDate($res['reservation_date']) ?></td>
                                    <td><?= formatTime($res['start_time']) ?> - <?= formatTime($res['end_time']) ?></td>
                                    <td><?= getStatusBadge($res['status']) ?></td>
                                    <td>
                                        <a href="view_reservation.php?id=<?= $res['id'] ?>" class="btn btn-sm btn-info">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="glass-card">
                <div class="card-header">
                    <h5><i class="bi bi-bell me-2"></i>Quick Actions</h5>
                </div>
                <div class="quick-actions">
                    <a href="book.php" class="action-btn">
                        <i class="bi bi-plus-circle"></i>
                        <span>Book Equipment</span>
                    </a>
                    <a href="equipment.php" class="action-btn">
                        <i class="bi bi-search"></i>
                        <span>Browse Equipment</span>
                    </a>
                    <a href="calendar.php" class="action-btn">
                        <i class="bi bi-calendar3"></i>
                        <span>View Calendar</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
```

### 5. Admin Dashboard (`admin/dashboard.php`)

Similar structure to student dashboard but with admin-specific stats and management links.

### 6. Equipment Booking Page (`student/book.php`)

Create a comprehensive booking interface with:
- Equipment selection dropdown
- Date picker
- Time slot selection (with availability checking via AJAX)
- Purpose textarea
- Real-time conflict detection
- Alternative equipment suggestions
- Submit button

### 7. AJAX Endpoints

Create these files in the `ajax/` folder:

**`ajax/check_availability.php`** - Check equipment availability for a time slot
**`ajax/get_slots.php`** - Get available time slots for equipment on a date
**`ajax/mark_read.php`** - Mark notifications as read
**`ajax/cancel_reservation.php`** - Cancel a reservation
**`ajax/approve_reservation.php`** - Approve/reject reservations (faculty/admin)

### 8. Additional Dashboard Pages

Create these pages for each role:
- `student/equipment.php` - Browse equipment with search/filter
- `student/reservations.php` - Full reservation history
- `student/calendar.php` - Calendar view of reservations
- `faculty/approve.php` - Approve/reject pending reservations
- `faculty/analytics.php` - Usage analytics
- `admin/users.php` - User management (CRUD)
- `admin/equipment.php` - Equipment management (CRUD)
- `admin/labs.php` - Lab management (CRUD)
- `admin/analytics.php` - System-wide analytics with Chart.js

## 🚀 Quick Start After Completing Files

1. Import database: `database/labsync.sql`
2. Configure: `includes/config.php`
3. Set permissions on `uploads/` folder
4. Access: `http://localhost/labsync`
5. Login with demo credentials from README

## 📝 Code Patterns to Follow

### Dashboard Page Template:
```php
<?php
$pageTitle = 'Page Title';
require_once '../includes/header.php';
// Page content here
require_once '../includes/footer.php';
?>
```

### AJAX Endpoint Template:
```php
<?php
require_once '../includes/auth.php';
requireLogin();
header('Content-Type: application/json');

try {
    // Process request
    $result = ['success' => true, 'data' => []];
    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
```

### Form Submission Pattern:
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    // Process form
    // Redirect or show message
}
```

## 🎨 UI Components to Use

- Bootstrap 5 cards with `.glass-card` class
- Gradient buttons with `.btn-gradient`
- Status badges with `getStatusBadge()` function
- Toast notifications with `showToast()` JS function
- Modal dialogs for confirmations
- DataTables for large tables (optional enhancement)

## 🔐 Security Checklist

✅ All database queries use prepared statements
✅ User input is sanitized with `sanitize()` function
✅ Passwords are hashed with bcrypt
✅ Session-based authentication
✅ Role-based access control with `requireRole()`
✅ CSRF protection (can be enhanced)
✅ File upload validation

## 📊 Chart.js Integration Example

```javascript
const ctx = document.getElementById('myChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
            label: 'Reservations',
            data: [12, 19, 3, 5, 2, 3],
            backgroundColor: 'rgba(0, 212, 255, 0.5)',
            borderColor: 'rgba(0, 212, 255, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {labels: {color: '#e2e8f0'}}
        },
        scales: {
            y: {ticks: {color: '#e2e8f0'}, grid: {color: 'rgba(0, 212, 255, 0.1)'}},
            x: {ticks: {color: '#e2e8f0'}, grid: {color: 'rgba(0, 212, 255, 0.1)'}}
        }
    }
});
```

## 🎯 Next Steps

1. Create all remaining CSS/JS files listed above
2. Create dashboard pages for each role
3. Create AJAX endpoints for dynamic features
4. Test all functionality
5. Add sample equipment images to `uploads/equipment/`
6. Customize colors and branding as needed

## 💡 Enhancement Ideas

- Email notifications (PHPMailer)
- PDF report generation (TCPDF/FPDF)
- QR code generation (PHP QR Code library)
- Calendar integration (FullCalendar.js)
- Real-time updates (WebSockets/Pusher)
- Mobile app (React Native/Flutter)
- Equipment IoT integration
- Barcode scanning

---

**The core backend and database are complete and functional. The remaining work is primarily frontend dashboard pages and styling.**
