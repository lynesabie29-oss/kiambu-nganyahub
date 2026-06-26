<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_login();

$user = current_user();
$page_title = 'Edit Profile - NganyaHub Kenya';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $bio       = sanitize_input($_POST['bio'] ?? '');
    $phone     = sanitize_input($_POST['phone'] ?? '');

    if (!$full_name) { $error = 'Full name is required.'; }
    else {
        $avatar = $user['avatar'];
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $up = secure_upload($_FILES['avatar'], 'avatar');
            if ($up['success']) $avatar = $up['path'];
            else $error = $up['message'];
        }

        if (!$error) {
            db()->prepare("UPDATE users SET full_name=?,bio=?,phone=?,avatar=?,updated_at=NOW() WHERE id=?")
                ->execute([$full_name, $bio ?: null, $phone ?: null, $avatar, $user['id']]);

            // Password change
            $new_pass = $_POST['new_password'] ?? '';
            $confirm  = $_POST['confirm_password'] ?? '';
            if ($new_pass) {
                if (strlen($new_pass) < 8) { $error = 'Password must be at least 8 characters.'; }
                elseif ($new_pass !== $confirm) { $error = 'Passwords do not match.'; }
                else {
                    $hash = password_hash($new_pass, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
                    db()->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $user['id']]);
                }
            }

            if (!$error) {
                log_activity($user['id'], 'edit_profile', 'Updated profile');
                $success = 'Profile updated successfully!';
                $user = current_user(true); // Refresh
            }
        }
    }
}

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div style="max-width:600px;margin:0 auto;">
    <h2 class="section-title" style="margin-bottom:1.5rem;">✏️ Edit Profile</h2>

    <?php if ($success): ?><div class="alert alert-success"><?= xss($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= xss($error) ?></div><?php endif; ?>

    <div class="glass-card" style="padding:2rem;">
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <!-- Avatar -->
        <div style="text-align:center;margin-bottom:1.5rem;">
          <div style="position:relative;display:inline-block;">
            <img src="<?= $user['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($user['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>"
              id="avatarPreview" style="width:90px;height:90px;border-radius:50%;border:3px solid var(--neon-pink);object-fit:cover;" alt="">
            <label style="position:absolute;bottom:0;right:0;background:var(--neon-pink);border-radius:50%;width:28px;height:28px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:0.8rem;">
              📷<input type="file" name="avatar" accept="image/*" style="display:none;" onchange="previewAvatar(this)">
            </label>
          </div>
          <div style="font-size:0.75rem;color:var(--text-muted);margin-top:0.5rem;">Click the camera icon to change your photo</div>
        </div>

        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="full_name" class="form-control" value="<?= xss($user['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label>Username</label>
          <input type="text" class="form-control" value="@<?= xss($user['username']) ?>" disabled style="opacity:0.5;">
          <div style="font-size:0.75rem;color:var(--text-muted);margin-top:0.25rem;">Username cannot be changed.</div>
        </div>
        <div class="form-group">
          <label>Bio</label>
          <textarea name="bio" class="form-control" rows="3" placeholder="Tell the community about yourself..."><?= xss($user['bio'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="tel" name="phone" class="form-control" value="<?= xss($user['phone'] ?? '') ?>" placeholder="e.g. 0712345678">
        </div>

        <hr style="border-color:var(--border-glass);margin:1.5rem 0;">
        <h4 style="margin-bottom:1rem;">🔒 Change Password (optional)</h4>
        <div class="form-group">
          <label>New Password</label>
          <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current" autocomplete="new-password">
        </div>
        <div class="form-group">
          <label>Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" autocomplete="new-password">
        </div>

        <div style="display:flex;gap:0.75rem;">
          <button type="submit" class="btn btn-primary neon-btn">Save Changes</button>
          <a href="<?= BASE_URL ?>/pages/profile.php?username=<?= xss($user['username']) ?>" class="btn btn-ghost">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function previewAvatar(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => document.getElementById('avatarPreview').src = e.target.result;
    reader.readAsDataURL(input.files[0]);
  }
}
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
