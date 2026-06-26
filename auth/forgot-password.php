<?php
require_once dirname(__DIR__) . '/includes/auth.php';
if (is_logged_in()) redirect(BASE_URL . '/');

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!rate_limit('forgot_pw', 3, 600)) {
        $error = 'Too many requests. Please wait 10 minutes.';
    } else {
        $email = sanitize_input($_POST['email'] ?? '');
        if (!validate_email($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = db()->prepare("SELECT id, full_name FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            // Always show success to prevent email enumeration
            $success = 'If that email exists, a reset link has been sent.';
            if ($user) {
                $token = generate_token(32);
                $expiry = date('Y-m-d H:i:s', time() + 3600);
                db()->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?")->execute([hash('sha256', $token), $expiry, $user['id']]);
                // In production: send email with reset link
                // For now, log the token
                $reset_link = BASE_URL . '/auth/reset-password.php?token=' . $token;
                error_log("Password reset link for {$email}: $reset_link");
                log_activity($user['id'], 'password_reset_request', 'Password reset requested');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - NganyaHub Kenya</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-container">
  <div class="auth-card glass-card">
    <div class="auth-logo">
      <a href="<?= BASE_URL ?>/"><span class="logo-text neon-text">NganyaHub</span></a>
    </div>
    <h2 class="auth-title">Reset Password</h2>
    <?php if ($error): ?><div class="alert alert-error"><?= xss($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= xss($success) ?></div>
    <?php else: ?>
    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" class="form-control" required placeholder="your@email.com">
      </div>
      <button type="submit" class="btn btn-primary btn-full neon-btn">Send Reset Link</button>
    </form>
    <?php endif; ?>
    <p class="auth-footer"><a href="<?= BASE_URL ?>/auth/login.php" class="neon-link">← Back to Login</a></p>
  </div>
</div>
</body>
</html>
