<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/login_functions.php';

restore_remembered_login();
if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user') {
    redirect('user/dashboard.php');
}

$error = '';
$email = '';
$remember = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) && $_POST['remember'] === '1';

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please reload the page and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $error = authenticate_login($email, $password, 'user', $remember);
        if ($error === null) {
            redirect('user/dashboard.php');
        }
    }
}
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Bella Vista Hotel &amp; Events Place</title>
<link rel="icon" href="<?= e(url('assets/images/logo/hotel-logo.jpg')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/auth.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-card glass auth-login-card">
  <a class="auth-brand" href="<?= e(url('index.php')) ?>"><img class="auth-logo" src="<?= e(url('assets/images/logo/hotel-logo.jpg')) ?>" alt="" onerror="this.remove()"><span>Bella Vista</span><small>Hotel &amp; Events Place</small></a>
  <p class="auth-tagline">Your Place to Relax and Fill the Comfort</p>
  <h1>Welcome back</h1>
  <p class="required-note"><span>*</span> Required fields.</p>
  <?= render_flash() ?>
  <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="" novalidate data-validate="login">
    <?= csrf_field() ?>
    <label for="email">Email Address <span class="required-marker">*</span></label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
    <label for="password">Password <span class="required-marker">*</span></label>
    <div class="pw-wrap pw-wrap-icon">
      <input type="password" id="password" name="password" autocomplete="current-password" required>
      <button type="button" class="pw-toggle pw-toggle-icon" data-toggle="password" data-icon-toggle aria-label="Show password" aria-pressed="false" title="Show password">
        <svg class="pw-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="pw-eye-off" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4-.8"/></svg>
      </button>
    </div>
    <div class="auth-login-options">
      <label class="auth-remember"><input type="checkbox" name="remember" value="1" <?= $remember ? 'checked' : '' ?>> <span>Remember me</span></label>
      <a href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a>
    </div>
    <button type="submit" class="btn btn-gold btn-block">Log In</button>
  </form>
  <p class="auth-switch">New guest? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
  <a class="auth-back-home" href="<?= e(url('index.php')) ?>"><span aria-hidden="true">&larr;</span> Back to landing</a>
</main>
<script src="<?= e(asset('assets/js/validation.js')) ?>"></script>
</body>
</html>
