<?php
/**
 * Delete Student
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = get_db();

$stmt = $db->prepare("SELECT full_name FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('danger', 'Student not found.');
    header('Location: ' . base_url('admin/students.php'));
    exit;
}

try {
    // Find rooms affected by this student's active allocations to update occupancy
    $alloc_stmt = $db->prepare("SELECT DISTINCT room_id FROM allocations WHERE student_id = ?");
    $alloc_stmt->execute([$id]);
    $affected_rooms = $alloc_stmt->fetchAll(PDO::FETCH_COLUMN);

    // Delete student
    $del = $db->prepare("DELETE FROM students WHERE id = ?");
    $del->execute([$id]);

    // Recalculate occupancy for any affected rooms
    foreach ($affected_rooms as $rm_id) {
        update_room_occupancy($rm_id);
    }

    set_flash('success', 'Student resident "' . htmlspecialchars($student['full_name']) . '" deleted successfully.');
} catch (Exception $e) {
    set_flash('danger', 'Error deleting student: ' . $e->getMessage());
}

header('Location: ' . base_url('admin/students.php'));
exit;
