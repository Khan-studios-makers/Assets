<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';
require_once '../includes/audit_log.php';
require_once '../includes/notifications.php';

$id = $_GET['id'] ?? null;

if ($id) {
    $lookup = $conn->prepare('SELECT aa.asset_id, a.rfid_tag, s.email, s.phone FROM asset_assignments aa JOIN assets a ON a.id = aa.asset_id LEFT JOIN staff s ON s.id = aa.staff_id WHERE aa.id = ? AND aa.returned_date IS NULL');
    $lookup->bind_param('i', $id); $lookup->execute();
    $assignment = $lookup->get_result()->fetch_assoc(); $lookup->close();
    $stmt = $conn->prepare("UPDATE asset_assignments SET returned_date = ? WHERE id = ? AND returned_date IS NULL");
    $today = date('Y-m-d');
    $stmt->bind_param("si", $today, $id);
    $stmt->execute();
    if ($stmt->affected_rows > 0 && $assignment) {
        write_audit_log($conn, 'returned', 'assignment', (int) $id, 'Returned asset ' . $assignment['rfid_tag'], ['asset_id' => (int) $assignment['asset_id']], ['returned_date' => $today]);
        $message = 'Asset ' . $assignment['rfid_tag'] . ' was returned on ' . $today . '.'; queue_notification($conn, 'email', $assignment['email'] ?? '', 'Asset return recorded', $message, 'return', 'assignment', (int)$id); queue_notification($conn, 'sms', $assignment['phone'] ?? '', 'Asset return recorded', $message, 'return', 'assignment', (int)$id);
    }
    $stmt->close();
}

header("Location: list.php");
exit();
?>
