<?php
require_once dirname(__DIR__) . '/includes/auth.php';
if (is_logged_in()) redirect(BASE_URL . '/');

$error = '';
$redirect_url = sanitize_input($_GET['redirect'] ?? BASE_URL . '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (!rate_limit('login', 5, 300)) {
        $error = 'Too many login attempts. Please wait 5 minutes.';
    } else {
        $identifier = sanitize_input($_POST['identifier'] ?? '');
        $password   = $_POST['password'] ?? '';
        $remember   = isset($_POST['remember']);

        if (!$identifier || !$password) {
            $error = 'Please enter your email/username and password.';
        } else {
            // Find user by email or username
            $stmt = db()->prepare("SELECT * FROM users WHERE (email = ? OR username = ?) LIMIT 1");
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();

            if (!$user || !verify_password($password, $user['password_hash'])) {
                $error = 'Invalid credentials. Please try again.';
                log_activity(null, 'login_failed', "Failed login for: $identifier");
            } elseif ($user['account_status'] === 'banned') {
                $error = 'Your account has been banned. Contact support.';
            } elseif ($user['account_status'] === 'pending') {
                $error = 'Your driver account is pending admin approval.';
            } elseif ($user['account_status'] === 'suspended') {
                $error = 'Your account is temporarily suspended.';
            } else {
                login_user($user, $remember);
                // Role-based redirect
                if ($user['role'] === 'admin') {
                    redirect(BASE_URL . '/admin/');
                } elseif ($user['role'] === 'driver') {
                    redirect(BASE_URL . '/driver/dashboard.php');
                } else {
                    redirect($redirect_url ?: BASE_URL . '/');
                }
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
<title>Login - NganyaHub Kenya</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-container">
  <div class="auth-card glass-card">
    <div class="auth-logo">
      <a href="<?= BASE_URL ?>/">
        <span class="logo-text neon-text">NganyaHub</span>
        <span class="logo-sub">Kenya</span>
      </a>
    </div>
    <h2 class="auth-title">Welcome Back</h2>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'banned'): ?>
      <div class="alert alert-error">Your account has been banned.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error"><?= xss($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= xss($redirect_url) ?>">

      <div class="form-group">
        <label for="identifier">Email or Username</label>
        <input type="text" id="identifier" name="identifier" class="form-control" required placeholder="Enter email or username" autocomplete="username">
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-icon">
          <input type="password" id="password" name="password" class="form-control" required placeholder="Your password" autocomplete="current-password">
          <span class="toggle-pw" onclick="togglePw('password')">👁</span>
        </div>
      </div>

      <div class="form-row form-row-between">
        <label class="checkbox-label">
          <input type="checkbox" name="remember"> Remember me
        </label>
        <a href="<?= BASE_URL ?>/auth/forgot-password.php" class="neon-link">Forgot password?</a>
      </div>

      <button type="submit" class="btn btn-primary btn-full neon-btn">Login</button>
    </form>

    <p class="auth-footer">Don't have an account? <a href="<?= BASE_URL ?>/auth/register.php" class="neon-link">Register</a></p>
  </div>
</div>
<script>
function togglePw(id) {
  const el = document.getElementById(id);
  el.type = el.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
