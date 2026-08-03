<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

// 1. Assets by Category
$catData = [];
$catResult = $conn->query("
    SELECT c.name, COUNT(a.id) AS total
    FROM categories c
    LEFT JOIN assets a ON a.category_id = c.id
    GROUP BY c.name
");
while ($row = $catResult->fetch_assoc()) {
    $catData[] = $row;
}

// 2. Assets by Status
$statusData = [];
$statusResult = $conn->query("SELECT status, COUNT(*) AS total FROM assets GROUP BY status");
while ($row = $statusResult->fetch_assoc()) {
    $statusData[] = $row;
}

// 3. Assets by Department (covers both staff and department assignments)
$deptData = [];
$deptResult = $conn->query("
    SELECT d.name, COUNT(*) AS total
    FROM asset_assignments aa
    LEFT JOIN staff s ON aa.staff_id = s.id
    LEFT JOIN departments d ON d.id = COALESCE(aa.department_id, s.department_id)
    WHERE aa.returned_date IS NULL AND d.name IS NOT NULL
    GROUP BY d.name
");
while ($row = $deptResult->fetch_assoc()) {
    $deptData[] = $row;
}

// 4. Total Maintenance Cost
$costResult = $conn->query("SELECT SUM(cost) AS total_cost, COUNT(*) AS total_records FROM asset_maintenance");
$costRow = $costResult->fetch_assoc();
$totalCost = $costRow['total_cost'] ?? 0;
$totalRecords = $costRow['total_records'] ?? 0;

// 5. Warranty Expiring Soon (next 30 days)
$warrantyResult = $conn->query("
    SELECT rfid_tag, name, warranty_expiry
    FROM assets
    WHERE warranty_expiry IS NOT NULL
    AND warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY warranty_expiry ASC
");
$warrantyRows = $warrantyResult->fetch_all(MYSQLI_ASSOC);

// 6. Straight-line depreciation: (cost - residual value) / useful life.
$valueResult = $conn->query("SELECT rfid_tag, name, purchase_cost, residual_value, useful_life_years, purchase_date,
    GREATEST(residual_value, purchase_cost - GREATEST(0, TIMESTAMPDIFF(MONTH, purchase_date, CURDATE())) / 12 * ((purchase_cost - residual_value) / useful_life_years)) AS current_value
    FROM assets WHERE purchase_cost IS NOT NULL AND purchase_date IS NOT NULL AND useful_life_years > 0 ORDER BY current_value ASC");
$valueRows = $valueResult->fetch_all(MYSQLI_ASSOC);
$financialTotals = $conn->query("SELECT COALESCE(SUM(purchase_cost), 0) AS purchase_value, COALESCE(SUM(residual_value), 0) AS residual_value FROM assets WHERE purchase_cost IS NOT NULL")->fetch_assoc();
$currentValue = array_sum(array_map(fn($a) => (float) $a['current_value'], $valueRows));
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reports - NBL Asset Management</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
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

        .main { padding: 35px; }

        .page-header {
            margin-bottom: 25px; opacity: 0; transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards;
        }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }
        .page-header h2 { color: #1A1A2E; margin-bottom: 4px; }
        .page-header p { color: #888; font-size: 13.5px; }

        .summary-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: #ffffff; border-radius: 10px; padding: 22px;
            box-shadow: 0 3px 12px rgba(26,26,46,0.08); border-top: 4px solid #C9A961;
            opacity: 0; transform: translateY(15px); animation: fadeUp 0.6s ease forwards 0.1s;
        }
        .summary-card .number { font-size: 26px; font-weight: bold; color: #1A1A2E; }
        .summary-card .label { font-size: 13px; color: #777; margin-top: 4px; }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .chart-card {
            background: #ffffff; border-radius: 10px; padding: 25px;
            box-shadow: 0 3px 12px rgba(26,26,46,0.08);
            opacity: 0; transform: translateY(15px); animation: fadeUp 0.6s ease forwards 0.2s;
        }
        .chart-card h3 {
            color: #1A1A2E; font-size: 15px; margin-bottom: 15px;
            border-bottom: 2px solid #F5F0E6; padding-bottom: 10px;
        }
        .chart-wrap { position: relative; height: 260px; }

        .table-card {
            background: #ffffff; border-radius: 10px; box-shadow: 0 5px 20px rgba(26,26,46,0.08);
            overflow: hidden; opacity: 0; transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards 0.25s;
        }
        .table-card h3 {
            color: #1A1A2E; font-size: 15px; padding: 18px 22px 0 22px;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        thead { background-color: #1A1A2E; }
        thead th {
            color: #C9A961; text-align: left; padding: 12px 18px; font-size: 12.5px;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        tbody td { padding: 12px 18px; border-bottom: 1px solid #f0ede3; font-size: 13.5px; color: #333; }
        tbody tr:hover { background-color: #F5F0E6; }

        .expiry-badge {
            padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600;
        }
        .expiry-soon { background: rgba(176,0,32,0.1); color: #b00020; }
        .expiry-ok { background: rgba(255,153,0,0.12); color: #b36b00; }

        .empty-state { text-align: center; padding: 40px 20px; color: #999; }

        @media (max-width: 700px) {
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
            <a href="../assets/list.php">All Assets</a>
            <a href="../assignments/assign.php">Assignments</a>
            <a href="../maintenance/lists.php">Maintenance</a>
            <a href="../technicians/list.php">Technicians</a>
            <a href="index.php">Reports</a>
            <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
        <a href="../technicians/list.php">Technicians</a>
    <?php endif; ?>
        </div>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="page-header">
            <h2>Reports & Analytics</h2>
            <p>An overview of your IT assets, assignments, and maintenance activity</p>
        </div>

        <div class="summary-row">
            <div class="summary-card">
                <div class="number">UGX <?php echo number_format($totalCost, 2); ?></div>
                <div class="label">Total Maintenance Cost</div>
            </div>
            <div class="summary-card">
                <div class="number"><?php echo $totalRecords; ?></div>
                <div class="label">Total Maintenance Records</div>
            </div>
            <div class="summary-card">
                <div class="number"><?php echo count($warrantyRows); ?></div>
                <div class="label">Warranties Expiring Soon (30 days)</div>
            </div>
            <div class="summary-card"><div class="number">UGX <?php echo number_format($financialTotals['purchase_value'], 2); ?></div><div class="label">Total Purchase Value</div></div>
            <div class="summary-card"><div class="number">UGX <?php echo number_format($currentValue, 2); ?></div><div class="label">Current Depreciated Value</div></div>
        </div>

        <div class="table-card" style="margin-bottom:25px;">
            <h3>Asset Value & Depreciation (Straight Line)</h3>
            <?php if ($valueRows): ?><table><thead><tr><th>RFID Tag</th><th>Asset</th><th>Purchase Cost</th><th>Useful Life</th><th>Residual Value</th><th>Current Value</th></tr></thead><tbody>
            <?php foreach ($valueRows as $value): ?><tr><td><?php echo htmlspecialchars($value['rfid_tag']); ?></td><td><?php echo htmlspecialchars($value['name']); ?></td><td>UGX <?php echo number_format($value['purchase_cost'], 2); ?></td><td><?php echo (int) $value['useful_life_years']; ?> years</td><td>UGX <?php echo number_format($value['residual_value'], 2); ?></td><td><strong>UGX <?php echo number_format($value['current_value'], 2); ?></strong></td></tr><?php endforeach; ?>
            </tbody></table><?php else: ?><div class="empty-state">Add purchase cost, purchase date, and useful life to an asset to calculate depreciation.</div><?php endif; ?>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <h3>Assets by Category</h3>
                <div class="chart-wrap"><canvas id="categoryChart"></canvas></div>
            </div>
            <div class="chart-card">
                <h3>Assets by Status</h3>
                <div class="chart-wrap"><canvas id="statusChart"></canvas></div>
            </div>
            <div class="chart-card">
                <h3>Assets by Department</h3>
                <div class="chart-wrap"><canvas id="deptChart"></canvas></div>
            </div>
        </div>

        <div class="table-card">
            <h3>Warranty Expiring Soon (Next 30 Days)</h3>
            <?php if (!empty($warrantyRows)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>RFID Tag</th>
                            <th>Asset</th>
                            <th>Warranty Expiry</th>
                            <th>Urgency</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($warrantyRows as $w):
                            $daysLeft = (strtotime($w['warranty_expiry']) - time()) / 86400;
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($w['rfid_tag']); ?></td>
                                <td><?php echo htmlspecialchars($w['name']); ?></td>
                                <td><?php echo htmlspecialchars($w['warranty_expiry']); ?></td>
                                <td>
                                    <?php if ($daysLeft <= 10): ?>
                                        <span class="expiry-badge expiry-soon">Expires in <?php echo (int)$daysLeft; ?> days</span>
                                    <?php else: ?>
                                        <span class="expiry-badge expiry-ok">Expires in <?php echo (int)$daysLeft; ?> days</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">No warranties expiring in the next 30 days.</div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const goldShades = ['#C9A961', '#A8843F', '#1A1A2E', '#6b6b80', '#8c7752', '#3d3d5c'];

        // Category Chart
        new Chart(document.getElementById('categoryChart'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($catData, 'name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($catData, 'total')); ?>,
                    backgroundColor: goldShades
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
        });

        // Status Chart
        new Chart(document.getElementById('statusChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($statusData, 'status')); ?>,
                datasets: [{
                    label: 'Assets',
                    data: <?php echo json_encode(array_column($statusData, 'total')); ?>,
                    backgroundColor: '#C9A961'
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });

        // Department Chart
        new Chart(document.getElementById('deptChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($deptData, 'name')); ?>,
                datasets: [{
                    label: 'Assets',
                    data: <?php echo json_encode(array_column($deptData, 'total')); ?>,
                    backgroundColor: '#1A1A2E'
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    </script>
</body>
</html>
