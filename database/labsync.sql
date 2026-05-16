-- ============================================================
-- LabSync – Smart Lab Resource Reservation System
-- Database Schema with Sample Data
-- Compatible with MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS labsync CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE labsync;

-- ============================================================
-- TABLE: labs
-- ============================================================
CREATE TABLE IF NOT EXISTS labs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    location VARCHAR(200),
    description TEXT,
    capacity INT DEFAULT 20,
    status ENUM('active','inactive','maintenance') DEFAULT 'active',
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(200) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student','faculty','assistant','admin') DEFAULT 'student',
    department VARCHAR(150),
    student_id VARCHAR(50),
    phone VARCHAR(20),
    avatar VARCHAR(255),
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    remember_token VARCHAR(255),
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: equipment_categories
-- ============================================================
CREATE TABLE IF NOT EXISTS equipment_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT 'bi-tools',
    color VARCHAR(20) DEFAULT '#0dcaf0',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: equipment
-- ============================================================
CREATE TABLE IF NOT EXISTS equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lab_id INT NOT NULL,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    model VARCHAR(150),
    serial_number VARCHAR(100),
    quantity INT DEFAULT 1,
    available_quantity INT DEFAULT 1,
    status ENUM('available','in_use','maintenance','retired') DEFAULT 'available',
    image VARCHAR(255),
    usage_count INT DEFAULT 0,
    last_maintained DATE,
    maintenance_due DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (lab_id) REFERENCES labs(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES equipment_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: reservations
-- ============================================================
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    equipment_id INT NOT NULL,
    lab_id INT NOT NULL,
    reservation_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    purpose TEXT,
    status ENUM('pending','approved','rejected','cancelled','completed') DEFAULT 'pending',
    priority ENUM('normal','high','urgent') DEFAULT 'normal',
    approved_by INT,
    approved_at TIMESTAMP NULL,
    rejection_reason TEXT,
    qr_code VARCHAR(255),
    receipt_number VARCHAR(50) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (lab_id) REFERENCES labs(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: notifications
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','danger') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: maintenance_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS maintenance_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    reported_by INT,
    assigned_to INT,
    issue_description TEXT NOT NULL,
    resolution TEXT,
    status ENUM('reported','in_progress','resolved','closed') DEFAULT 'reported',
    priority ENUM('low','medium','high','critical') DEFAULT 'medium',
    started_at TIMESTAMP NULL,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: activity_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: time_slots (predefined slots)
-- ============================================================
CREATE TABLE IF NOT EXISTS time_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(50) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Labs
INSERT INTO labs (name, location, description, capacity, status) VALUES
('Physics Research Lab', 'Block A, Room 101', 'Advanced physics experiments and research equipment', 25, 'active'),
('Chemistry Lab', 'Block B, Room 205', 'Organic and inorganic chemistry experiments', 30, 'active'),
('Biology Lab', 'Block C, Room 310', 'Microscopy, cell culture, and biological research', 20, 'active'),
('Computer Science Lab', 'Block D, Room 402', 'High-performance computing and networking', 40, 'active'),
('Electronics Lab', 'Block E, Room 115', 'Circuit design, PCB fabrication, and testing', 25, 'active');

-- Equipment Categories
INSERT INTO equipment_categories (name, icon, color) VALUES
('Microscopy', 'bi-zoom-in', '#0dcaf0'),
('Spectroscopy', 'bi-bar-chart-line', '#6f42c1'),
('Measurement', 'bi-rulers', '#fd7e14'),
('Computing', 'bi-cpu', '#20c997'),
('Chemistry', 'bi-droplet', '#dc3545'),
('Electronics', 'bi-lightning', '#ffc107'),
('Imaging', 'bi-camera', '#0d6efd'),
('Safety', 'bi-shield-check', '#198754');

-- Users (passwords are bcrypt of 'password123')
-- Hash below = password_hash('password123', PASSWORD_BCRYPT)
INSERT INTO users (name, email, password, role, department, student_id, phone, status) VALUES
('Admin User', 'admin@labsync.edu', '$2y$10$C90RxE9u8ZGriObNRCrIa.e5R/dQdkw..poGNqj.8xBk8FeaPFWXq', 'admin', 'Administration', 'ADM001', '555-0100', 'active'),
('Dr. Sarah Johnson', 'faculty@labsync.edu', '$2y$10$C90RxE9u8ZGriObNRCrIa.e5R/dQdkw..poGNqj.8xBk8FeaPFWXq', 'faculty', 'Physics', 'FAC001', '555-0101', 'active'),
('Alex Chen', 'student@labsync.edu', '$2y$10$C90RxE9u8ZGriObNRCrIa.e5R/dQdkw..poGNqj.8xBk8FeaPFWXq', 'student', 'Physics', 'STU2024001', '555-0102', 'active'),
('Lab Assistant Mike', 'assistant@labsync.edu', '$2y$10$C90RxE9u8ZGriObNRCrIa.e5R/dQdkw..poGNqj.8xBk8FeaPFWXq', 'assistant', 'Lab Services', 'AST001', '555-0103', 'active'),
('Emma Wilson', 'emma@labsync.edu', '$2y$10$C90RxE9u8ZGriObNRCrIa.e5R/dQdkw..poGNqj.8xBk8FeaPFWXq', 'student', 'Chemistry', 'STU2024002', '555-0104', 'active'),
('Prof. David Lee', 'david@labsync.edu', '$2y$10$C90RxE9u8ZGriObNRCrIa.e5R/dQdkw..poGNqj.8xBk8FeaPFWXq', 'faculty', 'Biology', 'FAC002', '555-0105', 'active'),
('Ryan Martinez', 'ryan@labsync.edu', '$2y$10$C90RxE9u8ZGriObNRCrIa.e5R/dQdkw..poGNqj.8xBk8FeaPFWXq', 'student', 'Electronics', 'STU2024003', '555-0106', 'active');

-- Equipment
INSERT INTO equipment (lab_id, category_id, name, description, model, serial_number, quantity, available_quantity, status, usage_count, last_maintained, maintenance_due) VALUES
(1, 1, 'Electron Microscope', 'High-resolution scanning electron microscope for nano-scale imaging', 'JEOL JSM-7610F', 'SEM-001', 1, 1, 'available', 145, '2026-03-15', '2026-09-15'),
(1, 2, 'UV-Vis Spectrophotometer', 'Ultraviolet-visible spectrophotometry for chemical analysis', 'Shimadzu UV-1900', 'UVS-002', 2, 2, 'available', 89, '2026-02-20', '2026-08-20'),
(2, 5, 'HPLC System', 'High-performance liquid chromatography system', 'Agilent 1260 Infinity', 'HPLC-003', 1, 1, 'available', 203, '2026-01-10', '2026-07-10'),
(2, 5, 'Rotary Evaporator', 'Solvent removal under reduced pressure', 'Buchi R-300', 'ROT-004', 3, 2, 'available', 67, '2026-04-01', '2026-10-01'),
(3, 1, 'Confocal Microscope', 'Laser scanning confocal microscope for fluorescence imaging', 'Zeiss LSM 900', 'CFM-005', 1, 1, 'available', 178, '2026-03-01', '2026-09-01'),
(3, 7, 'Flow Cytometer', 'Multi-parameter cell analysis and sorting', 'BD FACSAria III', 'FCM-006', 1, 0, 'maintenance', 312, '2026-04-15', '2026-10-15'),
(4, 4, 'GPU Workstation', 'High-performance GPU cluster for ML/AI research', 'NVIDIA DGX A100', 'GPU-007', 5, 4, 'available', 456, '2026-04-20', '2026-10-20'),
(4, 4, '3D Printer', 'Industrial-grade FDM 3D printer', 'Ultimaker S5', '3DP-008', 2, 2, 'available', 134, '2026-03-25', '2026-09-25'),
(5, 6, 'Oscilloscope', 'Digital storage oscilloscope 4-channel', 'Tektronix MDO3104', 'OSC-009', 6, 5, 'available', 289, '2026-02-15', '2026-08-15'),
(5, 6, 'Signal Generator', 'Arbitrary waveform generator', 'Keysight 33600A', 'SIG-010', 4, 4, 'available', 167, '2026-03-10', '2026-09-10'),
(1, 3, 'Digital Caliper Set', 'Precision measurement tools', 'Mitutoyo 500-196', 'CAL-011', 10, 9, 'available', 78, '2026-04-05', '2026-10-05'),
(2, 5, 'Centrifuge', 'High-speed refrigerated centrifuge', 'Eppendorf 5810R', 'CEN-012', 3, 3, 'available', 234, '2026-01-20', '2026-07-20');

-- Time Slots
INSERT INTO time_slots (label, start_time, end_time) VALUES
('Morning Slot 1 (8AM-10AM)', '08:00:00', '10:00:00'),
('Morning Slot 2 (10AM-12PM)', '10:00:00', '12:00:00'),
('Afternoon Slot 1 (12PM-2PM)', '12:00:00', '14:00:00'),
('Afternoon Slot 2 (2PM-4PM)', '14:00:00', '16:00:00'),
('Evening Slot (4PM-6PM)', '16:00:00', '18:00:00');

-- Sample Reservations
INSERT INTO reservations (user_id, equipment_id, lab_id, reservation_date, start_time, end_time, purpose, status, priority, approved_by, receipt_number) VALUES
(3, 1, 1, CURDATE(), '08:00:00', '10:00:00', 'Thesis research - nanoparticle imaging', 'approved', 'normal', 2, 'RES-2026-0001'),
(3, 2, 1, CURDATE(), '10:00:00', '12:00:00', 'Lab assignment - spectral analysis', 'approved', 'normal', 2, 'RES-2026-0002'),
(5, 3, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '10:00:00', 'Organic compound separation', 'pending', 'normal', NULL, 'RES-2026-0003'),
(2, 5, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', '12:00:00', 'Cell imaging research project', 'approved', 'high', 1, 'RES-2026-0004'),
(7, 9, 5, CURDATE(), '14:00:00', '16:00:00', 'Circuit testing for final project', 'approved', 'normal', 4, 'RES-2026-0005'),
(3, 7, 4, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:00:00', '12:00:00', 'Deep learning model training', 'pending', 'normal', NULL, 'RES-2026-0006');

-- Notifications
INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(3, 'Reservation Approved', 'Your reservation for Electron Microscope on today has been approved.', 'success', 0),
(3, 'Upcoming Reservation', 'Reminder: You have a reservation for UV-Vis Spectrophotometer in 1 hour.', 'info', 0),
(5, 'Reservation Pending', 'Your reservation for HPLC System is pending approval.', 'warning', 0),
(2, 'New Reservation Request', 'Student Alex Chen has requested the Electron Microscope.', 'info', 1),
(7, 'Reservation Approved', 'Your reservation for Oscilloscope has been approved.', 'success', 0);

-- Activity Logs
INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES
(1, 'login', 'Admin logged in', '127.0.0.1'),
(3, 'reservation_created', 'Created reservation for Electron Microscope', '127.0.0.1'),
(2, 'reservation_approved', 'Approved reservation RES-2026-0001', '127.0.0.1'),
(5, 'reservation_created', 'Created reservation for HPLC System', '127.0.0.1'),
(7, 'reservation_created', 'Created reservation for Oscilloscope', '127.0.0.1');

-- Maintenance Logs
INSERT INTO maintenance_logs (equipment_id, reported_by, assigned_to, issue_description, status, priority) VALUES
(6, 4, 4, 'Flow cytometer laser alignment issue - requires calibration', 'in_progress', 'high'),
(1, 2, 4, 'Routine annual maintenance and calibration', 'resolved', 'medium');
