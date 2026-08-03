<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    die("No maintenance record ID provided.");
}

$success = "";
$error = "";

// Handle the progress update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $work_progress = trim($_POST['work_progress']);

    $stmt = $conn->prepare("UPDATE asset_maintenance SET work_progress = ?, progress_updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $work_progress, $id);

    if ($stmt->execute()) {
        $success = "Work progress updated successfully!";
    } else {
        $error = "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch the current maintenance record + asset info
$stmt = $conn->prepare("
    SELECT m.*, a.name AS asset_name, a.rfid_tag
    FROM asset_maintenance m
    JOIN assets a ON m.asset_id = a.id
    WHERE m.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$record) {
    die("Maintenance record not found.");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Update Progress - NBL Asset Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #F5F0E6; }

        .topbar {
            background-color: #1A1A2E; color: white; padding: 18px 30px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15); flex-wrap: wrap; gap: 10px;
        }
        .topbar h2 { margin: 0; color: #C9A961; letter-spacing: 0.5px; }
        .topbar .logout { color: white; background-color: #A8843F; padding: 8px 18px; border-radius: 5px; text-decoration: none; font-size: 14px; }

        .main { padding: 40px; display: flex; justify-content: center; }

        .form-card {
            background: #ffffff; border-radius: 12px; padding: 35px 40px;
            width: 100%; max-width: 600px; box-shadow: 0 10px 30px rgba(26,26,46,0.1);
            border-top: 5px solid #C9A961; opacity: 0; transform: translateY(20px);
            animation: fadeUp 0.6s ease forwards;
        }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }

        .form-card h2 { color: #1A1A2E; margin-bottom: 5px; }
        .form-card .sub { color: #999; font-size: 13px; margin-bottom: 20px; }

        .asset-info {
            background: #F5F0E6;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 20px;
            font-size: 13.5px;
            color: #555;
        }
        .asset-info strong { color: #1A1A2E; }

        .field { margin-bottom: 20px; }

        .static-label {
            display: block; font-size: 12px; color: #A8843F; margin-bottom: 6px;
            font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;
        }

        textarea {
            width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px;
            font-family: inherit; font-size: 14px; min-height: 100px; outline: none;
            transition: border-color 0.3s ease; resize: vertical;
        }
        textarea:focus { border-color: #C9A961; }

        button {
            width: 100%; padding: 13px; background-color: #1A1A2E; color: white;
            border: none; border-radius: 6px; cursor: pointer; font-size: 15px;
            font-weight: 600; transition: background-color 0.3s ease;
        }
        button:hover { background-color: #A8843F; }

        .alert {
            padding: 12px 16px; border-radius: 6px; font-size: 13.5px; margin-bottom: 18px;
        }
        .alert.success { background: rgba(40,167,69,0.1); color: #1e7e34; }
        .alert.error { background: rgba(176,0,32,0.08); color: #b00020; }

        .back-link {
            display: inline-block; margin-top: 18px; color: #A8843F;
            text-decoration: none; font-size: 13.5px;
        }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="topbar">
        <h2>NBL Asset Management</h2>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="form-card">
            <h2>Update Work Progress</h2>
            <p class="sub">Let everyone know where things stand on this repair</p>

            <div class="asset-info">
                <strong><?php echo htmlspecialchars($record['asset_name']); ?></strong>
                (<?php echo htmlspecialchars($record['rfid_tag']); ?>)<br>
                Issue: <?php echo htmlspecialchars($record['description']); ?>
            </div>

            <?php if ($success): ?><div class="alert success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <form method="POST" action="update_progress.php?id=<?php echo $id; ?>">
                <div class="field">
                    <span class="static-label">Work Progress</span>
                    <textarea name="work_progress" placeholder="e.g. Diagnosed faulty RAM, waiting for replacement part..."><?php echo htmlspecialchars($record['work_progress'] ?? ''); ?></textarea>
                </div>
                <button type="submit">Save Progress Update</button>
            </form>

            <a href="lists.php" class="back-link">← Back to Maintenance</a>
        </div>
    </div>
</body>
</html>