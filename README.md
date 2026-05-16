# LabSync – Smart Lab Resource Reservation System

## 🚀 Project Overview

LabSync is a complete full-stack AI-powered web application for managing laboratory equipment reservations in educational institutions. Built with PHP, MySQL, Bootstrap 5, and modern web technologies.

## ✨ Features

- **Smart Booking System** - Real-time availability checking with conflict detection
- **Role-Based Access** - Student, Faculty, Lab Assistant, and Admin roles
- **Analytics Dashboard** - Comprehensive usage statistics and reports
- **QR Code Verification** - Generate QR codes for reservations
- **Notification System** - Real-time alerts and reminders
- **Maintenance Tracking** - Equipment maintenance scheduling and prediction
- **Responsive Design** - Works on desktop, tablet, and mobile
- **Dark/Light Mode** - Theme toggle functionality
- **Priority Booking** - Faculty gets higher priority than students

## 🛠️ Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 8
- **Database**: MySQL 5.7+
- **Charts**: Chart.js
- **Icons**: Bootstrap Icons
- **Server**: XAMPP Compatible

## 📋 Prerequisites

- XAMPP (or any PHP 8+ and MySQL 5.7+ environment)
- Web browser (Chrome, Firefox, Edge, Safari)
- Text editor (VS Code, Sublime, etc.)

## 🔧 Installation Instructions

### Step 1: Install XAMPP
1. Download XAMPP from https://www.apachefriends.org/
2. Install XAMPP and start Apache and MySQL services

### Step 2: Setup Database
1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Create a new database named `labsync`
3. Import the SQL file: `database/labsync.sql`
4. Or run the SQL file directly in phpMyAdmin SQL tab

### Step 3: Configure Application
1. Copy the `labsync` folder to `C:\xampp\htdocs\`
2. Open `includes/config.php` and verify database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'labsync');
   ```

### Step 4: Set Permissions
1. Ensure `uploads/equipment/` folder has write permissions
2. On Windows, right-click folder → Properties → Security → Edit → Allow Full Control

### Step 5: Access Application
1. Open browser and navigate to: http://localhost/labsync
2. You should see the landing page

## 👤 Default Login Credentials

### Admin
- Email: `admin@labsync.edu`
- Password: `password123`

### Faculty
- Email: `faculty@labsync.edu`
- Password: `password123`

### Student
- Email: `student@labsync.edu`
- Password: `password123`

### Lab Assistant
- Email: `assistant@labsync.edu`
- Password: `password123`

## 📁 Project Structure

```
labsync/
├── admin/              # Admin dashboard and management
├── faculty/            # Faculty dashboard
├── student/            # Student dashboard
├── assistant/          # Lab assistant dashboard
├── assets/
│   ├── css/           # Stylesheets
│   ├── js/            # JavaScript files
│   ├── images/        # Images
│   └── icons/         # Icons
├── database/          # SQL schema and migrations
├── includes/          # PHP includes (config, auth, functions)
├── uploads/           # User uploaded files
├── ajax/              # AJAX endpoints
├── api/               # API endpoints
├── index.php          # Landing page
├── login.php          # Login page
├── register.php       # Registration page
└── dashboard.php      # Main dashboard router
```

## 🎨 UI/UX Features

- **Modern Dark Theme** - Dark blue + cyan color palette
- **Glassmorphism Effects** - Frosted glass UI elements
- **Smooth Animations** - CSS transitions and keyframe animations
- **Gradient Buttons** - Eye-catching call-to-action buttons
- **Responsive Sidebar** - Collapsible navigation
- **Interactive Cards** - Hover effects and shadows
- **Loading States** - Spinners and skeleton screens
- **Toast Notifications** - Non-intrusive alerts

## 🔐 Security Features

- Password hashing with bcrypt
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- CSRF protection with session tokens
- Role-based access control
- Session management with timeout
- Remember me functionality with secure tokens

## 📊 Database Schema

### Main Tables
- `users` - User accounts and authentication
- `labs` - Laboratory information
- `equipment` - Equipment inventory
- `equipment_categories` - Equipment categorization
- `reservations` - Booking records
- `notifications` - User notifications
- `maintenance_logs` - Equipment maintenance tracking
- `activity_logs` - User activity audit trail
- `time_slots` - Predefined time slots

## 🚀 Key Functionalities

### For Students
- Browse available equipment
- Search and filter equipment
- Reserve equipment with time slots
- View booking history
- Receive notifications
- Cancel reservations
- Download QR codes

### For Faculty
- All student features
- Approve/reject reservations
- Priority booking access
- View usage statistics
- Request maintenance
- Track student reservations

### For Lab Assistants
- Manage equipment availability
- Update equipment status
- Handle maintenance requests
- Verify QR codes
- Monitor lab usage

### For Administrators
- Full system access
- User management (CRUD)
- Equipment management (CRUD)
- Lab management (CRUD)
- View analytics and reports
- System configuration
- Activity monitoring

## 📈 Analytics Features

- Total equipment count
- Active reservations
- Monthly booking trends (Chart.js)
- Most used equipment
- Peak booking hours
- Lab utilization rates
- User activity reports
- Equipment maintenance predictions

## 🔔 Notification System

Automated notifications for:
- Reservation approved/rejected
- Upcoming reservation reminders
- Equipment availability alerts
- Maintenance schedules
- Conflict warnings

## 🎯 Smart Features

1. **Conflict Detection** - Prevents overlapping bookings
2. **Auto-Approval** - Faculty/admin get instant approval
3. **Alternative Suggestions** - Suggests similar equipment when unavailable
4. **Maintenance Prediction** - Warns when equipment needs servicing
5. **Priority System** - Faculty bookings prioritized over students
6. **Real-time Updates** - AJAX-powered live availability
7. **QR Verification** - Scan QR codes for check-in
8. **Activity Timeline** - Visual booking history

## 🧪 Testing Instructions

### Test Reservation Flow
1. Login as student
2. Navigate to "Reserve Equipment"
3. Select equipment and date
4. Choose available time slot
5. Submit reservation
6. Check notifications

### Test Approval Flow
1. Login as faculty/admin
2. View pending reservations
3. Approve or reject
4. Student receives notification

### Test Conflict Detection
1. Create a reservation
2. Try to book same equipment at overlapping time
3. System should prevent and show error

## 🐛 Troubleshooting

### Database Connection Error
- Check MySQL service is running in XAMPP
- Verify database credentials in `includes/config.php`
- Ensure `labsync` database exists

### Login Not Working
- Clear browser cookies and cache
- Check if users table has data
- Verify password is `password123` for test accounts

### Images Not Uploading
- Check `uploads/equipment/` folder exists
- Verify folder has write permissions
- Check PHP `upload_max_filesize` in php.ini

### AJAX Not Working
- Check browser console for JavaScript errors
- Verify jQuery is loaded
- Check network tab for failed requests

## 🔄 Future Enhancements

- Email notifications (SMTP integration)
- SMS alerts (Twilio integration)
- Mobile app (React Native)
- Calendar sync (Google Calendar API)
- Equipment IoT integration
- Machine learning for usage prediction
- Multi-language support
- Advanced reporting (PDF export)
- Equipment barcode scanning
- Video tutorials integration

## 📝 Development Notes

### Adding New Equipment
1. Login as admin
2. Go to "Manage Equipment"
3. Click "Add Equipment"
4. Fill form and upload image
5. Submit

### Creating Custom Time Slots
1. Access database via phpMyAdmin
2. Insert into `time_slots` table
3. Specify start_time and end_time

### Modifying Roles
1. Edit `includes/auth.php`
2. Add new role to ENUM in users table
3. Create corresponding dashboard folder
4. Update `getRoleDashboard()` function

## 🤝 Contributing

This is an educational project. Feel free to:
- Report bugs
- Suggest features
- Submit pull requests
- Improve documentation

## 📄 License

This project is open-source and available for educational purposes.

## 👨‍💻 Author

Created as a complete full-stack demonstration project for laboratory management systems.

## 📞 Support

For issues or questions:
- Check troubleshooting section
- Review code comments
- Test with default credentials
- Verify XAMPP services are running

## 🎓 Learning Outcomes

This project demonstrates:
- Full-stack PHP development
- MySQL database design
- RESTful API patterns
- AJAX and asynchronous JavaScript
- Responsive web design
- Authentication and authorization
- CRUD operations
- Data visualization with Chart.js
- Modern UI/UX principles
- Security best practices

---

**Version**: 1.0.0  
**Last Updated**: May 2026  
**Status**: Production Ready

## 🚀 Quick Start Commands

```bash
# Start XAMPP services
xampp-control.exe

# Access application
http://localhost/labsync

# Access phpMyAdmin
http://localhost/phpmyadmin

# View logs
C:\xampp\apache\logs\error.log
```

---

**Happy Coding! 🎉**
