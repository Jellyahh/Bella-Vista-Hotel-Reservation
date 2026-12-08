<?php
require_once __DIR__ . '/config/config.php';

if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user') {
    redirect('user/dashboard.php');
}

$errors = [];
$old = ['first_name' => '', 'middle_name' => '', 'last_name' => '', 'email' => '', 'phone' => ''];
$acceptedTerms = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = static function (string $key): string {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    };
    $old['first_name'] = $input('first_name');
    $old['middle_name'] = $input('middle_name');
    $old['last_name'] = $input('last_name');
    $old['email']     = strtolower($input('email'));
    $emailIdentity    = account_email_identity($old['email']);
    $old['phone']     = $input('phone');
    $acceptedTerms    = isset($_POST['accept_terms']) && $_POST['accept_terms'] === '1';
    $passwordInput    = $_POST['password'] ?? '';
    $confirmInput     = $_POST['password_confirm'] ?? '';
    $password         = is_string($passwordInput) ? $passwordInput : '';
    $confirm          = is_string($confirmInput) ? $confirmInput : '';
    // NOTE: role is never read from the form. Public registration is always 'user'.

    if (!csrf_verify(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $errors[] = 'Your session expired. Please reload the page and try again.';
    } else {
        if (mb_strlen($old['first_name']) < 1 || mb_strlen($old['first_name']) > 80) { $errors[] = 'First name is required and must be 80 characters or fewer.'; }
        if (mb_strlen($old['middle_name']) > 80) { $errors[] = 'Middle name must be 80 characters or fewer.'; }
        if (mb_strlen($old['last_name']) < 1 || mb_strlen($old['last_name']) > 80) { $errors[] = 'Last name is required and must be 80 characters or fewer.'; }
        $fullName = trim(implode(' ', array_filter([$old['first_name'], $old['middle_name'], $old['last_name']], fn($part) => $part !== '')));
        if (mb_strlen($fullName) > 120) { $errors[] = 'Your combined name must be 120 characters or fewer.'; }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) { $errors[] = 'Please enter a valid email address.'; }
        if ($old['phone'] === '') { $errors[] = 'Please enter your phone number.'; }
        elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) { $errors[] = 'Phone number format is invalid.'; }
        if (strlen($password) < PASSWORD_MIN_LENGTH) { $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.'; }
        elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) { $errors[] = 'Password must contain letters and numbers.'; }
        if ($password !== $confirm) { $errors[] = 'Passwords do not match.'; }
        if (!$acceptedTerms) { $errors[] = 'You must agree to the Terms and Conditions to create an account.'; }

        if (!$errors) {
            $chk = db()->prepare(
                'SELECT id FROM `User` WHERE email_identity = ?
                 UNION ALL SELECT id FROM `admin` WHERE email_identity = ? LIMIT 1'
            );
            $chk->execute([$emailIdentity, $emailIdentity]);
            if ($chk->fetch()) {
                $errors[] = 'This email is already associated with a registered account. Please log in or reset your password.';
            }
        }

        if (!$errors) {
            try {
                $ins = db()->prepare(
                    "INSERT INTO `User` (full_name, first_name, middle_name, last_name, email, email_identity, phone, password_hash, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')"
                );
                $ins->execute([
                    $fullName, $old['first_name'], $old['middle_name'] ?: null, $old['last_name'],
                    $old['email'], $emailIdentity, $old['phone'], password_hash($password, PASSWORD_DEFAULT),
                ]);
                $newId = (int)db()->lastInsertId();
                log_activity('register', 'user', $newId, 'New account registered', $newId);
                flash('success', 'Account created! Please log in.');
                redirect('login.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'This email is already associated with a registered account. Please log in or reset your password.';
                } else {
                    error_log('Register error: ' . $e->getMessage());
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
        }
    }
}
$pageTitle = 'Sign Up';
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
<body class="auth-body register-body">
<main class="auth-card glass register-card">
  <a class="auth-brand" href="<?= e(url('index.php')) ?>"><img class="auth-logo" src="<?= e(url('assets/images/logo/hotel-logo.jpg')) ?>" alt="" onerror="this.remove()"><span>Bella Vista</span><small>Hotel &amp; Events Place</small></a>
  <p class="auth-tagline">Your Place to Relax and Fill the Comfort</p>
  <h1>Create your account</h1>
  <p class="required-note"><span>*</span> Required fields. Fields without an asterisk are optional.</p>
  <?php if ($errors): ?>
    <div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="post" action="" novalidate data-validate="register" data-min-password="<?= (int)PASSWORD_MIN_LENGTH ?>">
    <?= csrf_field() ?>
    <label for="first_name">First Name <span class="required-marker">*</span></label>
    <input type="text" id="first_name" name="first_name" value="<?= e($old['first_name']) ?>" maxlength="80" autocomplete="given-name" required autofocus>
    <label for="middle_name">Middle Name</label>
    <input type="text" id="middle_name" name="middle_name" value="<?= e($old['middle_name']) ?>" maxlength="80" autocomplete="additional-name">
    <label for="last_name">Last Name <span class="required-marker">*</span></label>
    <input type="text" id="last_name" name="last_name" value="<?= e($old['last_name']) ?>" maxlength="80" autocomplete="family-name" required>
    <label for="email">Email Address <span class="required-marker">*</span></label>
    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" maxlength="150" autocomplete="email" required>
    <label for="phone">Contact Number <span class="required-marker">*</span></label>
    <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="20" autocomplete="tel" required>
    <label for="password">Password <span class="required-marker">*</span> <small>(min <?= (int)PASSWORD_MIN_LENGTH ?> chars, letters + numbers)</small></label>
    <div class="pw-wrap pw-wrap-icon">
      <input type="password" id="password" name="password" autocomplete="new-password" required>
      <button type="button" class="pw-toggle pw-toggle-icon" data-toggle="password" data-icon-toggle aria-label="Show password" aria-pressed="false" title="Show password">
        <svg class="pw-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="pw-eye-off" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4-.8"/></svg>
      </button>
    </div>
    <label for="password_confirm">Confirm Password <span class="required-marker">*</span></label>
    <div class="pw-wrap pw-wrap-icon">
      <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
      <button type="button" class="pw-toggle pw-toggle-icon" data-toggle="password_confirm" data-icon-toggle aria-label="Show password" aria-pressed="false" title="Show password">
        <svg class="pw-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="pw-eye-off" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4-.8"/></svg>
      </button>
    </div>
    <div class="terms-agreement">
      <label><input type="checkbox" name="accept_terms" value="1" <?= $acceptedTerms ? 'checked' : '' ?> required>
        I have read and agree to the <button type="button" class="link-btn" data-open="registerTerms">Terms and Conditions</button> <span class="required-marker">*</span>
      </label>
    </div>
    <button type="submit" class="btn btn-gold btn-block">Sign Up</button>
  </form>
  <p class="auth-switch">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
  <a class="auth-back-home" href="<?= e(url('index.php')) ?>"><span aria-hidden="true">&larr;</span> Back to landing</a>
</main>
<dialog id="registerTerms" class="register-terms-dialog"><form method="dialog"><h3>Terms and Conditions</h3>
  <div class="modal-body"><?= nl2br(e(get_setting('terms_conditions'))) ?></div>
  <button class="btn btn-gold">Close</button></form></dialog>
<script src="<?= e(asset('assets/js/validation.js')) ?>"></script>
<script src="<?= e(asset('assets/js/auth-terms.js')) ?>"></script>
</body>
</html>
