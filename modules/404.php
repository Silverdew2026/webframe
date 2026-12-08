<?php
page_title('404');
?>
<h1>404</h1>
<p>未知命令 / Unknown command: <?= e($cmd) ?></p>
<p><a href="?cmd=<?= $encode->encode('cmd=login') ?>">回到入口 / Back to entry</a></p>
