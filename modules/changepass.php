<?php
page_title('修改密码 / Change password');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old  = (string)($_POST['oldpass'] ?? '');
    $new  = (string)($_POST['newpass'] ?? '');
    $new2 = (string)($_POST['newpass2'] ?? '');
    $row  = \auth\findUser($dblj, $user['username']);

    if ($row === null || !password_verify($old, $row['password_hash'])) {
        $error = '旧密码错误 / Old password is incorrect';
    } elseif (strlen($new) < 6) {
        $error = '新密码至少 6 位 / New password must be at least 6 characters';
    } elseif ($new !== $new2) {
        $error = '两次输入密码不一致 / Passwords do not match';
    } else {
        $dblj->prepare('UPDATE userinfo SET password_hash = ? WHERE id = ?')
             ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$user['uid']]);
        flash('密码已修改 / Password changed.');
        redirect(url('profile'));
    }
}
?>
<h1>修改密码 / Change password</h1>
<?php if ($error !== ''): ?><div class="status-message"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= url('changepass') ?>">
    <p>旧密码 / Old password<br><input type="password" name="oldpass" required></p>
    <p>新密码 / New password<br><input type="password" name="newpass" required></p>
    <p>确认新密码 / Confirm<br><input type="password" name="newpass2" required></p>
    <p><button type="submit">确认修改 / Submit</button></p>
</form>
<p><a href="<?= url('profile') ?>">返回 / Back</a></p>
