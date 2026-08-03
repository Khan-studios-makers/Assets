<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    die("No asset ID provided.");
}

$noteSuccess = "";
$noteSuccess = "";

// Handle notes update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['notes'])) {
    $newNotes = trim($_POST['notes']);
    $updateStmt = $conn->prepare("UPDATE assets SET notes = ? WHERE id = ?");
    $updateStmt->bind_param("si", $newNotes, $id);
    if ($updateStmt->execute()) {
        $noteSuccess = "Notes updated successfully!";
    }
    $updateStmt->close();
}

$stmt = $conn->prepare("
    SELECT a.*, c.name AS category_name
    FROM assets a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$asset = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$asset) {
    die("Asset not found.");
}

// Get assignment history for this asset
$assignStmt = $conn->prepare("
    SELECT aa.assigned_date, aa.returned_date, aa.assigned_to_type,
           s.full_name AS staff_name, d.name AS department_name
    FROM asset_assignments aa
    LEFT JOIN staff s ON aa.staff_id = s.id
    LEFT JOIN departments d ON aa.department_id = d.id
    WHERE aa.asset_id = ?
    ORDER BY aa.assigned_date DESC
");
$assignStmt->bind_param("i", $id);
$assignStmt->execute();
$assignments = $assignStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$assignStmt->close();

// Get maintenance history for this asset
$maintStmt = $conn->prepare("
    SELECT date_reported, date_resolved, technician, description, cost
    FROM asset_maintenance
    WHERE asset_id = ?
    ORDER BY date_reported DESC
");
$maintStmt->bind_param("i", $id);
$maintStmt->execute();
$maintenance = $maintStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$maintStmt->close();

// Build the QR code URL — encodes a link back to this very page
$currentUrl = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/view.php?id=" . $id;
$qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($currentUrl);
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($asset['tag_number']); ?> - Asset Details</title>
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

        .detail-card {
            background: #ffffff; border-radius: 14px; padding: 35px 40px;
            width: 100%; max-width: 700px; box-shadow: 0 10px 30px rgba(26,26,46,0.1);
            border-top: 5px solid #C9A961; opacity: 0; transform: translateY(20px);
            animation: fadeUp 0.6s ease forwards;
        }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }

        .header-row {
            display: flex; justify-content: space-between; align-items: flex-start;
            margin-bottom: 25px; flex-wrap: wrap; gap: 20px;
        }

        .header-row h1 { color: #1A1A2E; font-size: 24px; margin-bottom: 4px; }
        .header-row .tag { color: #A8843F; font-size: 14px; font-weight: 600; }

        .qr-box {
            text-align: center;
            background: #F5F0E6;
            padding: 12px;
            border-radius: 10px;
        }
        .qr-box img { display: block; }
        .qr-box p { font-size: 10.5px; color: #888; margin-top: 6px; }

        .status-badge {
            display: inline-block; padding: 4px 14px; border-radius: 20px;
            font-size: 12.5px; font-weight: 600; margin-top: 8px;
        }
        .status-Active { background: rgba(40,167,69,0.12); color: #1e7e34; }
        .status-Under-Repair { background: rgba(255,153,0,0.12); color: #b36b00; }
        .status-Retired { background: rgba(176,0,32,0.1); color: #b00020; }
        .status-In-Storage { background: rgba(100,100,100,0.1); color: #555; }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-top: 10px;
        }

        .info-item { border-left: 3px solid #F5F0E6; padding-left: 14px; }
        .info-item .label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #A8843F; font-weight: 600; margin-bottom: 3px; }
        .info-item .value { font-size: 14.5px; color: #1A1A2E; }

        .notes-box {
            margin-top: 25px; padding-top: 20px; border-top: 1px solid #f0ede3;
            font-size: 13.5px; color: #555; line-height: 1.6;
        }

        .history-section {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #f0ede3;
        }

        .section-title {
            font-size: 15px;
            color: #1A1A2E;
            margin-bottom: 12px;
        }

        .history-item {
            background: #F5F0E6;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 10px;
        }

        .history-main {
            font-size: 14px;
            font-weight: 600;
            color: #1A1A2E;
            margin-bottom: 4px;
        }

        .history-dates {
            font-size: 12.5px;
            color: #666;
        }

        .active-tag, .repair-tag {
            background: rgba(40,167,69,0.15);
            color: #1e7e34;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .repair-tag {
            background: rgba(255,153,0,0.15);
            color: #b36b00;
        }

        .empty-note {
            font-size: 13px;
            color: #999;
            font-style: italic;
        }

        .back-link {
            display: inline-block; margin-top: 25px; color: #A8843F;
            text-decoration: none; font-size: 13.5px;
        }
        .back-link:hover { text-decoration: underline; }

        @media print {
            .topbar, .back-link { display: none; }
            body { background: white; }
        }
        .notes-box textarea.notes-textarea {
    width: 100%;
    min-height: 80px;
    margin-top: 10px;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13.5px;
    color: #333;
    resize: vertical;
    outline: none;
    transition: border-color 0.3s ease;
}

.notes-box textarea.notes-textarea:focus {
    border-color: #C9A961;
}

.save-notes-btn {
    margin-top: 8px;
    background-color: #1A1A2E;
    color: white;
    border: none;
    padding: 8px 18px;
    border-radius: 5px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

.save-notes-btn:hover {
    background-color: #A8843F;
}

.note-success {
    color: #1e7e34;
    font-size: 12.5px;
    font-weight: 600;
    margin-left: 8px;
}
    </style>
</head>
<body>
    <div class="topbar">
        <h2>NBL Asset Management</h2>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="detail-card">
            <div class="header-row">
                <div>
                    <h1><?php echo htmlspecialchars($asset['name']); ?></h1>
                    <div class="tag"><?php echo htmlspecialchars($asset['rfid_tag']); ?></div>
                    <?php $badgeClass = str_replace(' ', '-', $asset['status']); ?>
                    <div class="status-badge status-<?php echo $badgeClass; ?>"><?php echo htmlspecialchars($asset['status']); ?></div>
                </div>
                <div class="qr-box">
                    <img src="<?php echo htmlspecialchars($qrImageUrl); ?>" width="130" height="130" alt="QR Code">
                    <p>Scan to view this asset</p>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <div class="label">Category</div>
                    <div class="value"><?php echo htmlspecialchars($asset['category_name'] ?? '—'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label">Serial Number</div>
                    <div class="value"><?php echo htmlspecialchars($asset['serial_number'] ?: '—'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label">Purchase Date</div>
                    <div class="value"><?php echo htmlspecialchars($asset['purchase_date'] ?: '—'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label">Warranty Expiry</div>
                    <div class="value"><?php echo htmlspecialchars($asset['warranty_expiry'] ?: '—'); ?></div>
                </div>
            </div>

            <div class="notes-box">
    <strong>Notes:</strong>
    <?php if ($noteSuccess): ?>
        <span class="note-success">✓ <?php echo htmlspecialchars($noteSuccess); ?></span>
    <?php endif; ?>
    <form method="POST" action="view.php?id=<?php echo $id; ?>">
        <textarea name="notes" class="notes-textarea" placeholder="Add notes about this asset..."><?php echo htmlspecialchars($asset['notes'] ?? ''); ?></textarea>
        <button type="submit" class="save-notes-btn">Save Notes</button>
    </form>
</div>

            <div class="history-section">
                <h2 class="section-title">📋 Assignment History</h2>
                <?php if (!empty($assignments)): ?>
                    <?php foreach ($assignments as $a): ?>
                        <div class="history-item">
                            <div class="history-main">
                                <?php echo $a['assigned_to_type'] === 'staff'
                                    ? htmlspecialchars($a['staff_name'] ?? 'Unknown Staff')
                                    : htmlspecialchars($a['department_name'] ?? 'Unknown Department') . ' (Department)'; ?>
                            </div>
                            <div class="history-dates">
                                Assigned: <?php echo htmlspecialchars($a['assigned_date']); ?>
                                <?php if ($a['returned_date']): ?>
                                    &nbsp;→&nbsp; Returned: <?php echo htmlspecialchars($a['returned_date']); ?>
                                <?php else: ?>
                                    &nbsp;<span class="active-tag">Still Active</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty-note">No assignment history for this asset yet.</p>
                <?php endif; ?>
            </div>

            <div class="history-section">
                <h2 class="section-title">🔧 Maintenance History</h2>
                <?php if (!empty($maintenance)): ?>
                    <?php foreach ($maintenance as $m): ?>
                        <div class="history-item">
                            <div class="history-main"><?php echo htmlspecialchars($m['description']); ?></div>
                            <div class="history-dates">
                                Reported: <?php echo htmlspecialchars($m['date_reported']); ?>
                                <?php if ($m['date_resolved']): ?>
                                    &nbsp;→&nbsp; Resolved: <?php echo htmlspecialchars($m['date_resolved']); ?>
                                <?php else: ?>
                                    &nbsp;<span class="repair-tag">Still Under Repair</span>
                                <?php endif; ?>
                                <?php if ($m['technician']): ?>
                                    &nbsp;·&nbsp; Technician: <?php echo htmlspecialchars($m['technician']); ?>
                                <?php endif; ?>
                                <?php if ($m['cost'] !== null): ?>
                                    &nbsp;·&nbsp; Cost: <?php echo number_format($m['cost'], 2); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty-note">No maintenance history for this asset yet.</p>
                <?php endif; ?>
            </div>

            <a href="list.php" class="back-link">← Back to Assets</a>
        </div>
    </div>
</body>
</html>