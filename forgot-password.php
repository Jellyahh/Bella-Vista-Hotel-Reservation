<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/login_functions.php';

$requestMessage = '';
$requestError = '';
$resetError = '';
$requestEmail = '';
$resetEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $emailInput = $_POST['email'] ?? '';
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';

    if (!csrf_verify(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if ($action === 'request_pin') {
            $requestError = 'Your session expired. Please reload the page and try again.';
        } else {
            $resetError = 'Your session expired. Please reload the page and try again.';
        }
    } elseif ($action === 'request_pin') {
        $requestEmail = $email;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $requestError = 'Enter a valid email address.';
        } else {
            try {
                request_password_reset($email);
                $requestMessage = 'If this email belongs to an active guest account, you will receive a PIN. It expires in 10 minutes. If it does not arrive, contact the hotel or check that email delivery is configured.';
            } catch (Throwable $t) {
                error_log('Password reset request failed: ' . $t->getMessage());
                $requestError = 'We could not process the request right now. Please try again later.';
            }
        }
    } elseif ($action === 'reset_password') {
        $resetEmail = $email;
        $pinInput = $_POST['pin'] ?? '';
        $pin = is_string($pinInput) ? trim($pinInput) : '';
        $passwordInput = $_POST['password'] ?? '';
        $confirmInput = $_POST['password_confirm'] ?? '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $confirm = is_string($confirmInput) ? $confirmInput : '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $resetError = 'Enter the email address associated with the PIN.';
        } elseif (!preg_match('/^\d{6}$/', $pin)) {
            $resetError = 'Enter the 6-digit PIN sent to your email.';
        } elseif (strlen($password) < PASSWORD_MIN_LENGTH
            || !preg_match('/[A-Za-z]/', $password)
            || !preg_match('/\d/', $password)) {
            $resetError = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters and contain letters and numbers.';
        } elseif ($password !== $confirm) {
            $resetError = 'Passwords do not match.';
        } else {
            try {
                if (complete_password_reset($email, $pin, $password)) {
                    flash('success', 'Your password has been reset. Please log in with your new password.');
                    redirect('login.php');
                }
                $resetError = 'The email or PIN is invalid, expired, or has reached its attempt limit. Request a new PIN and try again.';
            } catch (Throwable $t) {
                error_log('Password reset completion failed: ' . $t->getMessage());
                $resetError = 'We could not reset the password right now. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Forgot Password | Bella Vista Hotel &amp; Events Place</title>
<link rel="icon" href="<?= e(url('assets/images/logo/hotel-logo.jpg')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/auth.css')) ?>">
</head>
<body class="auth-body auth-reset-body">
<main class="auth-card glass auth-login-card auth-reset-card">
  <a class="auth-brand" href="<?= e(url('index.php')) ?>"><img class="auth-logo" src="<?= e(url('assets/images/logo/hotel-logo.jpg')) ?>" alt="" onerror="this.remove()"><span>Bella Vista</span><small>Hotel &amp; Events Place</small></a>
  <p class="auth-tagline">Secure account recovery</p>
  <h1>Forgot password?</h1>
  <p class="auth-reset-note">Request a one-time PIN by email, then use it below to set a new password.</p>
  <div class="auth-reset-grid">
    <section class="auth-reset-section">
      <h2 class="auth-reset-heading">Request a PIN</h2>
      <?php if ($requestMessage): ?><div class="alert alert-success" role="status"><?= e($requestMessage) ?></div><?php endif; ?>
      <?php if ($requestError): ?><div class="alert alert-error" role="alert"><?= e($requestError) ?></div><?php endif; ?>
      <form method="post" action="" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="request_pin">
        <label for="request_email">Email Address</label>
        <input type="email" id="request_email" name="email" value="<?= e($requestEmail) ?>" autocomplete="email" maxlength="150" required>
        <button type="submit" class="btn btn-gold btn-block">Email me a PIN</button>
      </form>
    </section>

    <section class="auth-reset-section">
      <h2 class="auth-reset-heading">Reset your password</h2>
      <?php if ($resetError): ?><div class="alert alert-error" role="alert"><?= e($resetError) ?></div><?php endif; ?>
      <form method="post" action="" novalidate data-validate="register" data-min-password="<?= (int)PASSWORD_MIN_LENGTH ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset_password">
        <label for="reset_email">Email Address</label>
        <input type="email" id="reset_email" name="email" value="<?= e($resetEmail) ?>" autocomplete="email" maxlength="150" required>
        <label for="pin">6-digit PIN</label>
        <input type="text" id="pin" name="pin" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" required>
        <label for="password">New Password <small>(min <?= (int)PASSWORD_MIN_LENGTH ?> chars, letters + numbers)</small></label>
        <input type="password" id="password" name="password" autocomplete="new-password" required>
        <label for="password_confirm">Confirm New Password</label>
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
        <button type="submit" class="btn btn-gold btn-block">Reset password</button>
      </form>
    </section>
  </div>
  <p class="auth-switch"><a href="<?= e(url('login.php')) ?>">Return to login</a></p>
</main>
<script src="<?= e(asset('assets/js/validation.js')) ?>"></script>
</body>
</html>
