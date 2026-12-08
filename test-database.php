<?php
// TEMPORARY FILE - delete after Phase 1 passes. Localhost only.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Forbidden');
}

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'bella_vista_uno';
$expectedTables = 29;

$checks = [];
$ok = true;

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $checks[] = [true, 'Connected to MySQL server'];

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $stmt->execute([$db]);
    $exists = (int)$stmt->fetchColumn() === 1;
    $checks[] = [$exists, "Database `$db` exists"];
    if (!$exists) { throw new RuntimeException('Import database/bella_vista_uno.sql first.'); }

    $pdo->exec("USE `$db`");

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $checks[] = [count($tables) >= $expectedTables, 'Tables found: ' . count($tables) . " (expected $expectedTables)"];

    $rooms = (int)$pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
    $checks[] = [$rooms === 7, "Rooms found: $rooms (expected 7)"];

    $cats = (int)$pdo->query('SELECT COUNT(*) FROM room_categories')->fetchColumn();
    $checks[] = [$cats === 3, "Room categories: $cats (expected 3)"];

    $faq = (int)$pdo->query('SELECT COUNT(*) FROM chatbot_faqs')->fetchColumn();
    $checks[] = [$faq > 0, "Chatbot FAQs: $faq"];

    $set = (int)$pdo->query('SELECT COUNT(*) FROM hotel_settings')->fetchColumn();
    $checks[] = [$set > 0, "Hotel settings: $set"];

    $admins = (int)$pdo->query('SELECT COUNT(*) FROM `admin`')->fetchColumn();
    $checks[] = [true, $admins > 0 ? "Admin accounts: $admins" : 'No admin yet - open setup-admin.php once'];
} catch (Throwable $e) {
    $checks[] = [false, 'Error: ' . $e->getMessage()];
}
foreach ($checks as $c) { if (!$c[0]) { $ok = false; } }
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Database Test</title>
<style>
body{font-family:Segoe UI,Arial,sans-serif;background:#F8F4EC;color:#241812;max-width:640px;margin:40px auto;padding:0 16px}
h1{color:#3B2920}li{margin:6px 0}.ok{color:#1a7f37}.bad{color:#b42318}
.box{padding:14px 18px;border-radius:8px;color:#fff;font-weight:600;background:<?= $ok ? '#1a7f37' : '#b42318' ?>}
</style></head><body>
<h1>Bella Vista Uno - Database Test</h1>
<div class="box"><?= $ok ? 'SUCCESS: database is ready.' : 'FAILED: see details below.' ?></div>
<ul>
<?php foreach ($checks as [$pass, $msg]): ?>
  <li class="<?= $pass ? 'ok' : 'bad' ?>"><?= $pass ? '&#10003;' : '&#10007;' ?> <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></li>
<?php endforeach; ?>
</ul>
<p>When everything passes, <strong>delete this file</strong>.</p>
</body></html>
