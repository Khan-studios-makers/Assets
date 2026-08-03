<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

if ($_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    exit('Access denied. Only administrators can view the audit log.');
}

$action = trim($_GET['action'] ?? '');
$entity_type = trim($_GET['entity_type'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 30;
$offset = ($page - 1) * $per_page;

$where = [];
$params = [];
$types = '';
if ($action !== '') { $where[] = 'a.action = ?'; $params[] = $action; $types .= 's'; }
if ($entity_type !== '') { $where[] = 'a.entity_type = ?'; $params[] = $entity_type; $types .= 's'; }
$where_sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$count_stmt = $conn->prepare('SELECT COUNT(*) AS total FROM audit_logs a' . $where_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = (int) $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$sql = 'SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id' . $where_sql . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?';
$stmt = $conn->prepare($sql);
$query_params = $params;
$query_params[] = $per_page;
$query_params[] = $offset;
$query_types = $types . 'ii';
$stmt->bind_param($query_types, ...$query_params);
$stmt->execute();
$logs = $stmt->get_result();
$stmt->close();

$actions = $conn->query('SELECT DISTINCT action FROM audit_logs ORDER BY action');
$entities = $conn->query('SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type');
$pages = max(1, (int) ceil($total / $per_page));
?>
<!DOCTYPE html>
<html><head><title>Audit Log - NBL Asset Management</title>
<style>
body{font-family:Segoe UI,Arial,sans-serif;background:#F5F0E6;margin:0;color:#1A1A2E}.topbar{background:#1A1A2E;padding:18px 30px;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}.topbar h2{color:#C9A961;margin:0}.topbar a{color:#eee;text-decoration:none;margin-right:18px;font-size:14px}.main{padding:32px;max-width:1400px;margin:auto}.card{background:#fff;border-radius:10px;padding:24px;box-shadow:0 6px 20px #1a1a2e16}.filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin-bottom:20px}.field{display:flex;flex-direction:column;gap:5px}.field label{font-size:12px;color:#80652d;font-weight:600}.field select,button{padding:10px;border-radius:5px;border:1px solid #ddd}button{background:#1A1A2E;color:#fff;cursor:pointer}.summary{color:#666;font-size:14px;margin:0 0 14px}table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:12px 10px;border-bottom:1px solid #eee;vertical-align:top}th{color:#80652d;background:#faf8f2}.badge{background:#eee;padding:3px 7px;border-radius:12px;font-size:12px;white-space:nowrap}.pagination{margin-top:20px;display:flex;gap:8px}.pagination a{padding:8px 11px;border-radius:5px;background:#1A1A2E;color:white;text-decoration:none}.empty{padding:28px;text-align:center;color:#777}@media(max-width:800px){.main{padding:15px}.card{padding:15px;overflow-x:auto}table{min-width:850px}}
</style></head><body>
<div class="topbar"><h2>NBL Asset Management</h2><div>
    <a href="../dashboard.php">Dashboard</a>
    <a href="../assets/list.php">Assets</a>
    <a href="../reports/index.php">Reports</a>
    <a href="../logout.php">Logout</a>
</div></div>
<main class="main"><div class="card"><h2>Audit Log</h2><p class="summary">A tamper-resistant activity trail for key asset-management actions. <?php echo $total; ?> record(s) found.</p>
<form class="filters" method="get"><div class="field"><label>Action</label><select name="action"><option value="">All actions</option><?php while ($row = $actions->fetch_assoc()): ?><option value="<?php echo htmlspecialchars($row['action']); ?>" <?php echo $action === $row['action'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($row['action']); ?></option><?php endwhile; ?></select></div><div class="field"><label>Area</label><select name="entity_type"><option value="">All areas</option><?php while ($row = $entities->fetch_assoc()): ?><option value="<?php echo htmlspecialchars($row['entity_type']); ?>" <?php echo $entity_type === $row['entity_type'] ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucfirst($row['entity_type'])); ?></option><?php endwhile; ?></select></div><button type="submit">Filter</button></form>
<?php if ($logs->num_rows): ?><table><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Area</th><th>Record</th><th>Description</th><th>IP</th></tr></thead><tbody><?php while ($log = $logs->fetch_assoc()): ?><tr><td><?php echo htmlspecialchars($log['created_at']); ?></td><td><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></td><td><span class="badge"><?php echo htmlspecialchars($log['action']); ?></span></td><td><?php echo htmlspecialchars(ucfirst($log['entity_type'])); ?></td><td>#<?php echo htmlspecialchars($log['entity_id'] ?? '—'); ?></td><td><?php echo htmlspecialchars($log['description']); ?></td><td><?php echo htmlspecialchars($log['ip_address'] ?? '—'); ?></td></tr><?php endwhile; ?></tbody></table><?php else: ?><div class="empty">No audit events match this filter yet.</div><?php endif; ?>
<?php if ($pages > 1): ?><div class="pagination"><?php for ($p = 1; $p <= $pages; $p++): ?><a href="?action=<?php echo urlencode($action); ?>&entity_type=<?php echo urlencode($entity_type); ?>&page=<?php echo $p; ?>"><?php echo $p; ?></a><?php endfor; ?></div><?php endif; ?></div></main></body></html>
