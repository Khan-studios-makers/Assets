<?php
/* Queues notifications for a configured delivery worker. No messages are sent until a mail/SMS provider is configured. */
function queue_notification($conn, $channel, $recipient, $subject, $message, $event_type, $entity_type, $entity_id) {
    if (empty($recipient)) return false;
    $stmt = $conn->prepare('INSERT INTO notification_queue (channel, recipient, subject, message, event_type, entity_type, entity_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) return false;
    $stmt->bind_param('ssssssi', $channel, $recipient, $subject, $message, $event_type, $entity_type, $entity_id);
    $ok = $stmt->execute(); $stmt->close();
    return $ok;
}
?>
