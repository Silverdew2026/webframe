<?php
page_title('首页 / Home');
?>
<h1><?= e($config['app_name']) ?></h1>
<p>欢迎，<?= e($user['username']) ?> / Welcome, <?= e($user['username']) ?></p>
<div class="section">
    <div class="section-title">导航 / Navigation</div>
    <div class="bottom-nav">
        <a href="<?= url('notes') ?>">记事本示例 / Notes demo</a>
        <a href="<?= url('profile') ?>">个人资料 / Profile</a>
        <a href="?cmd=<?= $encode->encode('cmd=about') ?>">关于 / About</a>
        <a href="<?= url('logout') ?>">退出 / Logout</a>
    </div>
</div>
<div class="section">
    <div class="section-title">扩展指南 / Extending</div>
    <div class="section-content">
        新增页面只需两步：在 modules/ 下创建 PHP 文件，然后在 routes.php 注册一行。
        <br>To add a page: create a file under modules/, then register one line in routes.php.
    </div>
</div>
