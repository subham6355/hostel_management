<?php
/**
 * Database Configuration and Global Helper Functions
 * Hostel Management System (HMS)
 */

// Start output buffering and session
if (!ob_get_level()) {
    ob_start();
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostel_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Establish PDO Database Connection
function get_db() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("<div style='font-family:sans-serif;padding:20px;margin:20px;background:#fee2e2;border:1px solid #ef4444;color:#991b1b;border-radius:8px;'>
                <h3 style='margin-top:0;'>Database Connection Failed</h3>
                <p>Could not connect to MySQL database <strong>" . htmlspecialchars(DB_NAME) . "</strong>.</p>
                <p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
                <p>Please make sure MySQL is running in XAMPP and the database <code>hostel_management.sql</code> has been imported.</p>
            </div>");
        }
    }
    return $pdo;
}

// Sanitize user inputs
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return trim(htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8'));
}

// Base URL helper
function base_url($path = '') {
    // Detect base directory dynamically
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Strip /admin, /student, /config, etc. to get project root
    $root = preg_replace('#/(admin|student|config|includes|database)$#', '', $script_dir);
    $root = rtrim($root, '/');
    return $root . '/' . ltrim($path, '/');
}

// Authentication Check: Admin
function is_admin_logged_in() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' && isset($_SESSION['admin_id']);
}

function require_admin_login() {
    if (!is_admin_logged_in()) {
        set_flash('danger', 'Please log in as an Admin to access this page.');
        header('Location: ' . base_url('login.php?role=admin'));
        exit;
    }
}

// Authentication Check: Student
function is_student_logged_in() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'student' && isset($_SESSION['student_id']);
}

function require_student_login() {
    if (!is_student_logged_in()) {
        set_flash('danger', 'Please log in as a Student to access your portal.');
        header('Location: ' . base_url('login.php?role=student'));
        exit;
    }
}

// Flash Message Helpers
function set_flash($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

// Format date nicely
function format_date($date_str, $format = 'd M Y') {
    if (empty($date_str) || $date_str === '0000-00-00') {
        return '—';
    }
    $timestamp = strtotime($date_str);
    return $timestamp ? date($format, $timestamp) : $date_str;
}

// Format datetime nicely
function format_datetime($datetime_str, $format = 'd M Y, h:i A') {
    if (empty($datetime_str) || $datetime_str === '0000-00-00 00:00:00') {
        return '—';
    }
    $timestamp = strtotime($datetime_str);
    return $timestamp ? date($format, $timestamp) : $datetime_str;
}

// Format Currency
function format_currency($amount) {
    return '₹ ' . number_format((float)$amount, 2);
}

// Helper: Recalculate room occupancy and update status
function update_room_occupancy($room_id) {
    $db = get_db();
    
    // Count active allocations for this room
    $stmt = $db->prepare("SELECT COUNT(*) as active_count FROM allocations WHERE room_id = ? AND status = 'Active'");
    $stmt->execute([$room_id]);
    $row = $stmt->fetch();
    $active_count = (int)($row['active_count'] ?? 0);
    
    // Get room capacity and current status
    $stmt = $db->prepare("SELECT capacity, status FROM rooms WHERE id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch();
    
    if ($room) {
        $capacity = (int)$room['capacity'];
        $new_status = $room['status'];
        
        // Only update status if it's not 'Under Maintenance'
        if ($room['status'] !== 'Under Maintenance') {
            if ($active_count >= $capacity) {
                $new_status = 'Full';
            } else {
                $new_status = 'Available';
            }
        }
        
        $update = $db->prepare("UPDATE rooms SET current_occupancy = ?, status = ? WHERE id = ?");
        $update->execute([$active_count, $new_status, $room_id]);
    }
}
