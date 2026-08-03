<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

$categoryImages = [
    'Laptop' => 'images/category_laptops.jpg',
    'Desktop PC' => 'images/category_desktops.jpg',
    'Monitor' => 'images/category_monitors.jpg',
    'Printer' => 'images/category_printers.jpg',
    'Network Device' => 'images/category_networks.jpg',
    'Peripheral' => 'images/category_peripherals.jpg',
];

$query = "
    SELECT c.id, c.name, COUNT(a.id) AS asset_count
    FROM categories c
    LEFT JOIN assets a ON a.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY c.name
";
$result = $conn->query($query);
$categories = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Asset Categories - NBL Asset Management</title>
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
            margin-bottom: 30px; opacity: 0; transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards;
        }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }
        .page-header h2 { color: #1A1A2E; margin-bottom: 4px; }
        .page-header p { color: #888; font-size: 13.5px; }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
        }

        .category-card {
            display: block;
            text-decoration: none;
            border-radius: 14px;
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 5px 20px rgba(26,26,46,0.1);
            opacity: 0;
            transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .category-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 15px 35px rgba(26,26,46,0.2);
        }

        .category-card:nth-child(1) { animation-delay: 0.05s; }
        .category-card:nth-child(2) { animation-delay: 0.1s; }
        .category-card:nth-child(3) { animation-delay: 0.15s; }
        .category-card:nth-child(4) { animation-delay: 0.2s; }
        .category-card:nth-child(5) { animation-delay: 0.25s; }
        .category-card:nth-child(6) { animation-delay: 0.3s; }

        .card-image {
            width: 100%;
            height: 160px;
            object-fit: cover;
            display: block;
        }

        .card-body {
            padding: 18px 20px;
        }

        .card-body h3 {
            color: #1A1A2E;
            font-size: 17px;
            margin-bottom: 6px;
        }

        .card-body .count {
            color: #A8843F;
            font-size: 13.5px;
            font-weight: 600;
        }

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
            <a href="category.php">All Assets</a>
            <a href="../assignments/lists.php">Assignments</a>
            <a href="../maintenance/lists.php">Maintenance</a>
            <a href="../reports/index.php">Reports</a>
             <?php if (in_array($_SESSION['role'], ['Admin', 'IT Staff'])): ?>
        <a href="../technicians/list.php">Technicians</a>
    <?php endif; ?>
        </div>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="page-header">
            <h2>Asset Categories</h2>
            <p>Tap a category to view and manage its assets</p>
        </div>

        <div class="cards-grid">
            <?php foreach ($categories as $cat):
                $imagePath = $categoryImages[$cat['name']] ?? 'images/category_laptops.jpg';
            ?>
                <a href="list.php?category=<?php echo $cat['id']; ?>" class="category-card">
                    <img src="<?php echo htmlspecialchars($imagePath); ?>" class="card-image" alt="<?php echo htmlspecialchars($cat['name']); ?>">
                    <div class="card-body">
                        <h3><?php echo htmlspecialchars($cat['name']); ?></h3>
                        <div class="count"><?php echo $cat['asset_count']; ?> asset<?php echo $cat['asset_count'] != 1 ? 's' : ''; ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>