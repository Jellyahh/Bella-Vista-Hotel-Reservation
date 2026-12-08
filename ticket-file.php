<?php
// Serves a ticket attachment ONLY to the ticket owner or an administrator.
require_once __DIR__ . '/includes/auth_check.php';
$type = $_GET['t'] ?? '';
$id = (int)($_GET['id'] ?? 0);
if ($type === 'ticket') {
    $st = db()->prepare('SELECT attachment, user_id FROM tickets WHERE id = ?');
} elseif ($type === 'reply') {
    $st = db()->prepare('SELECT r.attachment, t.user_id FROM ticket_replies r JOIN tickets t ON t.id = r.ticket_id WHERE r.id = ?');
} else { http_response_code(404); exit('Not found'); }
$st->execute([$id]);
$row = $st->fetch();
if (!$row || !$row['attachment'] || ($authUser['role'] !== 'admin' && (int)$row['user_id'] !== (int)$authUser['id'])) { http_response_code(404); exit('Not found'); }
$path = ROOT_PATH . '/uploads/ticket-attachments/' . basename($row['attachment']);
if (!is_file($path)) { http_response_code(404); exit('Not found'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, array_merge(ALLOWED_IMAGE_MIMES, ['application/pdf']), true)) { http_response_code(404); exit('Not found'); }
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="attachment-' . $id . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, max-age=300');
readfile($path);
