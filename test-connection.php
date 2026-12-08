<?php
// TEMPORARY - delete after testing. Localhost only.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Forbidden'); }
require_once __DIR__ . '/config/config.php';
try {
    $rooms = (int)db()->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
    echo '<h2 style="color:green;font-family:sans-serif">PHP connected to ' . e(DB_NAME) . ' via config/database.php. Rooms: ' . $rooms . '</h2>';
    echo '<p style="font-family:sans-serif">Hotel: ' . e(get_setting('hotel_name')) . '</p>';
} catch (Throwable $t) {
    echo '<h2 style="color:red;font-family:sans-serif">Connection test failed: ' . e($t->getMessage()) . '</h2>';
}
