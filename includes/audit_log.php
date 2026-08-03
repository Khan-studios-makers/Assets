<?php
/**
 * Writes a non-blocking record of a significant system action.
 * Keep the detail short and avoid storing passwords or other secrets here.
 */
function write_audit_log($conn, $action, $entity_type, $entity_id, $description, $old_values = null, $new_values = null) {
    $user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $old_json = $old_values === null ? null : json_encode($old_values, JSON_UNESCAPED_UNICODE);
    $new_json = $new_values === null ? null : json_encode($new_values, JSON_UNESCAPED_UNICODE);

    $stmt = $conn->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, description, old_values, new_values, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        error_log('Audit log prepare failed: ' . $conn->error);
        return false;
    }

    $stmt->bind_param('ississss', $user_id, $action, $entity_type, $entity_id, $description, $old_json, $new_json, $ip_address);
    $saved = $stmt->execute();
    if (!$saved) {
        error_log('Audit log write failed: ' . $stmt->error);
    }
    $stmt->close();
    return $saved;
}
?>
