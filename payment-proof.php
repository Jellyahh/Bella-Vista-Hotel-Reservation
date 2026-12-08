<?php
// Serves a payment proof image ONLY to its owner or an administrator.
require_once __DIR__ . '/includes/auth_check.php';
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT user_id, proof_image FROM payments WHERE id = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p || !$p['proof_image'] || ($authUser['role'] !== 'admin' && (int)$p['user_id'] !== (int)$authUser['id'])) {
    http_response_code(404);
    exit('Not found');
}
$path = ROOT_PATH . '/uploads/payment-proofs/' . basename($p['proof_image']);
if (!is_file($path)) { http_response_code(404); exit('Not found'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ALLOWED_IMAGE_MIMES, true)) { http_response_code(404); exit('Not found'); }
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($path);
