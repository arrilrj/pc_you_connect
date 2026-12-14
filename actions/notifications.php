<?php
require_once __DIR__ . '/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../index.php');
 $user = require_login();
 $uid = (int)$user['id'];
 $fallback = $user['role'] === 'admin' ? '../admin/dashboard.php' : '../user/notifications.php';
 $candidate = $_POST['back'] ?? null;
 if ($candidate === null && !empty($_SERVER['HTTP_REFERER'])) {
    $referer = $_SERVER['HTTP_REFERER'];
    if (parse_url($referer, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? null)) {
        $refererPath = (string)parse_url($referer, PHP_URL_PATH);
        $section = basename(dirname($refererPath));
        $candidate = in_array($section, ['admin', 'user'], true)
            ? '../' . $section . '/' . basename($refererPath)
            : basename($refererPath);
        $query = parse_url($referer, PHP_URL_QUERY);
        if ($query) $candidate .= '?' . $query;
    }
 }
 $back = safe_back(is_string($candidate) ? $candidate : null, $fallback);

if (($_POST['action'] ?? '') === 'read') {
    db()->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?')->execute([(int)post('id'), $uid]);
} elseif (($_POST['action'] ?? '') === 'read_all') {
    db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);
    flash_set('All notifications marked as read.');
}
redirect($back);