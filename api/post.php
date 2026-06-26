<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
header('Content-Type: application/json');
require_login();
csrf_check();

$user = current_user();
$content   = sanitize_input($_POST['content'] ?? '');
$nganya_id = (int)($_POST['nganya_id'] ?? 0);

if (strlen($content) < 1 && !isset($_FILES['media'])) json_response(false, 'Post content cannot be empty.', [], 400);
if (strlen($content) > 5000) json_response(false, 'Post too long.', [], 400);
if (!rate_limit('post', 5, 60)) json_response(false, 'Too many posts. Please slow down.', [], 429);

$media_type = 'none';
$media_path = null;

if (isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($_FILES['media']['tmp_name']);
    if (in_array($mime, ALLOWED_IMAGE_TYPES)) {
        $upload = secure_upload($_FILES['media'], 'photo');
        if ($upload['success']) { $media_type = 'photo'; $media_path = $upload['path']; }
        else json_response(false, $upload['message'], [], 400);
    } elseif (in_array($mime, ALLOWED_VIDEO_TYPES)) {
        $upload = secure_upload($_FILES['media'], 'video');
        if ($upload['success']) { $media_type = 'video'; $media_path = $upload['path']; }
        else json_response(false, $upload['message'], [], 400);
    } else {
        json_response(false, 'Invalid file type.', [], 400);
    }
}

$stmt = db()->prepare("INSERT INTO posts (user_id, nganya_id, content, media_type, media_path) VALUES (?,?,?,?,?)");
$stmt->execute([$user['id'], $nganya_id ?: null, $content, $media_type, $media_path]);
$post_id = (int) db()->lastInsertId();

// Save to photos/videos table
if ($media_type === 'photo' && $media_path) {
    db()->prepare("INSERT INTO photos (user_id, nganya_id, post_id, file_path) VALUES (?,?,?,?)")->execute([$user['id'], $nganya_id ?: null, $post_id, $media_path]);
} elseif ($media_type === 'video' && $media_path) {
    db()->prepare("INSERT INTO videos (user_id, nganya_id, post_id, file_path) VALUES (?,?,?,?)")->execute([$user['id'], $nganya_id ?: null, $post_id, $media_path]);
}

// Notify followers if tagged to a nganya
if ($nganya_id) {
    $ng = db()->prepare("SELECT name, slug FROM nganyas WHERE id = ? LIMIT 1");
    $ng->execute([$nganya_id]);
    $ng = $ng->fetch();
    if ($ng) {
        $type = $media_type === 'photo' ? 'new_photo' : ($media_type === 'video' ? 'new_video' : 'status_update');
        notify_nganya_followers($nganya_id, $type, 'New post on ' . $ng['name'], xss($user['full_name']) . ' posted: ' . mb_substr($content, 0, 80), BASE_URL . '/pages/nganya.php?slug=' . $ng['slug']);
    }
}

log_activity($user['id'], 'create_post', "Created post $post_id");

// Build HTML for the new post card
$avatar_url = $user['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($user['avatar']) : BASE_URL . '/assets/images/default-avatar.svg';
$html = '<div class="post-card animate-fade">';
$html .= '<div class="post-header"><img src="' . $avatar_url . '" class="post-avatar" alt=""><div class="post-meta"><div class="post-author">' . xss($user['full_name']) . '</div><div class="post-time">just now</div></div></div>';
$html .= '<div class="post-content">' . nl2br(xss($content)) . '</div>';
if ($media_type === 'photo' && $media_path) {
    $html .= '<div class="post-media"><img src="' . BASE_URL . '/uploads/photos/' . xss($media_path) . '" alt="" loading="lazy"></div>';
} elseif ($media_type === 'video' && $media_path) {
    $html .= '<div class="post-media"><video controls><source src="' . BASE_URL . '/uploads/videos/' . xss($media_path) . '"></video></div>';
}
$html .= '<div class="post-actions"><button class="action-btn like-btn" data-type="post" data-id="' . $post_id . '">🤍 <span class="like-count">0</span></button><button class="action-btn">💬 0</button></div>';
$html .= '</div>';

json_response(true, 'Post published.', ['html' => $html, 'post_id' => $post_id]);
