<?php
/**
 * Admin Portal Header & Sidebar Layout
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

// Fetch admin profile
$db = get_db();
$admin_id = $_SESSION['admin_id'];
$admin_stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
$admin_stmt->execute([$admin_id]);
$current_admin = $admin_stmt->fetch();
$admin_name = $current_admin['full_name'] ?? 'Administrator';

// Fetch counts for notification badges
$pending_complaints_count = $db->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();
$pending_leaves_count = $db->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'Pending'")->fetchColumn();

// Get current script for active nav highlight
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = $page_title ?? 'Admin Dashboard';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Hostel Management System</title>
    <link rel="stylesheet" href="<?php echo base_url('css/style.css'); ?>">
</head>
<body>
<div class="app-container">
    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
            </div>
            <div class="sidebar-brand-text">
                HMS Portal
                <span>Hostel Management</span>
            </div>
        </div>

        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name" title="<?php echo htmlspecialchars($admin_name); ?>">
                    <?php echo htmlspecialchars($admin_name); ?>
                </div>
                <div class="sidebar-user-role">Hostel Admin</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-category">Main Menu</div>
            <a href="<?php echo base_url('admin/dashboard.php'); ?>" class="nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>

            <div class="nav-category">Accommodations</div>
            <a href="<?php echo base_url('admin/students.php'); ?>" class="nav-link <?php echo in_array($current_page, ['students.php', 'student-add.php', 'student-edit.php', 'student-view.php']) ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Students
            </a>

            <a href="<?php echo base_url('admin/rooms.php'); ?>" class="nav-link <?php echo in_array($current_page, ['rooms.php', 'room-add.php', 'room-edit.php']) ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                Rooms
            </a>

            <a href="<?php echo base_url('admin/allocations.php'); ?>" class="nav-link <?php echo ($current_page === 'allocations.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <line x1="19" y1="8" x2="19" y2="14"></line>
                    <line x1="22" y1="11" x2="16" y2="11"></line>
                </svg>
                Room Allocations
            </a>

            <div class="nav-category">Finance & Operations</div>
            <a href="<?php echo base_url('admin/fees.php'); ?>" class="nav-link <?php echo in_array($current_page, ['fees.php', 'fee-add.php', 'fee-receipt.php']) ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                Fee Management
            </a>

            <a href="<?php echo base_url('admin/complaints.php'); ?>" class="nav-link <?php echo ($current_page === 'complaints.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                Complaints
                <?php if ($pending_complaints_count > 0): ?>
                    <span class="nav-badge"><?php echo $pending_complaints_count; ?></span>
                <?php endif; ?>
            </a>

            <a href="<?php echo base_url('admin/leaves.php'); ?>" class="nav-link <?php echo ($current_page === 'leaves.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                Leave Requests
                <?php if ($pending_leaves_count > 0): ?>
                    <span class="nav-badge"><?php echo $pending_leaves_count; ?></span>
                <?php endif; ?>
            </a>

            <div class="nav-category">System</div>
            <a href="<?php echo base_url('admin/profile.php'); ?>" class="nav-link <?php echo ($current_page === 'profile.php') ? 'active' : ''; ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                Admin Profile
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
                <a href="<?php echo base_url('admin/profile.php'); ?>" class="btn btn-secondary btn-sm">
                    My Account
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
