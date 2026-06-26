<?php
require_once dirname(__DIR__) . '/includes/auth.php';
if (is_logged_in()) redirect(BASE_URL . '/');

$error = '';
$success = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (!rate_limit('register', 3, 300)) {
        $error = 'Too many registration attempts. Please wait 5 minutes.';
    } else {
        $full_name   = sanitize_input($_POST['full_name'] ?? '');
        $username    = sanitize_input($_POST['username'] ?? '');
        $email       = sanitize_input($_POST['email'] ?? '');
        $phone       = sanitize_input($_POST['phone'] ?? '');
        $password    = $_POST['password'] ?? '';
        $confirm_pw  = $_POST['confirm_password'] ?? '';
        $role        = in_array($_POST['role'] ?? '', ['fan', 'driver']) ? $_POST['role'] : 'fan';
        // Driver fields
        $nganya_id   = (int)($_POST['nganya_id'] ?? 0);
        $vehicle_reg = sanitize_input($_POST['vehicle_reg'] ?? '');
        $position    = in_array($_POST['position'] ?? '', ['driver','conductor','owner','crew']) ? $_POST['position'] : 'driver';

        $form_data = compact('full_name','username','email','phone','role','vehicle_reg','position');

        // Validation
        $errors = [];
        if (strlen($full_name) < 3) $errors[] = 'Full name must be at least 3 characters.';
        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) $errors[] = 'Username must be 3-30 alphanumeric characters.';
        if (!validate_email($email)) $errors[] = 'Invalid email address.';
        if ($phone && !validate_phone($phone)) $errors[] = 'Invalid phone number.';
        $pw_errors = validate_password_strength($password);
        if ($pw_errors) $errors = array_merge($errors, $pw_errors);
        if ($password !== $confirm_pw) $errors[] = 'Passwords do not match.';
        if ($role === 'driver') {
            if (!$nganya_id) $errors[] = 'Please select a nganya.';
            if (!$vehicle_reg) $errors[] = 'Vehicle registration number is required.';
        }

        if (empty($errors)) {
            // Check uniqueness
            $stmt = db()->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
            $stmt->execute([$email, $username]);
            if ($stmt->fetch()) {
                $errors[] = 'Email or username already taken.';
            }
        }

        if (empty($errors)) {
            try {
                db()->beginTransaction();
                $hash = hash_password($password);
                $status = ($role === 'driver') ? 'pending' : 'active';
                $stmt = db()->prepare("INSERT INTO users (full_name, username, email, phone, password_hash, role, account_status) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$full_name, $username, $email, $phone ?: null, $hash, $role, $status]);
                $user_id = (int) db()->lastInsertId();

                if ($role === 'driver') {
                    $stmt2 = db()->prepare("INSERT INTO drivers (user_id, nganya_id, vehicle_reg, position) VALUES (?,?,?,?)");
                    $stmt2->execute([$user_id, $nganya_id, $vehicle_reg, $position]);
                }

                db()->commit();
                log_activity($user_id, 'register', "New $role registered: $username");

                if ($role === 'driver') {
                    $success = 'Registration submitted! Your driver account is pending admin approval.';
                } else {
                    $success = 'Account created successfully! <a href="' . BASE_URL . '/auth/login.php">Login here</a>';
                }
                $form_data = [];
            } catch (PDOException $e) {
                db()->rollBack();
                error_log("Registration error: " . $e->getMessage());
                $error = 'Registration failed. Please try again.';
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

// Get nganyas for driver form
$nganyas = db()->query("SELECT id, name FROM nganyas WHERE is_active = 1 ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - NganyaHub Kenya</title>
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
    <h2 class="auth-title">Create Account</h2>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success"><?= $success ?></div>
    <?php else: ?>

    <form method="POST" id="registerForm" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label>Account Type</label>
        <div class="role-toggle">
          <label class="role-btn <?= ($form_data['role'] ?? 'fan') === 'fan' ? 'active' : '' ?>">
            <input type="radio" name="role" value="fan" <?= ($form_data['role'] ?? 'fan') === 'fan' ? 'checked' : '' ?>> 🎵 Fan
          </label>
          <label class="role-btn <?= ($form_data['role'] ?? '') === 'driver' ? 'active' : '' ?>">
            <input type="radio" name="role" value="driver" <?= ($form_data['role'] ?? '') === 'driver' ? 'checked' : '' ?>> 🚌 Driver/Crew
          </label>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name" class="form-control" value="<?= xss($form_data['full_name'] ?? '') ?>" required placeholder="John Doe">
        </div>
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" class="form-control" value="<?= xss($form_data['username'] ?? '') ?>" required placeholder="johndoe">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" class="form-control" value="<?= xss($form_data['email'] ?? '') ?>" required placeholder="you@email.com">
        </div>
        <div class="form-group">
          <label for="phone">Phone Number</label>
          <input type="tel" id="phone" name="phone" class="form-control" value="<?= xss($form_data['phone'] ?? '') ?>" placeholder="+254700000000">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-icon">
            <input type="password" id="password" name="password" class="form-control" required placeholder="Min 8 chars">
            <span class="toggle-pw" onclick="togglePw('password')">👁</span>
          </div>
        </div>
        <div class="form-group">
          <label for="confirm_password">Confirm Password</label>
          <div class="input-icon">
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required placeholder="Repeat password">
            <span class="toggle-pw" onclick="togglePw('confirm_password')">👁</span>
          </div>
        </div>
      </div>

      <!-- Driver-only fields -->
      <div id="driver-fields" style="display:none;">
        <hr class="divider">
        <p class="section-label neon-text">Driver / Crew Information</p>
        <div class="form-row">
          <div class="form-group">
            <label for="nganya_id">Select Nganya</label>
            <select id="nganya_id" name="nganya_id" class="form-control">
              <option value="">-- Select Nganya --</option>
              <?php foreach ($nganyas as $n): ?>
              <option value="<?= $n['id'] ?>" <?= ($form_data['nganya_id'] ?? 0) == $n['id'] ? 'selected' : '' ?>><?= xss($n['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="vehicle_reg">Vehicle Reg Number</label>
            <input type="text" id="vehicle_reg" name="vehicle_reg" class="form-control" value="<?= xss($form_data['vehicle_reg'] ?? '') ?>" placeholder="KAA 000A">
          </div>
        </div>
        <div class="form-group">
          <label for="position">Position</label>
          <select id="position" name="position" class="form-control">
            <option value="driver" <?= ($form_data['position'] ?? '') === 'driver' ? 'selected' : '' ?>>Driver</option>
            <option value="conductor" <?= ($form_data['position'] ?? '') === 'conductor' ? 'selected' : '' ?>>Conductor</option>
            <option value="owner" <?= ($form_data['position'] ?? '') === 'owner' ? 'selected' : '' ?>>Owner</option>
            <option value="crew" <?= ($form_data['position'] ?? '') === 'crew' ? 'selected' : '' ?>>Crew</option>
          </select>
        </div>
        <div class="alert alert-info">Driver accounts require admin approval before activation.</div>
      </div>

      <button type="submit" class="btn btn-primary btn-full neon-btn">Create Account</button>
    </form>

    <?php endif; ?>

    <p class="auth-footer">Already have an account? <a href="<?= BASE_URL ?>/auth/login.php" class="neon-link">Login</a></p>
  </div>
</div>
<script>
const roleRadios = document.querySelectorAll('input[name="role"]');
const driverFields = document.getElementById('driver-fields');
function toggleDriverFields() {
  const val = document.querySelector('input[name="role"]:checked')?.value;
  driverFields.style.display = val === 'driver' ? 'block' : 'none';
  document.querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
  document.querySelector(`input[name="role"][value="${val}"]`)?.closest('.role-btn')?.classList.add('active');
}
roleRadios.forEach(r => r.addEventListener('change', toggleDriverFields));
toggleDriverFields();
function togglePw(id) {
  const el = document.getElementById(id);
  el.type = el.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
