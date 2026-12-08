<?php
page_title('记事本 / Notes');

$uid = (int)$user['uid'];
$action = (string)($params['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $body = trim((string)($_POST['body'] ?? ''));
        if ($body !== '' && mb_strlen($body) <= 500) {
            $dblj->prepare('INSERT INTO notes (uid, body, created_at) VALUES (?, ?, ?)')
                 ->execute([$uid, $body, date('Y-m-d H:i:s')]);
            flash('已添加 / Added.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $dblj->prepare('DELETE FROM notes WHERE id = ? AND uid = ?')->execute([$id, $uid]);
        flash('已删除 / Deleted.');
    }
    redirect(url('notes'));
}

$stmt = $dblj->prepare('SELECT id, body, created_at FROM notes WHERE uid = ? ORDER BY id DESC LIMIT 50');
$stmt->execute([$uid]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$flashMsg = flash();
?>
<h1>记事本示例 / Notes demo</h1>
<?php if ($flashMsg !== ''): ?><div class="status-message"><?= e($flashMsg) ?></div><?php endif; ?>
<form method="post" action="<?= url('notes', ['action' => 'add']) ?>">
    <p><textarea name="body" rows="3" maxlength="500" placeholder="写点什么 / Write something..." required></textarea></p>
    <p><button type="submit">添加 / Add</button></p>
</form>
<div class="section">
<?php if (!$notes): ?>
    <p>暂无记录 / No notes yet.</p>
<?php else: ?>
    <?php foreach ($notes as $n): ?>
        <div class="log-item">
            <span class="log-time"><?= e($n['created_at']) ?></span>
            <?= e($n['body']) ?>
            <form method="post" action="<?= url('notes', ['action' => 'delete']) ?>" style="display:inline">
                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                <button type="submit" class="link-btn">删除 / Del</button>
            </form>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>
<p><a href="<?= url('home') ?>">返回首页 / Home</a></p>
