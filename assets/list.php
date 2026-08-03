<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

$categoryFilter = $_GET['category'] ?? null;
$statusFilter = $_GET['status'] ?? null;
$categoryName = null;

$conditions = [];
$params = [];
$paramTypes = "";

if ($categoryFilter) {
    $conditions[] = "a.category_id = ?";
    $params[] = $categoryFilter;
    $paramTypes .= "i";
}

if ($statusFilter) {
    $conditions[] = "a.status = ?";
    $params[] = $statusFilter;
    $paramTypes .= "s";
}

$whereClause = count($conditions) > 0 ? "WHERE " . implode(" AND ", $conditions) : "";

$query = "SELECT a.id, a.rfid_tag, a.name, c.name AS category, a.status, a.serial_number, a.warranty_expiry
          FROM assets a
          LEFT JOIN categories c ON a.category_id = c.id
          $whereClause
          ORDER BY a.created_at DESC";

if (count($params) > 0) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}

if ($categoryFilter) {
    $nameStmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
    $nameStmt->bind_param("i", $categoryFilter);
    $nameStmt->execute();
    $categoryName = $nameStmt->get_result()->fetch_assoc()['name'] ?? null;
    $nameStmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Assets - NBL Asset Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #F5F0E6; }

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

        .main { padding: 40px; }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            opacity: 0;
            transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards;
            flex-wrap: wrap;
            gap: 12px;
        }

        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }

        .page-header h2 { color: #1A1A2E; }

        .add-btn {
            background-color: #1A1A2E;
            color: white;
            text-decoration: none;
            padding: 11px 22px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.15s ease;
        }

        .add-btn:hover { background-color: #A8843F; }
        .add-btn:active { transform: scale(0.97); }

        .table-card {
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(26,26,46,0.08);
            overflow: hidden;
            opacity: 0;
            transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards 0.15s;
        }

        table { width: 100%; border-collapse: collapse; }

        thead { background-color: #1A1A2E; }

        thead th {
            color: #C9A961;
            text-align: left;
            padding: 14px 18px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tbody td {
            padding: 14px 18px;
            border-bottom: 1px solid #f0ede3;
            font-size: 14px;
            color: #333;
        }

        tbody tr { transition: background-color 0.2s ease; }
        tbody tr:hover { background-color: #F5F0E6; }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-Active { background: rgba(40,167,69,0.12); color: #1e7e34; }
        .status-Under-Repair { background: rgba(255,153,0,0.12); color: #b36b00; }
        .status-Needs-Attention { background: rgba(176,0,32,0.1); color: #b00020; }
        .status-Retired { background: rgba(176,0,32,0.1); color: #b00020; }
        .status-In-Storage { background: rgba(100,100,100,0.1); color: #555; }

        .edit-link {
            color: #A8843F;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }

        .edit-link:hover {
            color: #1A1A2E;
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
             <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
        <a href="../technicians/list.php">Technicians</a>
    <?php endif; ?>
        </div>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="page-header">
            <h2>
<?php
if ($categoryName) {
    echo htmlspecialchars($categoryName) . " Assets";
} elseif ($statusFilter) {
    echo htmlspecialchars($statusFilter) . " Assets";
} else {
    echo "All Assets";
}
?>
</h2>
            <div class="page-header">
    <h2><?php echo $categoryName ? htmlspecialchars($categoryName) . " Assets" : "All Assets"; ?></h2>
    <div>
        <?php if ($categoryFilter): ?>
            <a href="../assets/category.php" style="color:#A8843F; text-decoration:none; font-size:13.5px; margin-right:18px;">← Back to Categories</a>
        <?php endif; ?>
        <a href="../assets/export_csv.php<?php echo $categoryFilter ? '?category=' . $categoryFilter : ''; ?>" class="add-btn" style="background-color:#A8843F; margin-right:10px;">⬇ Export CSV</a>
        <a href="../assets/add.php<?php echo $categoryFilter ? '?category=' . $categoryFilter : ''; ?>" class="add-btn">+ Add New Asset</a>
    </div>
        </div>

        <div class="table-card">
            <?php if ($result && $result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>RFID Tag</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Serial Number</th>
                            <th>Warranty Expiry</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['rfid_tag']); ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['category'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($row['serial_number'] ?: '—'); ?></td>
                                <td><?php echo htmlspecialchars($row['warranty_expiry'] ?: '—'); ?></td>
                                <td>
                                    <?php $badgeClass = str_replace(' ', '-', $row['status']); ?>
                                    <span class="status-badge status-<?php echo $badgeClass; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                                </td>
                                <td>
    <a href="view.php?id=<?php echo $row['id']; ?>" class="edit-link">View</a>
    &nbsp;|&nbsp;
    <a href="edit.php?id=<?php echo $row['id']; ?>" class="edit-link">Edit</a>
    &nbsp;|&nbsp;
    <a href="label.php?id=<?php echo $row['id']; ?>" class="edit-link" target="_blank" rel="noopener">Print Label</a>
</td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No assets found<?php echo $categoryName ? " in " . htmlspecialchars($categoryName) : ""; ?> yet.</p>
                    <p style="margin-top:8px;"><a href="add.php<?php echo $categoryFilter ? '?category=' . $categoryFilter : ''; ?>" style="color:#A8843F;">Add your first asset →</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
