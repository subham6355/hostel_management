<?php
/**
 * Student Portal Header & Sidebar Layout
 */
require_once __DIR__ . '/../config/database.php';
require_student_login();

// Fetch student details
$db = get_db();
$student_id = $_SESSION['student_id'];
$stu_stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
$stu_stmt->execute([$student_id]);
$current_student = $stu_stmt->fetch();
$student_name = $current_student['full_name'] ?? 'Student';
$student_roll = $current_student['student_id_no'] ?? '';

// Get current script for active nav highlight
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = $page_title ?? 'Student Dashboard';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Student Portal</title>
    <link rel="stylesheet" href="<?php echo base_url('css/style.css'); ?>">
</head>
<body>
<div class="app-container">
    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
            <div class="sidebar-brand-text">
                Student Portal
                <span>Hostel Resident</span>
            </div>
        </div>

        <div class="sidebar-user">
            <div class="sidebar-user-avatar" style="background-color: #10b981;">
                <?php echo strtoupper(substr($student_name, 0, 1)); ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name" title="<?php echo htmlspecialchars($student_name); ?>">
                    <?php echo htmlspecialchars($student_name); ?>
                </div>
                <div class="sidebar-user-role"><?php echo htmlspecialchars($student_roll); ?></div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-category">Resident Services</div>
            <a href="<?php echo base_url('student/dashboard.php'); ?>" class="nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>

            <a href="<?php echo base_url('student/my-room.php'); ?>" class="nav-link <?php echo ($current_page === 'my-room.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                My Room & Details
            </a>

            <a href="<?php echo base_url('student/my-fees.php'); ?>" class="nav-link <?php echo ($current_page === 'my-fees.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                Fee History
            </a>

            <a href="<?php echo base_url('student/complaints.php'); ?>" class="nav-link <?php echo ($current_page === 'complaints.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                My Complaints
            </a>

            <a href="<?php echo base_url('student/leave-requests.php'); ?>" class="nav-link <?php echo ($current_page === 'leave-requests.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                Leave Requests
            </a>

            <div class="nav-category">Account</div>
            <a href="<?php echo base_url('student/profile.php'); ?>" class="nav-link <?php echo ($current_page === 'profile.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                My Profile
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="<?php echo base_url('logout.php'); ?>" class="logout-btn" data-confirm="Are you sure you want to log out?">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Sign Out
            </a>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <header class="top-header">
            <div class="header-left">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Toggle Sidebar">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <div class="page-heading">
                    <?php echo htmlspecialchars($page_title); ?>
                </div>
            </div>

            <div class="header-right">
                <div class="current-time-badge">
                    <?php echo date('D, d M Y'); ?>
                </div>
                <a href="<?php echo base_url('student/profile.php'); ?>" class="btn btn-secondary btn-sm">
                    Profile
                </a>
            </div>
        </header>

        <main class="content-body">
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>">
                    <span><?php echo htmlspecialchars($flash['message']); ?></span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            <?php endif; ?>
