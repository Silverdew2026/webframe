<?php
page_title('注册 / Register');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim((string)($_POST['username'] ?? ''));
    $password  = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{4,32}$/', $username)) {
        $error = '账号需为 4-32 位字母/数字/下划线 / Username must be 4-32 chars of letters, digits or underscore';
    } elseif (strlen($password) < 6) {
        $error = '密码至少 6 位 / Password must be at least 6 characters';
    } elseif ($password !== $password2) {
        $error = '两次输入密码不一致 / Passwords do not match';
    } elseif (\auth\findUser($dblj, $username) !== null) {
        $error = '账号已存在 / Username already taken';
    } else {
        $dblj->prepare('INSERT INTO userinfo (username, password_hash, created_at) VALUES (?, ?, ?)')
             ->execute([$username, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
        flash('注册成功，请登录 / Registered, please log in.');
        redirect('?cmd=' . $encode->encode('cmd=login'));
    }
}
?>
<h1>注册 / Register</h1>
<?php if ($error !== ''): ?><div class="status-message"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="?cmd=<?= $encode->encode('cmd=register') ?>">
    <p>账号 / Username<br><input type="text" name="username" required></p>
    <p>密码 / Password<br><input type="password" name="password" required></p>
    <p>确认密码 / Confirm<br><input type="password" name="password2" required></p>
    <p><button type="submit">注册 / Register</button></p>
</form>
<p><a href="?cmd=<?= $encode->encode('cmd=login') ?>">返回登录 / Back to login</a></p>
