<?php
/**
 * Delete Room
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = get_db();

$stmt = $db->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$id]);
$room = $stmt->fetch();

if (!$room) {
    set_flash('danger', 'Room not found.');
    header('Location: ' . base_url('admin/rooms.php'));
    exit;
}

// Check if any active residents are in this room
$chk = $db->prepare("SELECT COUNT(*) FROM allocations WHERE room_id = ? AND status = 'Active'");
$chk->execute([$id]);
$active_residents = $chk->fetchColumn();

if ($active_residents > 0) {
    set_flash('danger', 'Cannot delete Room ' . htmlspecialchars($room['room_number']) . ' because it currently has ' . $active_residents . ' active resident(s). Please vacate or reallocate them first.');
    header('Location: ' . base_url('admin/rooms.php'));
    exit;
}

try {
    $del = $db->prepare("DELETE FROM rooms WHERE id = ?");
    $del->execute([$id]);

    set_flash('success', 'Room ' . htmlspecialchars($room['room_number']) . ' deleted successfully.');
} catch (Exception $e) {
    set_flash('danger', 'Error deleting room: ' . $e->getMessage());
}

header('Location: ' . base_url('admin/rooms.php'));
exit;
