<?php
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
    $fetchRequest = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ||
        str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    if ($fetchRequest) {
        http_response_code(419);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Your session expired. Please try again.']);
        exit;
    }
    flash_set('Your session expired. Please try again.', 'warning');
    $referer = $_SERVER['HTTP_REFERER'] ?? null;
    if ($referer && parse_url($referer, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? null)) {
        $refererPath = (string)parse_url($referer, PHP_URL_PATH);
        $section = basename(dirname($refererPath));
        $path = in_array($section, ['admin', 'user'], true)
            ? '../' . $section . '/' . basename($refererPath)
            : (basename($refererPath) === 'index.php' ? '../index.php' : basename($refererPath));
        $query = parse_url($referer, PHP_URL_QUERY);
        $referer = $path . ($query ? '?' . $query : '');
    } else {
        $referer = null;
    }
    redirect(safe_back($referer, '../index.php'));
}

function restore_remember_session(): void {
    if (isset($_SESSION['user']) || empty($_COOKIE['pc_remember'])) return;
    $st = db()->prepare("SELECT * FROM users WHERE remember_token=? AND status='active' LIMIT 1");
    $st->execute([hash('sha256', $_COOKIE['pc_remember'])]);
    $user = $st->fetch();
    if (!$user) return;
    $token = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET remember_token=? WHERE id=?')->execute([hash('sha256', $token), (int)$user['id']]);
    setcookie('pc_remember', $token, [
        'expires' => time() + 2592000,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    login_session($user);
}

function current_user(): ?array { restore_remember_session(); return $_SESSION['user'] ?? null; }
function is_logged_in(): bool   { return current_user() !== null; }
function is_admin(): bool       { return (current_user()['role'] ?? '') === 'admin'; }

function login_session(array $u): void {
    $_SESSION['user'] = [
        'id'         => (int)$u['id'],
        'role'       => $u['role'],
        'user_id'    => $u['user_id'],
        'name'       => trim($u['first_name'] . ' ' . $u['last_name']),
        'first_name' => $u['first_name'],
        'email'      => $u['email'],
        'avatar'     => $u['avatar'],
    ];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function require_login(): array {
    if (is_logged_in()) return $_SESSION['user'];
    flash_set('Please log in to continue.', 'warning');
    redirect('../index.php');
}