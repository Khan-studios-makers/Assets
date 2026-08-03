<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';
require_once '../includes/audit_log.php';
require_once '../includes/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: lists.php');
    exit();
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: lists.php?error=invalid_ticket');
    exit();
}

$conn->begin_transaction();
try {
    $lookup = $conn->prepare('SELECT m.asset_id, a.rfid_tag FROM asset_maintenance m JOIN assets a ON a.id = m.asset_id WHERE m.id = ? AND m.date_resolved IS NULL FOR UPDATE');
    $lookup->bind_param('i', $id);
    $lookup->execute();
    $ticket = $lookup->get_result()->fetch_assoc();
    $lookup->close();
    if (!$ticket) { throw new RuntimeException('Ticket is already resolved or does not exist.'); }
    $asset_id = (int) $ticket['asset_id'];

    $today = date('Y-m-d');
    $resolve = $conn->prepare('UPDATE asset_maintenance SET date_resolved = ? WHERE id = ? AND date_resolved IS NULL');
    $resolve->bind_param('si', $today, $id);
    $resolve->execute();
    $resolve->close();

    $open = $conn->prepare('SELECT COUNT(*) AS count FROM asset_maintenance WHERE asset_id = ? AND date_resolved IS NULL');
    $open->bind_param('i', $asset_id);
    $open->execute();
    $remaining = (int) $open->get_result()->fetch_assoc()['count'];
    $open->close();
    if ($remaining === 0) {
        $activate = $conn->prepare("UPDATE assets SET status = 'Active' WHERE id = ? AND status = 'Under Repair'");
        $activate->bind_param('i', $asset_id);
        $activate->execute();
        $activate->close();
    }
    write_audit_log($conn, 'maintenance_resolved', 'maintenance', $id, 'Resolved maintenance record for ' . $ticket['rfid_tag'], null, ['date_resolved' => $today, 'asset_reactivated' => $remaining === 0]);
    $contact = $conn->query('SELECT s.email, s.phone FROM asset_assignments aa JOIN staff s ON s.id = aa.staff_id WHERE aa.asset_id = ' . $asset_id . ' AND aa.returned_date IS NULL LIMIT 1')->fetch_assoc();
    $message = 'Repair work for asset ' . $ticket['rfid_tag'] . ' was resolved on ' . $today . '.';
    queue_notification($conn, 'email', $contact['email'] ?? '', 'Asset repair resolved', $message, 'repair_resolved', 'maintenance', $id);
    queue_notification($conn, 'sms', $contact['phone'] ?? '', 'Asset repair resolved', $message, 'repair_resolved', 'maintenance', $id);
    $conn->commit();
    header('Location: lists.php?resolved=1');
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Repair ticket resolution failed: ' . $e->getMessage());
    header('Location: lists.php?error=resolve_failed');
}
exit();
?>
