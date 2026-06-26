<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
csrf_check();

$name        = sanitize_input($_POST['name'] ?? '');
$slug        = sanitize_input($_POST['slug'] ?? '');
$route       = sanitize_input($_POST['route'] ?? '');
$description = sanitize_input($_POST['description'] ?? '');

if (!$name || !$slug || !$route) redirect(BASE_URL . '/admin/nganyas.php?error=missing');

// Check slug uniqueness
$existing = db()->prepare("SELECT id FROM nganyas WHERE slug = ? LIMIT 1");
$existing->execute([$slug]);
if ($existing->fetch()) redirect(BASE_URL . '/admin/nganyas.php?error=slug_taken');

$cover_image = null;
if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
    $up = secure_upload($_FILES['cover_image'], 'photo');
    if ($up['success']) $cover_image = $up['path'];
}

$stmt = db()->prepare("INSERT INTO nganyas (name, slug, route, description, cover_image) VALUES (?,?,?,?,?)");
$stmt->execute([$name, $slug, $route, $description ?: null, $cover_image]);
$ng_id = (int) db()->lastInsertId();

log_activity($_SESSION['user_id'], 'create_nganya', "Created nganya $ng_id: $name");
redirect(BASE_URL . '/admin/nganyas.php?success=1');
