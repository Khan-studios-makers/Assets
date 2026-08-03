<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';
require_once '../includes/audit_log.php';

$success = "";
$error = "";

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name");
$preselectedCategory = $_GET['category'] ?? null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $rfid_tag = trim($_POST['rfid_tag']);
    $name = trim($_POST['name']);
    $category_id = $_POST['category_id'];
    $serial_number = trim($_POST['serial_number']);
    $purchase_cost = $_POST['purchase_cost'] !== '' ? $_POST['purchase_cost'] : NULL;
    $useful_life_years = $_POST['useful_life_years'] !== '' ? $_POST['useful_life_years'] : NULL;
    $residual_value = $_POST['residual_value'] !== '' ? $_POST['residual_value'] : 0;
    $purchase_date = $_POST['purchase_date'] ?: NULL;
    $warranty_expiry = $_POST['warranty_expiry'] ?: NULL;
    $status = $_POST['status'];
    $notes = trim($_POST['notes']);

    $stmt = $conn->prepare("INSERT INTO assets (rfid_tag, name, category_id, serial_number, purchase_cost, useful_life_years, residual_value, purchase_date, warranty_expiry, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt->bind_param("ssisdiissss", $rfid_tag, $name, $category_id, $serial_number, $purchase_cost, $useful_life_years, $residual_value, $purchase_date, $warranty_expiry, $status, $notes);

        if ($stmt->execute()) {
    $success = "Asset \"$name\" ($rfid_tag) added successfully!";
    write_audit_log($conn, 'created', 'asset', $conn->insert_id, "Created asset $rfid_tag ($name)", null, ['rfid_tag' => $rfid_tag, 'name' => $name, 'status' => $status]);
    $preselectedCategory = $category_id; // keep the dropdown correct after a successful save too

        } else {
            if ($conn->errno === 1062) {
                $error = "That RFID Tag already exists. Please use a unique tag.";
            } else {
                $error = "Error: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Asset - NBL Asset Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background-color: #F5F0E6;
        }

        .topbar {
            background-color: #1A1A2E;
            color: white;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
            flex-wrap: wrap;
            gap: 10px;
        }

        .topbar h2 { margin: 0; color: #C9A961; letter-spacing: 0.5px; }

        .topbar .nav-links a {
            color: #ddd;
            text-decoration: none;
            margin-right: 20px;
            font-size: 14px;
            transition: color 0.2s ease;
        }

        .topbar .nav-links a:hover { color: #C9A961; }

        .topbar .logout {
            color: white;
            background-color: #A8843F;
            padding: 8px 18px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }

        .topbar .logout:hover { background-color: #C9A961; }

        .main {
            padding: 40px;
            display: flex;
            justify-content: center;
        }

        .form-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 35px 40px;
            width: 100%;
            max-width: 620px;
            box-shadow: 0 10px 30px rgba(26,26,46,0.1);
            border-top: 5px solid #C9A961;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeUp 0.6s ease forwards;
        }

        @keyframes fadeUp {
            to { opacity: 1; transform: translateY(0); }
        }

        .form-card h2 { color: #1A1A2E; margin-bottom: 5px; }
        .form-card .sub { color: #999; font-size: 13px; margin-bottom: 25px; }

        .row { display: flex; gap: 20px; }

        .field {
            position: relative;
            margin-bottom: 24px;
            flex: 1;
        }

        .field input,
        .field select,
        .field textarea {
            width: 100%;
            padding: 13px 12px 8px 12px;
            border: none;
            border-bottom: 2px solid #ddd;
            background: transparent;
            font-size: 14.5px;
            outline: none;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }

        .field textarea { resize: vertical; min-height: 60px; }

        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            border-bottom-color: #C9A961;
        }

        .field label {
            position: absolute;
            left: 12px;
            top: 13px;
            color: #999;
            font-size: 14.5px;
            pointer-events: none;
            transition: all 0.2s ease;
            background: white;
        }

        .field input:focus + label,
        .field input:not(:placeholder-shown) + label {
            top: -8px;
            font-size: 11.5px;
            color: #A8843F;
        }

        .field .static-label {
            display: block;
            position: static;
            font-size: 12px;
            color: #A8843F;
            margin-bottom: 6px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        button {
            width: 100%;
            padding: 14px;
            background-color: #1A1A2E;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.15s ease, box-shadow 0.3s ease;
        }

        button:hover { background-color: #A8843F; box-shadow: 0 8px 20px rgba(168,132,63,0.3); }
        button:active { transform: scale(0.98); }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 13.5px;
            margin-bottom: 20px;
            animation: shake 0.4s ease;
        }

        .alert.success { background: rgba(40,167,69,0.1); color: #1e7e34; }
        .alert.error { background: rgba(176,0,32,0.08); color: #b00020; }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }

        @media (max-width: 700px) {
            .row { flex-direction: column; gap: 0; }
            .form-card { padding: 25px 20px; margin: 0 15px; }
            .main { padding: 20px; }
            .topbar { padding: 15px 20px; }
            .topbar .nav-links a { margin-right: 12px; font-size: 13px; }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h2>NBL Asset Management</h2>
        <div class="nav-links">
            <a href="../dashboard.php">Dashboard</a>
            <a href="list.php">All Assets</a>
            <a href="add.php">Add Asset</a>
            <a href="../maintenance/lists.php">Maintenance</a>
         <a href="../assignments/lists.php">Assignments</a>
         <a href="../reports/index.php">Reports</a>
          <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
        <a href="../technicians/list.php">Technicians</a>
    <?php endif; ?>
         <a href="../logout.php" class="logout">Logout</a>
        </div>
    </div>

    <div class="main">
        <div class="form-card">
            <h2>Add New Asset</h2>
            <p class="sub">Register a new IT asset into the system</p>

            <?php if ($success): ?>
                <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="add.php">
                <div class="row">
                    <div class="field">
                        <input type="text" name="rfid_tag" placeholder=" " required>
                        <label>RFID Tag (e.g. NBL-LAP-001)</label>
                    </div>
                    <div class="field">
                        <input type="text" name="name" placeholder=" " required>
                        <label>Asset Name</label>
                    </div>
                </div>

                <div class="row">
                    <div class="field">
                        <span class="static-label">Category</span>
                      <select name="category_id" required>
    <option value="">-- Select Category --</option>
    <?php while ($cat = $categories->fetch_assoc()): ?>
        <option value="<?php echo $cat['id']; ?>" <?php echo ($preselectedCategory == $cat['id']) ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($cat['name']); ?>
        </option>
    <?php endwhile; ?>
</select>  
                    </div>
                    <div class="field">
                        <span class="static-label">Status</span>
                        <select name="status" required>
                            <option value="Active">Active</option>
                            <option value="Needs Attention">Needs Attention</option>
                            <option value="Under Repair">Under Repair</option>
                            <option value="Retired">Retired</option>
                            <option value="In Storage">In Storage</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <input type="text" name="serial_number" placeholder=" ">
                    <label>Serial Number</label>
                </div>
                <div class="row"><div class="field"><input type="number" step="0.01" min="0" name="purchase_cost" placeholder=" "><label>Purchase Cost (UGX)</label></div><div class="field"><input type="number" min="1" name="useful_life_years" placeholder=" "><label>Useful Life (Years)</label></div></div>
                <div class="field"><input type="number" step="0.01" min="0" name="residual_value" placeholder=" "><label>Residual Value (UGX)</label></div>

                <div class="row">
                    <div class="field">
                        <span class="static-label">Purchase Date</span>
                        <input type="date" name="purchase_date">
                    </div>
                    <div class="field">
                        <span class="static-label">Warranty Expiry</span>
                        <input type="date" name="warranty_expiry">
                    </div>
                </div>

                <div class="field">
                    <span class="static-label">Notes (optional)</span>
                    <textarea name="notes" placeholder="Add any extra details about this asset..." rows="3"></textarea>
                </div>

                <button type="submit">Save Asset</button>
            </form>
        </div>
    </div>
</body>
</html>
