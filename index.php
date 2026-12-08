<?php
/**
 * webframe single entry point.
 *
 * Request lifecycle:
 *   1. decode the obfuscated `cmd` query parameter
 *   2. resolve the session (session-bound sid, idle timeout)
 *   3. look the command up in routes.php and enforce auth/guest rules
 *   4. run optional before-hooks
 *   5. render the module into a buffer, then emit one shared HTML shell
 */
ob_start();

require_once __DIR__ . '/bootstrap.php';

header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

session_start();

$params = [];
parse_str($_SERVER['QUERY_STRING'] ?? '', $params);
$decoded = $encode->decode((string)($params['cmd'] ?? ''));
if ($decoded !== '') {
    parse_str($decoded, $params);
}

$cmd = (string)($params['cmd'] ?? '');
$sid = (string)($params['sid'] ?? '');

$sessionSid = $_SESSION['wf_sid'] ?? '';
if ($sessionSid !== '' && $sessionSid !== $sid) {
    $sid = $sessionSid;
}

$user = \auth\loadSession($dblj, $sid);

if ($user !== null) {
    $timeout = (int)($config['session']['timeout'] ?? 600);
    $idle = time() - strtotime($user['last_active']);
    if ($timeout > 0 && $idle >= $timeout) {
        \auth\destroySession($dblj, $sid);
        $user = null;
        $sid = '';
        flash('会话已超时，请重新登录 / Session expired, please log in again.');
    } else {
        \auth\touchSession($dblj, $sid);
        $_SESSION['wf_sid'] = $sid;
    }
}

if ($cmd === '') {
    $cmd = $user !== null ? 'home' : 'login';
}

$route = $routes[$cmd] ?? null;

if ($route === null) {
    http_response_code(404);
    $moduleFile = __DIR__ . '/modules/404.php';
} elseif (!empty($route['guest']) && $user !== null) {
    redirect(url('home'));
} elseif (($route['auth'] ?? true) && $user === null) {
    flash('请先登录 / Please log in first.');
    redirect('?cmd=' . $encode->encode('cmd=login'));
} else {
    $moduleFile = __DIR__ . '/modules/' . $route['module'];
}

/**
 * Before-hooks: callables run after routing/auth, before rendering.
 * Register from bootstrap or modules: $GLOBALS['beforeHooks'][] = function(...) {...};
 * A hook may redirect()/exit to take over the request.
 */
foreach (($GLOBALS['beforeHooks'] ?? []) as $hook) {
    if (is_callable($hook)) {
        $hook($cmd, $params, $user, $dblj);
    }
}

$pageHtml = '';
if (is_file($moduleFile)) {
    ob_start();
    include $moduleFile;
    $pageHtml = (string)ob_get_clean();
}
$pageTitle = trim((string)($GLOBALS['pageTitle'] ?? ''));
if ($pageTitle === '') {
    $pageTitle = $config['app_name'] ?? 'webframe';
}

ob_end_clean();
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="css/base.css">
</head>
<body>
<div class="container">
<?= $pageHtml ?>
</div>
<?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
