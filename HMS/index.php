<?php
/**
 * Hostel Management System - Landing / Portal Gateway
 */
require_once __DIR__ . '/config/database.php';

// If already logged in, redirect automatically
if (is_admin_logged_in()) {
    header('Location: ' . base_url('admin/dashboard.php'));
    exit;
} elseif (is_student_logged_in()) {
    header('Location: ' . base_url('student/dashboard.php'));
    exit;
}

// Quick stats for landing page showcase
$db = get_db();
$total_rooms = $db->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$total_students = $db->query("SELECT COUNT(*) FROM students WHERE status = 'Active'")->fetchColumn();
$available_rooms = $db->query("SELECT COUNT(*) FROM rooms WHERE status = 'Available'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Management System (HMS)</title>
    <link rel="stylesheet" href="<?php echo base_url('css/style.css'); ?>">
</head>
<body style="background-color: #0f172a;">

    <!-- Hero Section -->
    <section class="landing-hero">
        <div style="max-width: 900px; margin: 0 auto;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); padding: 6px 16px; border-radius: 9999px; font-size: 13px; margin-bottom: 20px; color: #93c5fd;">
                <span>🏠</span> Modern Hostel Administration & Resident Portal
            </div>
            <h1>Hostel Management System</h1>
            <p>
                A simple, secure, and comprehensive portal to manage student accommodations, room allocations, fee payments, complaints, and leave requests with ease.
            </p>
        </div>
    </section>

    <!-- Portal Selection Cards -->
    <div class="portal-cards-grid">
        <!-- Admin Portal Card -->
        <div class="portal-card">
            <div class="portal-icon admin">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
            </div>
            <h3>Admin Portal</h3>
            <p>Access the warden dashboard, allocate rooms, record fee payments, handle maintenance complaints, and approve leave requests.</p>
            <a href="<?php echo base_url('login.php?role=admin'); ?>" class="btn btn-primary" style="width: 100%;">
                Admin Login &rarr;
            </a>
            <div style="margin-top: 14px; font-size: 12px; color: #64748b;">
                Demo: <code>admin</code> / <code>admin123</code>
            </div>
        </div>

        <!-- Student Portal Card -->
        <div class="portal-card">
            <div class="portal-icon student">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
            <h3>Student Resident Portal</h3>
            <p>View your assigned room details, roommates, past fee receipts, submit hostel maintenance complaints, and apply for gate leave.</p>
            <a href="<?php echo base_url('login.php?role=student'); ?>" class="btn btn-success" style="width: 100%;">
                Student Login &rarr;
            </a>
            <div style="margin-top: 14px; font-size: 12px; color: #64748b;">
                Demo: <code>STU-2024-001</code> / <code>student123</code>
            </div>
        </div>
    </div>

    <!-- Features Overview -->
    <div style="max-width: 1000px; margin: 0 auto 60px; padding: 0 20px;">
        <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 16px; padding: 32px; color: #ffffff;">
            <h3 style="font-size: 20px; margin-bottom: 20px; text-align: center; color: #e2e8f0;">Key System Modules</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
                <div style="background: rgba(255, 255, 255, 0.03); padding: 18px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.05);">
                    <div style="font-weight: 700; color: #60a5fa; margin-bottom: 6px;">👥 Student Management</div>
                    <div style="font-size: 13px; color: #94a3b8;">Add, update, search, and view student profiles with guardian and emergency contact details.</div>
                </div>
                <div style="background: rgba(255, 255, 255, 0.03); padding: 18px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.05);">
                    <div style="font-weight: 700; color: #34d399; margin-bottom: 6px;">🛏️ Room Allocation</div>
                    <div style="font-size: 13px; color: #94a3b8;">Manage single, double, and multi-seater rooms with live occupancy tracking and vacating workflow.</div>
                </div>
                <div style="background: rgba(255, 255, 255, 0.03); padding: 18px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.05);">
                    <div style="font-weight: 700; color: #fbbf24; margin-bottom: 6px;">💳 Fee & Receipting</div>
                    <div style="font-size: 13px; color: #94a3b8;">Record fee payments with multiple payment methods and generate professional printable receipts.</div>
                </div>
                <div style="background: rgba(255, 255, 255, 0.03); padding: 18px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.05);">
                    <div style="font-weight: 700; color: #f87171; margin-bottom: 6px;">🛠️ Complaints & Leaves</div>
                    <div style="font-size: 13px; color: #94a3b8;">Lodge maintenance tickets, track resolution status, and manage student leave applications online.</div>
                </div>
            </div>
        </div>
    </div>

    <footer style="text-align: center; color: #64748b; font-size: 13px; padding-bottom: 30px;">
        &copy; <?php echo date('Y'); ?> Hostel Management System. Offline XAMPP Ready.
    </footer>

</body>
</html>
