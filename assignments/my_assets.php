<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

// Get this user's staff_id
$userCheck = $conn->prepare("SELECT staff_id FROM users WHERE id = ?");
$userCheck->bind_param("i", $_SESSION['user_id']);
$userCheck->execute();
$userRow = $userCheck->get_result()->fetch_assoc();
$userCheck->close();

$staffId = $userRow['staff_id'] ?? null;
$assignments = [];

if ($staffId) {
    $stmt = $conn->prepare("
        SELECT a.rfid_tag, a.name AS asset_name, aa.assigned_date, aa.returned_date
        FROM asset_assignments aa
        JOIN assets a ON aa.asset_id = a.id
        WHERE aa.staff_id = ?
        ORDER BY aa.assigned_date DESC
    ");
    $stmt->bind_param("i", $staffId);
    $stmt->execute();
    $assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Assets - NBL Asset Management</title>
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

        .main { padding: 40px; }

        .page-header {
            margin-bottom: 25px; opacity: 0; transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards;
        }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }
        .page-header h2 { color: #1A1A2E; margin-bottom: 4px; }
        .page-header p { color: #888; font-size: 13.5px; }

        .table-card {
            background: #ffffff; border-radius: 10px; box-shadow: 0 5px 20px rgba(26,26,46,0.08);
            overflow: hidden; opacity: 0; transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards 0.15s;
        }

        table { width: 100%; border-collapse: collapse; }
        thead { background-color: #1A1A2E; }
        thead th {
            color: #C9A961; text-align: left; padding: 14px 18px; font-size: 13px;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        tbody td { padding: 14px 18px; border-bottom: 1px solid #f0ede3; font-size: 14px; color: #333; }
        tbody tr { transition: background-color 0.2s ease; }
        tbody tr:hover { background-color: #F5F0E6; }

        .status-tag { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-active-assignment { background: rgba(40,167,69,0.12); color: #1e7e34; }
        .status-returned { background: rgba(100,100,100,0.1); color: #555; }

        .empty-state { text-align: center; padding: 60px 20px; color: #999; }

        @media (max-width: 700px) {
            .main { padding: 20px; }
            .topbar { padding: 15px 20px; }
            .topbar .nav-links a { margin-right: 12px; font-size: 13px; }
            .table-card { overflow-x: auto; }
            table { min-width: 600px; }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h2>NBL Asset Management</h2>
        <div class="nav-links">
            <a href="../dashboard.php">Dashboard</a>
            <a href="../assets/category.php">All Assets</a>
            <a href="../assignment/lists.php">Assignments</a>
            <a href="../maintenance/lists.php">Maintenance</a>
            <a href="../technicians/list.php">Technicians</a>
            <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
        <a href="../technicians/list.php">Technicians</a>
    <?php endif; ?>
            <a href="../reports/index.php">Reports</a>
        </div>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="page-header">
            <h2>My Assets</h2>
            <p>Assets currently or previously assigned to you</p>
        </div>

        <div class="table-card">
            <?php if (!empty($assignments)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>RFID Tag</th>
                            <th>Asset</th>
                            <th>Assigned Date</th>
                            <th>Returned Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['rfid_tag']); ?></td>
                                <td><?php echo htmlspecialchars($row['asset_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['assigned_date']); ?></td>
                                <td><?php echo htmlspecialchars($row['returned_date'] ?: '—'); ?></td>
                                <td>
                                    <?php if ($row['returned_date']): ?>
                                        <span class="status-tag status-returned">Returned</span>
                                    <?php else: ?>
                                        <span class="status-tag status-active-assignment">Active</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>You have no assets assigned to you yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>