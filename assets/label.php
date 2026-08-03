<?php
require_once '../includes/auth_check.php';
require_once '../Config/db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit('A valid asset ID is required.'); }
$stmt = $conn->prepare('SELECT id, rfid_tag, name, serial_number FROM assets WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$asset = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$asset) { http_response_code(404); exit('Asset not found.'); }

// The QR code opens the asset record on the same server that printed the label.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base_url = !empty($asset_qr_base_url) ? rtrim($asset_qr_base_url, '/') : $scheme . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
$asset_url = $base_url . '/view.php?id=' . $asset['id'];
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&format=png&data=' . urlencode($asset_url);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Asset Label - <?php echo htmlspecialchars($asset['rfid_tag']); ?></title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:'Segoe UI',Arial,sans-serif;background:#f5f0e6;color:#1a1a2e}.toolbar{background:#1a1a2e;padding:15px 24px;display:flex;justify-content:space-between;align-items:center;gap:12px}.toolbar a,.toolbar button{color:#fff;background:transparent;border:1px solid #c9a961;border-radius:5px;padding:8px 14px;text-decoration:none;font:inherit;cursor:pointer}.toolbar button{background:#a8843f;border-color:#a8843f}.wrap{min-height:calc(100vh - 62px);display:grid;place-items:center;padding:30px}.label{width:90mm;min-height:55mm;background:#fff;border:1px solid #1a1a2e;border-radius:4px;padding:8mm;display:grid;grid-template-columns:37mm 1fr;gap:7mm;box-shadow:0 8px 25px rgba(0,0,0,.13)}.qr{width:37mm;height:37mm;image-rendering:pixelated}.brand{color:#a8843f;text-transform:uppercase;font-weight:700;font-size:9pt;letter-spacing:.8px;margin-bottom:4mm}.name{font-size:13pt;font-weight:700;line-height:1.2;overflow-wrap:anywhere}.tag{font-family:Consolas,monospace;font-size:11pt;font-weight:700;margin-top:3mm}.serial{color:#555;font-size:8.5pt;margin-top:2mm;overflow-wrap:anywhere}.hint{color:#666;font-size:7.5pt;margin-top:4mm}@media print{@page{size:90mm 55mm;margin:0}body{background:#fff}.toolbar{display:none}.wrap{padding:0;display:block}.label{width:90mm;min-height:55mm;border-radius:0;box-shadow:none;border:1px solid #000}}
</style></head><body><nav class="toolbar"><a href="view.php?id=<?php echo $asset['id']; ?>">Back to asset</a><button type="button" onclick="window.print()">Print label</button></nav><main class="wrap"><section class="label" aria-label="Asset label"><img class="qr" src="<?php echo htmlspecialchars($qr_url); ?>" alt="QR code for <?php echo htmlspecialchars($asset['rfid_tag']); ?>"><div><div class="brand">NBL Asset Management</div><div class="name"><?php echo htmlspecialchars($asset['name']); ?></div><div class="tag"><?php echo htmlspecialchars($asset['rfid_tag']); ?></div><?php if ($asset['serial_number']): ?><div class="serial">S/N: <?php echo htmlspecialchars($asset['serial_number']); ?></div><?php endif; ?><div class="hint">Scan to securely view this asset record.</div></div></section></main></body></html>
