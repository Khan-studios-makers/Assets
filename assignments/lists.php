<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

$query = "SELECT 
            aa.id, 
            a.rfid_tag, 
            a.name AS asset_name,
            aa.assigned_to_type,
            s.full_name AS staff_name,
            d.name AS department_name,
            aa.assigned_date,
            aa.returned_date
          FROM asset_assignments aa
          JOIN assets a ON aa.asset_id = a.id
          LEFT JOIN staff s ON aa.staff_id = s.id
          LEFT JOIN departments d ON aa.department_id = d.id
          ORDER BY aa.assigned_date DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Assignments - NBL Asset Management</title>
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
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 25px; opacity: 0; transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards; flex-wrap: wrap; gap: 12px;
        }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }
        .page-header h2 { color: #1A1A2E; }

        .add-btn {
            background-color: #1A1A2E; color: white; text-decoration: none; padding: 11px 22px;
            border-radius: 6px; font-size: 14px; font-weight: 600;
            transition: background-color 0.3s ease, transform 0.15s ease;
        }
        .add-btn:hover { background-color: #A8843F; }
        .add-btn:active { transform: scale(0.97); }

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

        .type-badge {
            padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; white-space: nowrap;
        }
        .type-staff { background: rgba(26,26,46,0.08); color: #1A1A2E; }
        .type-department { background: rgba(201,169,97,0.15); color: #A8843F; }

        .status-tag {
            padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;
        }
        .status-active-assignment { background: rgba(40,167,69,0.12); color: #1e7e34; }
        .status-returned { background: rgba(100,100,100,0.1); color: #555; }

        .return-link {
            color: #A8843F;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }
        .return-link:hover {
            color: #b00020;
            text-decoration: underline;
        }

        .empty-state { text-align: center; padding: 60px 20px; color: #999; }

        @media (max-width: 700px) {
            .main { padding: 20px; }
            .topbar { padding: 15px 20px; }
            .topbar .nav-links a { margin-right: 12px; font-size: 13px; }
            .table-card { overflow-x: auto; }
            table { min-width: 700px; }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h2>NBL Asset Management</h2>
        <div class="nav-links">
            <a href="../dashboard.php">Dashboard</a>
            <a href="../assets/category.php">All Assets</a>
            <a href="../assets/add.php">Add Asset</a>
            <a href="lists.php">Assignments</a>
            <a href="assign.php">Assign Asset</a>
            <a href="../maintenance/lists.php">Maintenance</a>
            <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
        <a href="../technicians/list.php">Technicians</a>
    <?php endif; ?>
            <a href="../reports/index.php">Reports</a>   
        </div>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="page-header">
            <h2>Asset Assignments</h2>
            <a href="assign.php" class="add-btn">+ Assign Asset</a>
        </div>

        <div class="table-card">
            <?php if ($result && $result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>RFID Tag</th>
                            <th>Asset</th>
                            <th>Type</th>
                            <th>Assigned To</th>
                            <th>Assigned Date</th>
                            <th>Returned Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['rfid_tag']); ?></td>
                                <td><?php echo htmlspecialchars($row['asset_name']); ?></td>
                                <td>
                                    <span class="type-badge type-<?php echo $row['assigned_to_type']; ?>">
                                        <?php echo ucfirst($row['assigned_to_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($row['staff_name'] ?? $row['department_name'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($row['assigned_date']); ?></td>
                                <td><?php echo htmlspecialchars($row['returned_date'] ?: '—'); ?></td>
                                <td>
                                    <?php if ($row['returned_date']): ?>
                                        <span class="status-tag status-returned">Returned</span>
                                    <?php else: ?>
                                        <span class="status-tag status-active-assignment">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$row['returned_date']): ?>
                                        <a href="return.php?id=<?php echo $row['id']; ?>" class="return-link" onclick="return confirm('Mark this asset as returned?');">Mark Returned</a>
                                    <?php else: ?>
                                        <span style="color:#ccc;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No assignments yet.</p>
                    <p style="margin-top:8px;"><a href="assign.php" style="color:#A8843F;">Assign your first asset →</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>