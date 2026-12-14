<?php
require_once __DIR__ . '/../includes/auth.php';
const DEVICE_FAILURE_LIMIT = 5;
const DEVICE_LOCK_SECONDS = 600;
const IP_FAILURE_LIMIT = 30;
const IP_WINDOW_SECONDS = 600;

db()->exec("CREATE TABLE IF NOT EXISTS login_throttle (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    device_id CHAR(32) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    fail_count INT NOT NULL DEFAULT 0,
    last_failed_at INT NOT NULL DEFAULT 0,
    locked_until INT NOT NULL DEFAULT 0,
    UNIQUE KEY (device_id),
    KEY (ip_address, last_failed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../index.php');

 $postedRole = $_POST['role'] ?? '';
 $role       = in_array($postedRole, ['admin', 'student'], true) ? $postedRole : 'student';
 $identifier = post('identifier');
 $password   = $_POST['password'] ?? '';
 $now = time();
 $ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
 $deviceId = $_COOKIE['pc_device'] ?? '';
 $newDeviceId = false;
if (!preg_match('/^[a-f0-9]{32}$/', $deviceId)) {
    $deviceId = bin2hex(random_bytes(16));
    $newDeviceId = true;
}
$setDeviceCookie = static function () use (&$newDeviceId, $deviceId, $now): void {
    if (!$newDeviceId) {
        return;
    }

    setcookie('pc_device', $deviceId, [
        'expires' => $now + 31536000,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    $newDeviceId = false;
};

 $ipWindowMinutes = (int)ceil(IP_WINDOW_SECONDS / 60);
 $ipFailures = db_scalar(
    "SELECT COUNT(*) FROM activity_logs WHERE action='login_failed' AND ip_address=? AND created_at >= DATE_SUB(NOW(), INTERVAL $ipWindowMinutes MINUTE)",
    [$ip]
);
if ((int)$ipFailures > IP_FAILURE_LIMIT) {
    $setDeviceCookie();
    log_activity(null, 'login_locked', 'IP login limit reached');
    flash_set('Too many failed attempts from this network. Try again in 10 minutes.', 'warning');
    redirect('../index.php?mode=' . $role);
}

 $throttle = db()->prepare('SELECT fail_count, last_failed_at, locked_until FROM login_throttle WHERE device_id=?');
 $throttle->execute([$deviceId]);
 $lock = $throttle->fetch();
if ($lock && (int)$lock['locked_until'] > $now) {
    $minutes = (int)ceil(((int)$lock['locked_until'] - $now) / 60);
    $setDeviceCookie();
    log_activity(null, 'login_locked', 'Device login limit reached');
    flash_set('Too many failed attempts. Try again in ' . $minutes . ' minute(s).', 'warning');
    redirect('../index.php?mode=' . $role);
}

if ($identifier === '' || $password === '') {
    $setDeviceCookie();
    flash_set('Please enter your ' . ($role === 'admin' ? 'User ID' : 'Student Number') . ' and password.', 'danger');
    redirect('../index.php?mode=' . $role);
}

 $st = db()->prepare('SELECT * FROM users WHERE user_id = ? LIMIT 1');
 $st->execute([$identifier]);
 $user = $st->fetch();

 $verified = password_verify($password, $user ? $user['password'] : '$2y$10$irFnL7T7IZ9MKHu6S8Bmd.RXbVBQjhOtGojF/n4LpeBGePgC/OcX6');
if (!$user || !$verified) {
    $setDeviceCookie();
    $failCount = $lock && (int)$lock['last_failed_at'] >= $now - IP_WINDOW_SECONDS ? (int)$lock['fail_count'] : 0;
    $failCount++;
    $lockedUntil = 0;
    if ($failCount >= DEVICE_FAILURE_LIMIT) {
        $failCount = 0;
        $lockedUntil = $now + DEVICE_LOCK_SECONDS;
    }
    db()->prepare('INSERT INTO login_throttle (device_id,ip_address,fail_count,last_failed_at,locked_until)
        VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE ip_address=VALUES(ip_address),fail_count=VALUES(fail_count),last_failed_at=VALUES(last_failed_at),locked_until=VALUES(locked_until)')
       ->execute([$deviceId, $ip, $failCount, $now, $lockedUntil]);
    log_activity(null, 'login_failed', 'Invalid credentials');
    if ($lockedUntil) log_activity(null, 'login_locked', 'Device login limit reached');
    flash_set('Invalid credentials. Please try again.', 'danger');
    redirect('../index.php?mode=' . $role);
}
if ($user['status'] !== 'active') {
    $setDeviceCookie();
    flash_set('This account is inactive. Please contact the administrator.', 'warning');
    redirect('../index.php?mode=' . $role);
}
if ($role === 'admin' && $user['role'] !== 'admin') {
    flash_set('This is not an administrator account. Use the Student Log in instead.', 'warning');
    redirect('../index.php?mode=' . $role);
}
if ($role === 'student' && $user['role'] === 'admin') {
    flash_set('Administrator accounts must use the Admin Log in.', 'warning');
    redirect('../index.php?mode=' . $role);
}
if ($role === 'student' && !in_array($user['role'], ['student', 'faculty', 'staff'], true)) {
    flash_set('This account cannot use the Student Log in.', 'warning');
    redirect('../index.php?mode=' . $role);
}

db()->prepare('DELETE FROM login_throttle WHERE device_id=?')->execute([$deviceId]);

$setDeviceCookie();
login_session($user);

if (!empty($_POST['remember'])) {
    $token = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET remember_token=? WHERE id=?')->execute([hash('sha256', $token), (int)$user['id']]);
    setcookie('pc_remember', $token, ['expires' => time() + 2592000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}

log_activity((int)$user['id'], 'login', ucfirst($user['role']) . ' logged in');
flash_set('Welcome back, ' . $user['first_name'] . '!');
redirect($user['role'] === 'admin' ? '../admin/dashboard.php' : '../user/dashboard.php');