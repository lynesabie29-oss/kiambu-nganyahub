<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_login();
csrf_check();

$user = current_user();
if (!is_admin() && !is_approved_driver()) redirect(BASE_URL . '/pages/news.php?error=permission');

$title     = sanitize_input($_POST['title'] ?? '');
$content   = sanitize_input($_POST['content'] ?? '');
$category  = sanitize_input($_POST['category'] ?? 'general');
$nganya_id = (int)($_POST['nganya_id'] ?? 0);

if (!$title || !$content) redirect(BASE_URL . '/pages/news.php?error=missing');

$slug = slugify($title) . '-' . time();
$image = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $up = secure_upload($_FILES['image'], 'news');
    if ($up['success']) $image = $up['path'];
}

$stmt = db()->prepare("INSERT INTO news (nganya_id, author_id, title, slug, content, image, category) VALUES (?,?,?,?,?,?,?)");
$stmt->execute([$nganya_id ?: null, $user['id'], $title, $slug, $content, $image, $category]);
$news_id = (int) db()->lastInsertId();

if ($nganya_id) {
    $ng = db()->prepare("SELECT name, slug FROM nganyas WHERE id = ? LIMIT 1");
    $ng->execute([$nganya_id]);
    $ng = $ng->fetch();
    if ($ng) {
        notify_nganya_followers($nganya_id, 'new_news', 'News: ' . $title, mb_substr($content, 0, 100), BASE_URL . '/pages/news-article.php?slug=' . $slug);
    }
}

log_activity($user['id'], 'create_news', "Created news $news_id: $title");
redirect(BASE_URL . '/pages/news.php?success=1');
