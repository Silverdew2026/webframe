<?php
page_title('登录 / Login');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $row = \auth\findUser($dblj, $username);
    if ($row === null || !password_verify($password, $row['password_hash'])) {
        $error = '账号或密码错误 / Invalid username or password';
    } else {
        $sid = \auth\createSession($dblj, (int)$row['id']);
        redirect(url('home'));
    }
}
$flashMsg = flash();
?>
<h1>登录 / Login</h1>
<?php if ($flashMsg !== ''): ?><div class="status-message"><?= e($flashMsg) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="status-message"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="?cmd=<?= $encode->encode('cmd=login') ?>">
    <p>账号 / Username<br><input type="text" name="username" required></p>
    <p>密码 / Password<br><input type="password" name="password" required></p>
    <p><button type="submit">登录 / Login</button></p>
</form>
<p><a href="?cmd=<?= $encode->encode('cmd=register') ?>">注册 / Register</a>
 | <a href="?cmd=<?= $encode->encode('cmd=about') ?>">关于 / About</a></p>
