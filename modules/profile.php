<?php
page_title('个人资料 / Profile');
$flashMsg = flash();
$stmt = $dblj->prepare('SELECT username, created_at FROM userinfo WHERE id = ?');
$stmt->execute([(int)$user['uid']]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<h1>个人资料 / Profile</h1>
<?php if ($flashMsg !== ''): ?><div class="status-message"><?= e($flashMsg) ?></div><?php endif; ?>
<div class="section">
    <div class="attr-row"><span class="attr-label">账号 / Username</span><span class="attr-value"><?= e($me['username'] ?? '') ?></span></div>
    <div class="attr-row"><span class="attr-label">注册时间 / Joined</span><span class="attr-value"><?= e($me['created_at'] ?? '') ?></span></div>
    <div class="attr-row"><span class="attr-label">会话 / Session</span><span class="attr-value"><?= e(substr($sid, 0, 8)) ?>…</span></div>
</div>
<div class="bottom-nav">
    <a href="<?= url('changepass') ?>">修改密码 / Change password</a>
    <a href="<?= url('home') ?>">返回首页 / Home</a>
</div>
