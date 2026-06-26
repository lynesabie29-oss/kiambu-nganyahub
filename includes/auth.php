<?php
// ============================================================
// NganyaHub Kenya - Authentication Middleware & RBAC
// ============================================================

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/security.php';

secure_session_start();

// ---- Check if user is logged in ----
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// ---- Get current user data ----
function current_user(): ?array {
    if (!is_logged_in()) return null;
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare("SELECT u.*, d.id AS driver_id, d.nganya_id, d.is_approved, d.can_track, d.can_post_news, d.can_create_events, d.position FROM users u LEFT JOIN drivers d ON d.user_id = u.id WHERE u.id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

// ---- Require login ----
function require_login(string $redirect = ''): void {
    if (!is_logged_in()) {
        $back = $redirect ?: $_SERVER['REQUEST_URI'];
        redirect(BASE_URL . '/auth/login.php?redirect=' . urlencode($back));
    }
    // Check account status
    $user = current_user();
    if ($user && $user['account_status'] === 'banned') {
        session_destroy();
        redirect(BASE_URL . '/auth/login.php?error=banned');
    }
    // Update online status
    update_online_status();
}

// ---- Require specific role ----
function require_role(string ...$roles): void {
    require_login();
    $user = current_user();
    if (!$user || !in_array($user['role'], $roles)) {
        http_response_code(403);
        include BASE_PATH . '/pages/403.php';
        exit;
    }
}

// ---- Role checks ----
function is_admin(): bool {
    $user = current_user();
    return $user && $user['role'] === 'admin';
}

function is_driver(): bool {
    $user = current_user();
    return $user && $user['role'] === 'driver';
}

function is_fan(): bool {
    $user = current_user();
    return $user && $user['role'] === 'fan';
}

function is_approved_driver(): bool {
    $user = current_user();
    return $user && $user['role'] === 'driver' && $user['is_approved'] == 1;
}

// ---- Check if driver owns a nganya ----
function driver_owns_nganya(int $nganya_id): bool {
    if (is_admin()) return true;
    $user = current_user();
    return $user && $user['role'] === 'driver' && (int)$user['nganya_id'] === $nganya_id && $user['is_approved'] == 1;
}

// ---- Login user ----
function login_user(array $user, bool $remember = false): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['_initiated'] = true;

    // Update last login & online status
    $stmt = db()->prepare("UPDATE users SET last_login = NOW(), is_online = 1, last_seen = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);

    // Remember me cookie
    if ($remember) {
        $token = generate_token(32);
        $expiry = time() + (REMEMBER_ME_DAYS * 86400);
        setcookie('remember_token', $token, [
            'expires'  => $expiry,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
            'secure'   => isset($_SERVER['HTTPS']),
        ]);
        $stmt = db()->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([hash('sha256', $token), $user['id']]);
    }

    log_activity($user['id'], 'login', 'User logged in');
}

// ---- Logout user ----
function logout_user(): void {
    $user = current_user();
    if ($user) {
        db()->prepare("UPDATE users SET is_online = 0, last_seen = NOW(), remember_token = NULL WHERE id = ?")->execute([$user['id']]);
        log_activity($user['id'], 'logout', 'User logged out');
    }
    // Clear remember cookie
    setcookie('remember_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---- Auto-login via remember token ----
function check_remember_token(): void {
    if (!is_logged_in() && isset($_COOKIE['remember_token'])) {
        $token_hash = hash('sha256', $_COOKIE['remember_token']);
        $stmt = db()->prepare("SELECT * FROM users WHERE remember_token = ? AND account_status = 'active' LIMIT 1");
        $stmt->execute([$token_hash]);
        $user = $stmt->fetch();
        if ($user) {
            login_user($user, true);
        }
    }
}

// ---- Update online status ----
function update_online_status(): void {
    if (is_logged_in()) {
        static $updated = false;
        if (!$updated) {
            db()->prepare("UPDATE users SET is_online = 1, last_seen = NOW() WHERE id = ?")->execute([$_SESSION['user_id']]);
            $updated = true;
        }
    }
}

// Auto-check remember token
check_remember_token();
