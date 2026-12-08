<?php
page_title('关于 / About');
?>
<h1>关于 webframe / About</h1>
<div class="section">
    <div class="section-content">
        webframe 是一个零依赖的微型 PHP 框架：单入口、加密命令路由、会话守卫、模块化页面。
        本页面是公开路由示例（routes.php 中 auth=false），无需登录即可访问。
        <br><br>
        webframe is a zero-dependency micro PHP framework: single entry point, obfuscated
        command routing, session guard and modular pages. This page demonstrates a public
        route (auth=false in routes.php) — no login required.
    </div>
</div>
<p><a href="?cmd=<?= $encode->encode('cmd=login') ?>">登录 / Login</a></p>
