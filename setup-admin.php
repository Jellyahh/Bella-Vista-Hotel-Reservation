<?php
// TEMPORARY FIRST-RUN ADMIN CREATION. Localhost only. Works only while NO admin exists.
// Delete this file immediately after creating the admin account.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403); exit('Forbidden');
}
require_once __DIR__ . '/config/config.php';
$pdo = db();
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

$hasAdmin = (int)$pdo->query("SELECT COUNT(*) FROM `admin`")->fetchColumn() > 0;
$msg = ''; $done = false;

if (!$hasAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
        $msg = 'Invalid session token. Reload the page.';
    } else {
        $nameInput = $_POST['full_name'] ?? '';
        $emailInput = $_POST['email'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $name = is_string($nameInput) ? trim($nameInput) : '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $pw = is_string($passwordInput) ? $passwordInput : '';
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Enter a name and a valid email.';
        } elseif (strlen($pw) < 10) {
            $msg = 'Password must be at least 10 characters.';
        } else {
            $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $firstName = $parts ? array_shift($parts) : '';
            $lastName = $parts ? array_pop($parts) : '';
            $middleName = $parts ? implode(' ', $parts) : null;
            if (mb_strlen($firstName) > 80 || mb_strlen((string)$middleName) > 80 || mb_strlen($lastName) > 80) {
                $msg = 'Each name part must be 80 characters or fewer.';
            } else {
                $duplicate = $pdo->prepare(
                    'SELECT id FROM `User` WHERE email_identity = ?
                     UNION ALL SELECT id FROM `admin` WHERE email_identity = ? LIMIT 1'
                );
                $emailIdentity = account_email_identity($email);
                $duplicate->execute([$emailIdentity, $emailIdentity]);
                if ($duplicate->fetch()) {
                    $msg = 'That email is already registered.';
                } else {
                $st = $pdo->prepare("INSERT INTO `admin` (full_name,first_name,middle_name,last_name,email,email_identity,password_hash,status) VALUES (?,?,?,?,?,?,?,'active')");
                try {
                    $st->execute([$name, $firstName, $middleName, $lastName, $email, $emailIdentity, password_hash($pw, PASSWORD_DEFAULT)]);
                    $done = true; $hasAdmin = true;
                } catch (PDOException $e) { $msg = 'That email is already registered.'; }
                }
            }
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Create Admin</title>
<style>
body{font-family:Segoe UI,Arial,sans-serif;background:#241812;color:#F8F4EC;display:flex;justify-content:center;padding:40px 16px}
.card{background:#3B2920;border:1px solid #C5A15B;border-radius:10px;padding:28px;width:100%;max-width:420px}
h1{color:#C5A15B;font-size:1.4rem;margin-top:0}label{display:block;margin-top:14px}
input{width:100%;padding:10px;border-radius:6px;border:0;margin-top:4px;box-sizing:border-box}
button{margin-top:20px;background:#C5A15B;color:#171513;border:0;padding:11px 20px;border-radius:6px;font-weight:700;cursor:pointer}
.err{color:#ffb4a9}.ok{color:#9be3a8}
</style></head><body><div class="card">
<h1>Bella Vista Uno - Create Administrator</h1>
<?php if ($done): ?>
  <p class="ok">Admin account created. <strong>Now delete setup-admin.php.</strong></p>
<?php elseif ($hasAdmin): ?>
  <p>An administrator already exists. Delete this file.</p>
<?php else: ?>
  <?php if ($msg): ?><p class="err"><?= $h($msg) ?></p><?php endif; ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
    <label>Full name<input name="full_name" required></label>
    <label>Email<input type="email" name="email" required></label>
    <label>Password (min 10 characters)<input type="password" name="password" minlength="10" required></label>
    <button type="submit">Create Admin</button>
  </form>
<?php endif; ?>
</div></body></html>
