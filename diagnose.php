<?php
// TEMPORARY diagnostic page - localhost only. Delete when everything works.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Forbidden'); }
error_reporting(E_ALL); ini_set('display_errors', '1');

$rows = [];
function add(&$rows, bool $ok, string $label, string $detail = ''): void { $rows[] = [$ok, $label, $detail]; }
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

/* 1. PHP + extensions */
add($rows, version_compare(PHP_VERSION, '7.4.0', '>='), 'PHP version >= 7.4', PHP_VERSION);
foreach (['pdo_mysql', 'mbstring', 'fileinfo', 'session', 'json'] as $ext) {
    add($rows, extension_loaded($ext), "PHP extension: $ext", extension_loaded($ext) ? 'loaded' : 'MISSING - enable it in php.ini (remove the ; before extension=' . $ext . ') and restart Apache');
}

/* 2. Folder name / BASE_URL */
$root = __DIR__;
$script = dirname($_SERVER['SCRIPT_NAME']);
add($rows, $script === '/bella_vista_hotel', 'Project folder URL is /bella_vista_hotel', "Detected: $script  (if different, edit BASE_URL in config/constants.php)");

/* 3. Required files exist, are not empty, and have no syntax errors */
$required = [
 'config/constants.php','config/database.php','config/config.php',
 'includes/auth_check.php','includes/user_auth_check.php','includes/admin_auth_check.php',
 'includes/header.php','includes/navbar.php','includes/footer.php','includes/ui_helpers.php','includes/notifications.php',
 'includes/sidebar.php','includes/user_header.php','includes/user_footer.php',
 'index.php','login.php','register.php','logout.php',
 'user/dashboard.php','user/my-bookings.php','user/booking-details.php','user/profile.php','user/notifications.php',
 'user/booking.php','admin/dashboard.php','includes/booking_functions.php','includes/media_functions.php','includes/schema_updates.php','contact.php','admin/messages.php','includes/ticket_functions.php','includes/chatbot_functions.php','includes/chatbot_widget.php','ticket-file.php','api/chatbot-response.php','api/create-ticket.php','assets/js/chatbot.js','user/tickets.php','user/create-ticket.php','user/ticket-details.php','admin/tickets.php','admin/ticket-details.php','admin/chatbot-management.php','admin/activity-logs.php','admin/gallery-management.php','admin/reports.php','admin/facilities.php','admin/room-categories.php','admin/settings.php','admin/availability.php','admin/users.php','admin/reviews.php','user/reviews.php','includes/payment_functions.php','payment-proof.php','receipt.php','admin/payments.php','admin/payment-verification.php','user/payments.php','includes/admin_header.php','includes/admin_footer.php','includes/admin_sidebar.php','admin/reservations.php','admin/reservation-details.php','admin/room-management.php','assets/css/admin-dashboard.css','assets/js/admin-dashboard.js','includes/api_bootstrap.php','api/check-availability.php','api/calculate-booking.php','api/create-booking.php','api/booking-status.php','assets/css/booking.css','assets/js/booking.js',
 'assets/css/style.css','assets/css/auth.css','assets/css/navigation.css','assets/css/landing.css','assets/css/responsive.css','assets/css/user-dashboard.css','assets/css/user-top-nav.css',
 'assets/js/main.js','assets/js/animations.js','assets/js/validation.js','assets/js/dashboard.js',
];
foreach ($required as $f) {
    $p = $root . '/' . $f;
    if (!is_file($p)) { add($rows, false, "File: $f", 'MISSING'); continue; }
    if (filesize($p) === 0) { add($rows, false, "File: $f", 'EMPTY (0 bytes) - the real file was not copied over the placeholder'); continue; }
    if (substr($f, -4) === '.php') {
        try { token_get_all(file_get_contents($p), TOKEN_PARSE); add($rows, true, "File: $f", 'OK'); }
        catch (ParseError $e) { add($rows, false, "File: $f", 'SYNTAX ERROR line ' . $e->getLine() . ': ' . $e->getMessage()); }
    } else { add($rows, true, "File: $f", 'OK'); }
}

/* 4. Database */
try {
    $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    add($rows, true, 'MySQL reachable (root, empty password)');
    $has = $pdo->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='bella_vista_uno'")->fetchColumn();
    add($rows, (bool)$has, 'Database bella_vista_uno exists', $has ? '' : 'Import database/bella_vista_uno.sql in phpMyAdmin');
    if ($has) {
        $pdo->exec('USE bella_vista_uno');
        $n = count($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
        add($rows, $n >= 29, 'Tables: ' . $n . ' (expected at least 29)', $n >= 29 ? '' : 'Import the updated SQL file; check phpMyAdmin for an import error message');
        $r = (int)$pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
        add($rows, $r === 7, "Rooms: $r (expected 7)");
        $a = (int)$pdo->query('SELECT COUNT(*) FROM `admin`')->fetchColumn();
        add($rows, $a > 0, "Admin accounts: $a", $a ? '' : 'Run setup-admin.php');
    }
} catch (Throwable $t) { add($rows, false, 'MySQL connection', $t->getMessage() . ' - is MySQL started in XAMPP?'); }

/* 5. Config loads + session works */
try {
    ob_start();
    require_once $root . '/config/config.php';
    ob_end_clean();
    add($rows, true, 'config/config.php loads');
    add($rows, session_status() === PHP_SESSION_ACTIVE, 'PHP session active');
    add($rows, is_writable(session_save_path() ?: sys_get_temp_dir()), 'Session folder writable', session_save_path() ?: sys_get_temp_dir());
} catch (Throwable $t) { ob_end_clean(); add($rows, false, 'config/config.php', $t->getMessage() . ' (' . basename($t->getFile()) . ':' . $t->getLine() . ')'); }

add($rows, is_writable($root . '/uploads/profiles'), 'uploads/profiles writable', is_dir($root . '/uploads/profiles') ? '' : 'Folder missing');
$bad = count(array_filter($rows, fn($r) => !$r[0]));
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Diagnose</title>
<style>body{font-family:Segoe UI,Arial,sans-serif;background:#F8F4EC;color:#241812;max-width:900px;margin:30px auto;padding:0 14px}
.sum{padding:12px 16px;border-radius:8px;color:#fff;font-weight:600;background:<?= $bad ? '#b42318' : '#1a7f37' ?>}
table{width:100%;border-collapse:collapse;margin-top:14px;font-size:.92rem}td{padding:6px 8px;border-bottom:1px solid #E9DFCE;vertical-align:top}
.ok{color:#1a7f37}.bad{color:#b42318;font-weight:600}</style></head><body>
<h1>Bella Vista - Diagnose</h1>
<div class="sum"><?= $bad ? "$bad problem(s) found - fix the red items first (top to bottom)." : 'All checks passed.' ?></div>
<table><?php foreach ($rows as [$ok, $label, $detail]): ?>
<tr><td class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '&#10003;' : '&#10007;' ?></td><td><?= $h($label) ?></td><td class="<?= $ok ? '' : 'bad' ?>"><?= $h($detail) ?></td></tr>
<?php endforeach; ?></table>
<p>Delete this file when done.</p></body></html>
