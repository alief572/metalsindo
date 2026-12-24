<?php
// Debug notifikasi costing - HAPUS setelah selesai
// Akses via: http://dev.sendigs.com/tmp_debug_notif.php
header('Content-Type: text/plain; charset=utf-8');

define('BASEPATH', true);
require_once __DIR__ . '/application/config/database.php';

$cfg = $db['default'];
$conn = new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], $cfg['database'], (int)($cfg['port'] ?? 3306));
if ($conn->connect_error) die('Connect error: ' . $conn->connect_error);
$conn->set_charset('utf8mb4');

echo "=== STRUKTUR pc_notifikasi ===\n";
$r = $conn->query('DESCRIBE pc_notifikasi');
if (!$r) echo "ERROR: " . $conn->error . "\n";
else while ($row = $r->fetch_assoc()) echo $row['Field'] . ' | ' . $row['Type'] . ' | NULL=' . $row['Null'] . "\n";

echo "\n=== ISI pc_notifikasi (5 terbaru) ===\n";
$r = $conn->query('SELECT * FROM pc_notifikasi ORDER BY id DESC LIMIT 5');
if ($r->num_rows === 0) echo "(kosong)\n";
else while ($row = $r->fetch_assoc()) echo implode(' | ', array_map(fn($k,$v) => "$k=$v", array_keys($row), $row)) . "\n";

echo "\n=== KOLOM TABEL users ===\n";
$r = $conn->query('DESCRIBE users');
while ($row = $r->fetch_assoc()) echo $row['Field'] . ' | ' . $row['Type'] . "\n";

echo "\n=== SAMPLE user_groups ===\n";
$r = $conn->query('SELECT * FROM user_groups LIMIT 5');
if (!$r) echo "TABLE user_groups ERROR: " . $conn->error . "\n";
else while ($row = $r->fetch_assoc()) echo implode(' | ', array_map(fn($k,$v) => "$k=$v", array_keys($row), $row)) . "\n";

echo "\n=== TABEL groups ===\n";
$r = $conn->query('SELECT * FROM groups LIMIT 10');
if (!$r) echo "TABLE groups ERROR: " . $conn->error . "\n";
else while ($row = $r->fetch_assoc()) echo implode(' | ', array_map(fn($k,$v) => "$k=$v", array_keys($row), $row)) . "\n";

echo "\n=== permissions: Price_Reference_Costing ===\n";
$r = $conn->query("SELECT * FROM permissions WHERE nm_permission LIKE '%Price_Reference%'");
if (!$r) echo "ERROR: " . $conn->error . "\n";
else while ($row = $r->fetch_assoc()) echo implode(' | ', array_map(fn($k,$v) => "$k=$v", array_keys($row), $row)) . "\n";

echo "\n=== HASIL penerima_notif() ===\n";
$perm = 'Price_Reference_Costing.Manage';
$stmt = $conn->prepare("SELECT u.id_user, u.username FROM users u WHERE IFNULL(u.st_aktif,1) = 1 AND IFNULL(u.deleted,0) = 0 AND (
    u.id_user IN (SELECT ug.id_user FROM user_groups ug WHERE ug.id_group = 1)
    OR u.id_user IN (SELECT ug.id_user FROM user_groups ug JOIN group_permissions gp ON gp.id_group = ug.id_group JOIN permissions p ON p.id_permission = gp.id_permission WHERE p.nm_permission = ?)
    OR u.id_user IN (SELECT up.id_user FROM user_permissions up JOIN permissions p ON p.id_permission = up.id_permission WHERE p.nm_permission = ?))");
if (!$stmt) echo "PREPARE ERROR: " . $conn->error . "\n";
else {
    $stmt->bind_param('ss', $perm, $perm);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) echo "(kosong - tidak ada penerima)\n";
    else while ($row = $res->fetch_assoc()) echo "id_user=" . $row['id_user'] . " | username=" . $row['username'] . "\n";
}
