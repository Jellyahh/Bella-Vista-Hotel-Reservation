<?php
// Handles contact form submissions. Messages are stored and shown in Admin > Messages.
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('index.php#contact'); }

$old = ['name' => trim((string)($_POST['name'] ?? '')), 'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
        'phone' => trim((string)($_POST['phone'] ?? '')), 'subject' => trim((string)($_POST['subject'] ?? '')), 'message' => trim((string)($_POST['message'] ?? ''))];
$errors = [];

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Your session expired. Please try again.';
} elseif (trim((string)($_POST['website'] ?? '')) !== '') {
    flash('success', 'Thank you! Your message has been sent.');   // honeypot filled: pretend success, store nothing
    redirect('index.php#contact');
} else {
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) { $errors[] = 'Please enter your name.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) { $errors[] = 'Please enter a valid email address.'; }
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) { $errors[] = 'Phone number format is invalid.'; }
    if (mb_strlen($old['subject']) < 3 || mb_strlen($old['subject']) > 150) { $errors[] = 'Please enter a subject (3-150 characters).'; }
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 2000) { $errors[] = 'Please write a message of 10-2000 characters.'; }

    if (!$errors) {   // spam limits: 3 per session per 10 minutes, 5 per IP per hour
        $now = time();
        $_SESSION['contact_hits'] = array_values(array_filter($_SESSION['contact_hits'] ?? [], fn($t) => $t > $now - 600));
        $ipc = db()->prepare('SELECT COUNT(*) FROM contact_messages WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
        $ipc->execute([client_ip()]);
        if (count($_SESSION['contact_hits']) >= 3 || (int)$ipc->fetchColumn() >= 5) { $errors[] = 'You have sent several messages recently. Please try again later or call us.'; }
    }
}

if ($errors) {
    $_SESSION['contact_old'] = $old;
    flash('error', implode(' ', $errors));
    redirect('index.php#contact');
}

db()->prepare('INSERT INTO contact_messages (name, email, phone, subject, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute([$old['name'], $old['email'], $old['phone'] ?: null, $old['subject'], $old['message'], client_ip()]);
$_SESSION['contact_hits'][] = time();
log_activity('contact_message', 'contact', (int)db()->lastInsertId(), 'Contact form: ' . mb_substr($old['subject'], 0, 120));
foreach (db()->query("SELECT id FROM `admin` WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN) as $aid) {
    notify_admin((int)$aid, 'New contact message', $old['name'] . ': ' . mb_substr($old['subject'], 0, 120), 'system', 'admin/messages.php');
}
unset($_SESSION['contact_old']);
flash('success', 'Thank you! Your message has been sent. We will get back to you soon.');
redirect('index.php#contact');
