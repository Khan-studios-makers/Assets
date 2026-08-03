<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';
require_once '../includes/audit_log.php';
require_once '../includes/notifications.php';

$success = "";
$error = "";

// Only show assets that aren't currently assigned (simple version: show all for now, we can refine later)
$assets = $conn->query("SELECT id, rfid_tag, name FROM assets WHERE status = 'Active' ORDER BY name");
$staff = $conn->query("SELECT id, full_name FROM staff ORDER BY full_name");
$departments = $conn->query("SELECT id, name FROM departments ORDER BY name");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $asset_id = $_POST['asset_id'];
    $assigned_to_type = $_POST['assigned_to_type'];
    $staff_id = ($assigned_to_type === 'staff') ? $_POST['staff_id'] : NULL;
    $department_id = ($assigned_to_type === 'department') ? $_POST['department_id'] : NULL;
    $assigned_date = $_POST['assigned_date'];
    $assigned_by = $_SESSION['user_id'];

    $stmt = $conn->prepare("INSERT INTO asset_assignments (asset_id, assigned_to_type, staff_id, department_id, assigned_date, assigned_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isiisi", $asset_id, $assigned_to_type, $staff_id, $department_id, $assigned_date, $assigned_by);

    if ($stmt->execute()) {
        $success = "Asset assigned successfully!";
        $assignment_id = $conn->insert_id;
        $asset_stmt = $conn->prepare('SELECT rfid_tag, name FROM assets WHERE id = ?');
        $asset_stmt->bind_param('i', $asset_id); $asset_stmt->execute();
        $asset = $asset_stmt->get_result()->fetch_assoc(); $asset_stmt->close();
        write_audit_log($conn, 'assigned', 'assignment', $assignment_id, 'Assigned asset ' . ($asset['rfid_tag'] ?? ('#' . $asset_id)), null, ['asset_id' => (int) $asset_id, 'assigned_to_type' => $assigned_to_type, 'staff_id' => $staff_id, 'department_id' => $department_id, 'assigned_date' => $assigned_date]);
        if ($staff_id) { $contact = $conn->query('SELECT email, phone FROM staff WHERE id = ' . (int)$staff_id)->fetch_assoc(); $message = 'Asset ' . ($asset['rfid_tag'] ?? $asset_id) . ' has been assigned to you on ' . $assigned_date . '.'; queue_notification($conn, 'email', $contact['email'] ?? '', 'Asset assignment', $message, 'assignment', 'assignment', $assignment_id); queue_notification($conn, 'sms', $contact['phone'] ?? '', 'Asset assignment', $message, 'assignment', 'assignment', $assignment_id); }
    } else {
        $error = "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Assign Asset - NBL Asset Management</title>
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

        .field { position: relative; margin-bottom: 22px; }

        .field select, .field input {
            width: 100%; padding: 12px; border: none; border-bottom: 2px solid #ddd;
            background: transparent; font-size: 14.5px; outline: none; transition: border-color 0.3s ease; font-family: inherit;
        }
        .field select:focus, .field input:focus { border-bottom-color: #C9A961; }

        .static-label {
            display: block; font-size: 12px; color: #A8843F; margin-bottom: 6px;
            font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;
        }

        .toggle-group {
            display: flex; gap: 10px; margin-bottom: 22px;
        }

        .toggle-option {
            flex: 1; text-align: center; padding: 12px; border: 2px solid #ddd; border-radius: 8px;
            cursor: pointer; font-size: 14px; font-weight: 600; color: #777; transition: all 0.25s ease;
        }

        .toggle-option.active {
            border-color: #C9A961; background: rgba(201,169,97,0.1); color: #A8843F;
        }

        .conditional-field { display: none; }
        .conditional-field.show { display: block; }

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
            <a href="../assignments/lists.php">Assignments</a>
            <a href="../assets/add.php">Add Asset</a>
            <a href="assign.php">Assign Asset</a>
            <a href="../maintenance/lists.php">Maintenance</a>
            <a href="../reports/index.php">Reports</a>
            <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
        <a href="../technicians/list.php">Technicians</a>
    <?php endif; ?>
        </div>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="form-card">
            <h2>Assign Asset</h2>
            <p class="sub">Assign an asset to a staff member or a department</p>

            <?php if ($success): ?><div class="alert success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <form method="POST" action="assign.php" id="assignForm">
                <div class="field">
                    <span class="static-label">Asset</span>
                    <select name="asset_id" required>
                        <option value="">-- Select Asset --</option>s
                        <?php while ($a = $assets->fetch_assoc()): ?>
                            <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['rfid_tag'] . ' - ' . $a['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <span class="static-label">Assign To</span>
                <div class="toggle-group">
                    <div class="toggle-option active" data-type="staff" onclick="selectType('staff')">Staff Member</div>
                    <div class="toggle-option" data-type="department" onclick="selectType('department')">Department</div>
                </div>
                <input type="hidden" name="assigned_to_type" id="assigned_to_type" value="staff">

                <div class="field conditional-field show" id="staffField">
                    <span class="static-label">Staff Member</span>
                    <select name="staff_id" id="staff_id">
                        <option value="">-- Select Staff --</option>
                        <?php while ($s = $staff->fetch_assoc()): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['full_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="field conditional-field" id="deptField">
                    <span class="static-label">Department</span>
                    <select name="department_id" id="department_id">
                        <option value="">-- Select Department --</option>
                        <?php while ($d = $departments->fetch_assoc()): ?>
                            <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="field">
                    <span class="static-label">Assigned Date</span>
                    <input type="date" name="assigned_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <button type="submit">Assign Asset</button>
            </form>
        </div>
    </div>

    <script>
        function selectType(type) {
            document.getElementById('assigned_to_type').value = type;

            document.querySelectorAll('.toggle-option').forEach(el => el.classList.remove('active'));
            document.querySelector(`.toggle-option[data-type="${type}"]`).classList.add('active');

            if (type === 'staff') {
                document.getElementById('staffField').classList.add('show');
                document.getElementById('deptField').classList.remove('show');
            } else {
                document.getElementById('deptField').classList.add('show');
                document.getElementById('staffField').classList.remove('show');
            }
        }
    </script>
</body>
</html>
