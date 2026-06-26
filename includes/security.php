<?php
// ============================================================
// NganyaHub Kenya - Security Library
// Password Hashing | CSRF | XSS | Session | File Upload
// ============================================================

require_once dirname(__DIR__) . '/config/config.php';

// ---- Session Security ----
function secure_session_start(): void {
    if (session_status() === PHP_SESSION_NONE) {
        $cookieParams = session_get_cookie_params();
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => $cookieParams['path'],
            'domain'   => $cookieParams['domain'],
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_name('NGANYAHUB_SESS');
        session_start();
        // Regenerate session ID periodically
        if (!isset($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated'] = true;
        }
    }
}

// ---- Password Hashing ----
function hash_password(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
}

function verify_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

// ---- CSRF Protection ----
function csrf_token(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string {
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . csrf_token() . '">';
}

function csrf_verify(): bool {
    $token = $_POST[CSRF_TOKEN_NAME] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return hash_equals($_SESSION[CSRF_TOKEN_NAME] ?? '', $token);
}

function csrf_check(): void {
    if (!csrf_verify()) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Invalid CSRF token.']));
    }
}

// ---- XSS Protection ----
function xss(mixed $value): string {
    if ($value === null) return '';
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function xss_array(array $data): array {
    return array_map('xss', $data);
}

function sanitize_input(string $input): string {
    return trim(strip_tags($input));
}

// ---- Input Validation ----
function validate_email(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validate_phone(string $phone): bool {
    return (bool) preg_match('/^\+?[0-9]{10,15}$/', $phone);
}

function validate_password_strength(string $password): array {
    $errors = [];
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $password)) $errors[] = 'Password must contain an uppercase letter.';
    if (!preg_match('/[a-z]/', $password)) $errors[] = 'Password must contain a lowercase letter.';
    if (!preg_match('/[0-9]/', $password)) $errors[] = 'Password must contain a number.';
    return $errors;
}

// ---- Secure File Upload ----
function secure_upload(array $file, string $type = 'photo', string $subdir = ''): array {
    $result = ['success' => false, 'path' => '', 'message' => ''];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = 'Upload error code: ' . $file['error'];
        return $result;
    }

    if ($file['size'] > MAX_UPLOAD_BYTES) {
        $result['message'] = 'File too large. Max size: ' . MAX_UPLOAD_MB . 'MB.';
        return $result;
    }

    // Validate MIME type using finfo (not just extension)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if ($type === 'photo') {
        $allowed_mime = ALLOWED_IMAGE_TYPES;
        $allowed_ext  = ALLOWED_IMAGE_EXTS;
        $upload_dir   = UPLOAD_PATH . 'photos/' . ($subdir ? $subdir . '/' : '');
    } elseif ($type === 'video') {
        $allowed_mime = ALLOWED_VIDEO_TYPES;
        $allowed_ext  = ALLOWED_VIDEO_EXTS;
        $upload_dir   = UPLOAD_PATH . 'videos/' . ($subdir ? $subdir . '/' : '');
    } elseif ($type === 'avatar') {
        $allowed_mime = ALLOWED_IMAGE_TYPES;
        $allowed_ext  = ALLOWED_IMAGE_EXTS;
        $upload_dir   = UPLOAD_PATH . 'avatars/';
    } elseif ($type === 'event') {
        $allowed_mime = ALLOWED_IMAGE_TYPES;
        $allowed_ext  = ALLOWED_IMAGE_EXTS;
        $upload_dir   = UPLOAD_PATH . 'events/';
    } elseif ($type === 'news') {
        $allowed_mime = ALLOWED_IMAGE_TYPES;
        $allowed_ext  = ALLOWED_IMAGE_EXTS;
        $upload_dir   = UPLOAD_PATH . 'news/';
    } else {
        $result['message'] = 'Invalid upload type.';
        return $result;
    }

    if (!in_array($mime, $allowed_mime)) {
        $result['message'] = 'Invalid file type: ' . $mime;
        return $result;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext)) {
        $result['message'] = 'Invalid file extension.';
        return $result;
    }

    // Create directory if needed
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // Generate secure filename
    $filename = bin2hex(random_bytes(16)) . '_' . time() . '.' . $ext;
    $dest = $upload_dir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $result['message'] = 'Failed to move uploaded file.';
        return $result;
    }

    // Relative path for DB storage
    $rel_path = str_replace(UPLOAD_PATH, '', $dest);
    $result['success'] = true;
    $result['path']    = $rel_path;
    $result['mime']    = $mime;
    $result['size']    = $file['size'];
    return $result;
}

// ---- Rate Limiting (simple session-based) ----
function rate_limit(string $action, int $max = 5, int $window = 60): bool {
    $key = "rl_{$action}";
    $now = time();
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'reset' => $now + $window];
    }
    if ($now > $_SESSION[$key]['reset']) {
        $_SESSION[$key] = ['count' => 0, 'reset' => $now + $window];
    }
    $_SESSION[$key]['count']++;
    return $_SESSION[$key]['count'] <= $max;
}

// ---- Activity Logger ----
function log_activity(int|null $user_id, string $action, string $description = '', string $target_type = '', int $target_id = 0): void {
    try {
        $pdo = db();
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, target_type, target_id) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([
            $user_id,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '',
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            $target_type ?: null,
            $target_id ?: null,
        ]);
    } catch (PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}

// ---- Generate Slug ----
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

// ---- Generate Token ----
function generate_token(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

// ---- JSON Response Helper ----
function json_response(bool $success, string $message = '', array $data = [], int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

// ---- Redirect Helper ----
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

// ---- Get Setting from DB ----
function get_setting(string $key, string $default = ''): string {
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    try {
        $stmt = db()->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? $row['setting_value'] : $default;
    } catch (PDOException $e) {
        $cache[$key] = $default;
    }
    return $cache[$key];
}

// ---- Format Date ----
function format_date(string $date, string $format = 'M j, Y'): string {
    return date($format, strtotime($date));
}

function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    if ($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}
