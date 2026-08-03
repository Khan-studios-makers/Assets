<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

// Restrict this page to Admin and IT Staff only
if (!in_array($_SESSION['role'], ['Admin', 'IT Staff'])) {
    header("Location: ../dashboard.php");
    exit();
}

$query = "
    SELECT t.id, t.full_name, t.phone, t.email, t.specialty, t.work_experience, t.created_at,
           u.username
    FROM technicians t
    LEFT JOIN users u ON u.technician_id = t.id
    ORDER BY t.full_name
";
$result = $conn->query($query);
$technicians = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Technicians - NBL Asset Management</title>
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

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
        }

        .tech-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 5px 20px rgba(26,26,46,0.08);
            border-top: 4px solid #C9A961;
            opacity: 0;
            transform: translateY(15px);
            animation: fadeUp 0.5s ease forwards;
        }

        .tech-card .name-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .tech-card h3 { color: #1A1A2E; font-size: 17px; }

        .tech-card .username-tag {
            background: rgba(201,169,97,0.15);
            color: #A8843F;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .tech-card .specialty {
            color: #A8843F;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .tech-card .info-row {
            font-size: 13px;
            color: #555;
            margin-bottom: 6px;
        }

        .tech-card .info-row strong {
            color: #1A1A2E;
        }

        .tech-card .experience {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #f0ede3;
            font-size: 12.5px;
            color: #666;
            line-height: 1.5;
        }

        .empty-state { text-align: center; padding: 60px 20px; color: #999; }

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
            <a href="../assets/category.php">All Assets</a>
            <a href="../assignments/lists.php">Assignments</a>
            <a href="../maintenance/lists.php">Maintenance</a>
            <a href="list.php">Technicians</a>
        </div>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <div class="page-header">
            <h2>Registered Technicians</h2>
            <p>All technicians who have registered to log maintenance and repairs</p>
        </div>

        <?php if (!empty($technicians)): ?>
            <div class="cards-grid">
                <?php foreach ($technicians as $t): ?>
                    <div class="tech-card">
                        <div class="name-row">
                            <h3><?php echo htmlspecialchars($t['full_name']); ?></h3>
                            <?php if ($t['username']): ?>
                                <span class="username-tag">@<?php echo htmlspecialchars($t['username']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($t['specialty']): ?>
                            <div class="specialty"><?php echo htmlspecialchars($t['specialty']); ?></div>
                        <?php endif; ?>
                        <div class="info-row"><strong>Phone:</strong> <?php echo htmlspecialchars($t['phone'] ?: '—'); ?></div>
                        <div class="info-row"><strong>Email:</strong> <?php echo htmlspecialchars($t['email'] ?: '—'); ?></div>
                        <?php if ($t['work_experience']): ?>
                            <div class="experience"><?php echo nl2br(htmlspecialchars($t['work_experience'])); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No technicians have registered yet.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>