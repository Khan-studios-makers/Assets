<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';
require_once '../includes/audit_log.php';
require_once '../includes/notifications.php';

$success = "";
$error = "";

$assets = $conn->query("SELECT id, rfid_tag, name FROM assets ORDER BY name");
$selected_asset_id = filter_input(INPUT_GET, 'asset_id', FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $asset_id = $_POST['asset_id'];
    $date_reported = $_POST['date_reported'];
    $technician = trim($_POST['technician']);
    $description = trim($_POST['description']);
    $cost = $_POST['cost'] !== '' ? $_POST['cost'] : NULL;
    $logged_by = $_SESSION['user_id'];

    $stmt = $conn->prepare("INSERT INTO asset_maintenance (asset_id, date_reported, technician, description, cost, logged_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssdi", $asset_id, $date_reported, $technician, $description, $cost, $logged_by);

    if ($stmt->execute()) {
        $maintenance_id = $conn->insert_id;
        // Also update the asset's status to "Under Repair"
        $updateStatus = $conn->prepare("UPDATE assets SET status = 'Under Repair' WHERE id = ?");
        $updateStatus->bind_param("i", $asset_id);
        $updateStatus->execute();
        $updateStatus->close();

        $asset_stmt = $conn->prepare('SELECT rfid_tag FROM assets WHERE id = ?');
        $asset_stmt->bind_param('i', $asset_id); $asset_stmt->execute();
        $asset = $asset_stmt->get_result()->fetch_assoc(); $asset_stmt->close();
        write_audit_log($conn, 'maintenance_logged', 'maintenance', $maintenance_id, 'Logged maintenance for asset ' . ($asset['rfid_tag'] ?? ('#' . $asset_id)), null, ['asset_id' => (int) $asset_id, 'date_reported' => $date_reported, 'technician' => $technician, 'cost' => $cost]);
        $contact = $conn->query('SELECT s.email, s.phone FROM asset_assignments aa JOIN staff s ON s.id = aa.staff_id WHERE aa.asset_id = ' . (int)$asset_id . ' AND aa.returned_date IS NULL LIMIT 1')->fetch_assoc();
        $message = 'Asset ' . ($asset['rfid_tag'] ?? $asset_id) . ' is under repair. ' . $description;
        queue_notification($conn, 'email', $contact['email'] ?? '', 'Asset repair update', $message, 'repair_update', 'maintenance', $maintenance_id);
        queue_notification($conn, 'sms', $contact['phone'] ?? '', 'Asset repair update', $message, 'repair_update', 'maintenance', $maintenance_id);

        $success = "Maintenance record logged, and asset marked as Under Repair.";
    } else {
        $error = "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Log Maintenance - NBL Asset Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #F5F0E6; }

        .topbar {
            background-color: #1A1A2E; color: white; padding: 18px 30px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15); flex-wrap: wrap; gap: 10px;
        }
        .topbar h2 { margin: 0; color: #C9A961; letter-spacing: 0.5px; }
        .topbar .nav-links a { color: #ddd; text-decoration: none; margin-right: 20px; font-size: 14px; transition: color 0.2s ease; }
        .topbar .nav-links a:hover { color: #C9A961; }
        .topbar .logout { color: white; background-color: #A8843F; padding: 8px 18px; border-radius: 5px; text-decoration: none; font-size: 14px; transition: background-color 0.3s ease; }
        .topbar .logout:hover { background-color: #C9A961; }

        .main { padding: 40px; display: flex; justify-content: center; }

        .form-card {
            background: #ffffff; border-radius: 12px; padding: 35px 40px;
            width: 100%; max-width: 620px; box-shadow: 0 10px 30px rgba(26,26,46,0.1);
            border-top: 5px solid #C9A961; opacity: 0; transform: translateY(20px);
            animation: fadeUp 0.6s ease forwards;
        }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }

        .form-card h2 { color: #1A1A2E; margin-bottom: 5px; }
        .form-card .sub { color: #999; font-size: 13px; margin-bottom: 25px; }

        .row { display: flex; gap: 20px; }
        .field { position: relative; margin-bottom: 22px; flex: 1; }

        .field input, .field select, .field textarea {
            width: 100%; padding: 12px; border: none; border-bottom: 2px solid #ddd;
            background: transparent; font-size: 14.5px; outline: none; transition: border-color 0.3s ease; font-family: inherit;
        }
        .field textarea { resize: vertical; min-height: 70px; }
        .field select:focus, .field input:focus, .field textarea:focus { border-bottom-color: #C9A961; }

        .static-label {
            display: block; font-size: 12px; color: #A8843F; margin-bottom: 6px;
            font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;
        }

        button {
            width: 100%; padding: 14px; background-color: #1A1A2E; color: white; border: none;
            border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: 600;
            transition: background-color 0.3s ease, transform 0.15s ease, box-shadow 0.3s ease;
        }
        button:hover { background-color: #A8843F; box-shadow: 0 8px 20px rgba(168,132,63,0.3); }
        button:active { transform: scale(0.98); }

        .alert { padding: 12px 16px; border-radius: 6px; font-size: 13.5px; margin-bottom: 20px; animation: shake 0.4s ease; }
        .alert.success { background: rgba(40,167,69,0.1); color: #1e7e34; }
        .alert.error { background: rgba(176,0,32,0.08); color: #b00020; }
        @keyframes shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }

        @media (max-width: 700px) {
            .row { flex-direction: column; gap: 0; }
            .form-card { padding: 25px 20px; margin: 0 15px; }
            .main { padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h2>NBL Asset Management</h2>
        <div class="nav-links">
            <a href="../dashboard.php">Dashboard</a>
            <a href="../assets/category.php">All Assets</a>
            <a href="../assignments/assign.php">Assignments</a>
            <a href="../assets/add.php">Add Asset</a>
            <a href="lists.php">Maintenance</a>
            <a href="../technicians/list.php">Technicians</a>
            <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
        <a href="../technicians/list.php">Technicians</a>
    <?php endif; ?>
            <a href="../reports/index.php">Reports</a>
        </div>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="form-card">
            <h2>Log Maintenance</h2>
            <p class="sub">Report an issue or repair for an asset</p>

            <?php if ($success): ?><div class="alert success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
 
            <form method="POST" action="add.php">
                <div class="field">
                    <span class="static-label">Asset</span>
                    <select name="asset_id" required>
                        <option value="">-- Select Asset --</option>
                        <?php while ($a = $assets->fetch_assoc()): ?>
                            <option value="<?php echo $a['id']; ?>" <?php echo $selected_asset_id == $a['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($a['rfid_tag'] . ' - ' . $a['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="row">
                    <div class="field">
                        <span class="static-label">Date Reported</span>
                        <input type="date" name="date_reported" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="field">
                        <span class="static-label">Technician</span>
                        <input type="text" name="technician" placeholder="e.g. John Mukasa or Vendor Name">
                    </div>
                </div>

                <div class="field">
                    <span class="static-label">Description</span>
                    <textarea name="description" placeholder="Describe the issue..." required></textarea>
                </div>

                <div class="field">
                    <span class="static-label">Estimated/Actual Cost (UGX, optional)</span>
                    <input type="number" step="0.01" name="cost" placeholder="e.g. 150000">
                </div>

                <button type="submit">Log Maintenance</button>
            </form>
        </div>
    </div>
</body>
</html>
