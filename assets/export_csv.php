<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

$categoryFilter = $_GET['category'] ?? null;

if ($categoryFilter) {
    $stmt = $conn->prepare("
        SELECT a.rfid_tag, a.name, c.name AS category, a.serial_number, a.purchase_date, a.warranty_expiry, a.status, a.notes
        FROM assets a
        LEFT JOIN categories c ON a.category_id = c.id
        WHERE a.category_id = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->bind_param("i", $categoryFilter);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT a.rfid_tag, a.name, c.name AS category, a.serial_number, a.purchase_date, a.warranty_expiry, a.status, a.notes
        FROM assets a
        LEFT JOIN categories c ON a.category_id = c.id
        ORDER BY a.created_at DESC
    ");
}

// Force the browser to download this as a CSV file instead of displaying it
$filename = "assets_export_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Column headers
fputcsv($output, ['RFID Tag', 'Name', 'Category', 'Serial Number', 'Purchase Date', 'Warranty Expiry', 'Status', 'Notes']);

// Data rows
while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['rfid_tag'],
        $row['name'],
        $row['category'] ?? '',
        $row['serial_number'] ?? '',
        $row['purchase_date'] ?? '',
        $row['warranty_expiry'] ?? '',
        $row['status'],
        $row['notes'] ?? '',
    ]);
}

fclose($output);
exit();
?>