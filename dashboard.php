<?php
require_once 'includes/auth_check.php';
require_once 'Config/db.php';

// Get asset counts by status
$totalResult = $conn->query("SELECT COUNT(*) AS total FROM assets");
$total = $totalResult->fetch_assoc()['total'];

$activeResult = $conn->query("SELECT COUNT(*) AS total FROM assets WHERE status = 'Active'");
$active = $activeResult->fetch_assoc()['total'];

$repairResult = $conn->query("SELECT COUNT(*) AS total FROM assets WHERE status = 'Under Repair'");
$repair = $repairResult->fetch_assoc()['total'];

$storageResult = $conn->query("SELECT COUNT(*) AS total FROM assets WHERE status = 'In Storage'");
$storage = $storageResult->fetch_assoc()['total'];

// Get all assets currently under repair, with their latest progress note
$underRepairQuery = "
    SELECT a.id AS asset_id, a.rfid_tag, a.name AS asset_name, m.description, m.work_progress, m.technician, m.progress_updated_at, m.date_reported
    FROM asset_maintenance m
    JOIN assets a ON m.asset_id = a.id
    WHERE m.date_resolved IS NULL
    ORDER BY m.date_reported DESC
";
$underRepairResult = $conn->query($underRepairQuery);
$underRepairAssets = $underRepairResult->fetch_all(MYSQLI_ASSOC);

// Check if the logged-in user has any active asset assignments
$myAssignments = [];
if (!empty($_SESSION['user_id'])) {
    $userCheck = $conn->prepare("SELECT staff_id FROM users WHERE id = ?");
    $userCheck->bind_param("i", $_SESSION['user_id']);
    $userCheck->execute();
    $userRow = $userCheck->get_result()->fetch_assoc();
    $userCheck->close();

    if (!empty($userRow['staff_id'])) {
        $assignStmt = $conn->prepare("
            SELECT a.rfid_tag, a.name, aa.assigned_date
            FROM asset_assignments aa
            JOIN assets a ON aa.asset_id = a.id
            WHERE aa.staff_id = ? AND aa.returned_date IS NULL
        ");
        $assignStmt->bind_param("i", $userRow['staff_id']);
        $assignStmt->execute();
        $myAssignments = $assignStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $assignStmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - NBL Asset Management</title>
    <style>
        * { box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background-color: #F5F0E6;
            margin: 0;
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

        .main { padding: 35px; }

        .welcome-banner {
            background: linear-gradient(120deg, #1A1A2E, #2b2b4d);
            color: white;
            padding: 25px 30px;
            border-radius: 10px;
            border-left: 5px solid #C9A961;
            margin-bottom: 25px;
            opacity: 0;
            transform: translateY(15px);
            animation: fadeUp 0.6s ease forwards;
        }

        .welcome-banner h1 { margin: 0 0 5px 0; font-size: 22px; }
        .welcome-banner p { margin: 0; color: #C9A961; font-size: 14px; }

        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }

        .notify-banner {
            background: rgba(201,169,97,0.12);
            border-left: 5px solid #C9A961;
            border-radius: 8px;
            padding: 18px 22px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            align-items: flex-start;
            opacity: 0;
            transform: translateY(15px);
            animation: fadeUp 0.6s ease forwards 0.15s;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.25s ease, transform 0.15s ease;
        }

        .notify-banner:hover {
            background: rgba(201,169,97,0.2);
            transform: translateY(-2px);
        }

        .notify-banner:active { transform: scale(0.99); }

        .notify-icon { font-size: 22px; }

        .notify-text strong {
            color: #1A1A2E;
            display: block;
            margin-bottom: 6px;
            font-size: 14.5px;
        }

        .notify-text ul {
            margin: 0;
            padding-left: 20px;
            color: #555;
            font-size: 13.5px;
        }

        .notify-text li { margin-bottom: 3px; }

        .notify-text .tap-hint {
            display: inline-block;
            margin-top: 8px;
            color: #A8843F;
            font-size: 12.5px;
            font-weight: 600;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: #ffffff;
            border-radius: 10px;
            padding: 22px;
            box-shadow: 0 3px 12px rgba(26,26,46,0.08);
            border-top: 4px solid #C9A961;
            opacity: 0;
            transform: translateY(15px);
            animation: fadeUp 0.6s ease forwards;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            text-decoration: none;
            display: block;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(26,26,46,0.15);
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        .stat-card .icon { font-size: 26px; margin-bottom: 10px; }
        .stat-card .number { font-size: 28px; font-weight: bold; color: #1A1A2E; }
        .stat-card .label { font-size: 13px; color: #777; margin-top: 4px; }

        .panel {
            background-color: #ffffff;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 3px 12px rgba(26,26,46,0.08);
            opacity: 0;
            transform: translateY(15px);
            animation: fadeUp 0.6s ease forwards;
            animation-delay: 0.5s;
        }

        .panel h3 {
            margin-top: 0;
            color: #1A1A2E;
            border-bottom: 2px solid #F5F0E6;
            padding-bottom: 10px;
        }

        .placeholder-text { color: #999; font-size: 14px; }

        .repair-item {
            background: #F5F0E6;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 12px;
            border-left: 4px solid #C9A961;
            display: block;
            text-decoration: none;
            color: inherit;
            transition: background-color 0.2s ease, transform 0.15s ease;
        }

        .repair-item:hover {
            background: #efe6d0;
            transform: translateY(-2px);
        }

        .repair-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }

        .repair-header strong {
            color: #1A1A2E;
            font-size: 14.5px;
        }

        .repair-tag-small {
            background: rgba(26,26,46,0.08);
            color: #1A1A2E;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 10px;
            border-radius: 12px;
        }

        .repair-issue {
            font-size: 13px;
            color: #666;
            margin-bottom: 6px;
        }

        .repair-progress {
            font-size: 13px;
            color: #1A1A2E;
            background: white;
            padding: 8px 12px;
            border-radius: 6px;
        }

        .repair-progress.no-update {
            color: #999;
            font-style: italic;
        }

        .repair-updated {
            color: #999;
            font-size: 11px;
            display: block;
            margin-top: 3px;
        }

        .repair-tech {
            font-size: 12px;
            color: #888;
            margin-top: 6px;
        }

        @media (max-width: 700px) {
            .main { padding: 20px; }
            .topbar { padding: 15px 20px; }
            .topbar .nav-links a { margin-right: 12px; font-size: 13px; }
            .notify-banner { flex-direction: column; gap: 8px; padding: 15px 18px; }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h2>NBL Asset Management</h2>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="assets/category.php">All Assets</a>
            <a href="assignments/lists.php">Assignments</a>
            <a href="maintenance/lists.php">Maintenance</a>
            <a href="reports/index.php">Reports</a>
            <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
                <a href="technicians/list.php">Technicians</a>
            <?php endif; ?>
            <?php if ($_SESSION['role'] === 'Admin'): ?>
    <a href="audit/index.php">Audit Log</a>
<?php endif; ?>
        </div>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="welcome-banner">
            <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?> 👋</h1>
            <p>Here's what's happening with your IT assets today.</p>
        </div>

        <?php if (!empty($myAssignments)): ?>
        <a href="assignments/my_assets.php" class="notify-banner">
            <div class="notify-icon">📢</div>
            <div class="notify-text">
                <strong>You have <?php echo count($myAssignments); ?> asset<?php echo count($myAssignments) > 1 ? 's' : ''; ?> assigned to you:</strong>
                <ul>
                    <?php foreach ($myAssignments as $a): ?>
                        <li><?php echo htmlspecialchars($a['name']); ?> (<?php echo htmlspecialchars($a['rfid_tag']); ?>) — since <?php echo htmlspecialchars($a['assigned_date']); ?></li>
                    <?php endforeach; ?>
                </ul>
                <span class="tap-hint">Tap to view all →</span>
            </div>
        </a>
        <?php endif; ?>

        <div class="stats-grid">
            <a href="assets/category.php" class="stat-card">
    <div class="icon">💻</div>
    <div class="number"><?php echo $total; ?></div>
    <div class="label">Total Assets</div>
</a>
<a href="assets/list.php?status=Active" class="stat-card">
    <div class="icon">✅</div>
    <div class="number"><?php echo $active; ?></div>
    <div class="label">Active Assets</div>
</a>
<a href="assets/list.php?status=Under+Repair" class="stat-card">
    <div class="icon">🔧</div>
    <div class="number"><?php echo $repair; ?></div>
    <div class="label">Under Repair</div>
</a>
<a href="assets/list.php?status=In+Storage" class="stat-card">
    <div class="icon">📦</div>
    <div class="number"><?php echo $storage; ?></div>
    <div class="label">In Storage</div>
            </a>
        </div>

        <div class="panel">
            <h3>🔧 Assets Currently Under Repair</h3>
            <?php if (!empty($underRepairAssets)): ?>
                <?php foreach ($underRepairAssets as $r): ?>
                    <a href="assets/view.php?id=<?php echo $r['asset_id']; ?>" class="repair-item">
                        <div class="repair-header">
                            <strong><?php echo htmlspecialchars($r['asset_name']); ?></strong>
                            <span class="repair-tag-small"><?php echo htmlspecialchars($r['rfid_tag']); ?></span>
                        </div>
                        <div class="repair-issue">Issue: <?php echo htmlspecialchars($r['description']); ?></div>
                        <?php if (!empty($r['work_progress'])): ?>
                            <div class="repair-progress">
                                📋 <?php echo htmlspecialchars($r['work_progress']); ?>
                                <span class="repair-updated">
                                    (updated <?php echo $r['progress_updated_at'] ? date('M j, g:ia', strtotime($r['progress_updated_at'])) : '—'; ?>)
                                </span>
                            </div>
                        <?php else: ?>
                            <div class="repair-progress no-update">No progress update yet.</div>
                        <?php endif; ?>
                        <?php if ($r['technician']): ?>
                            <div class="repair-tech">Technician: <?php echo htmlspecialchars($r['technician']); ?></div>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="placeholder-text">No assets are currently under repair. 🎉</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>