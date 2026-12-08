<?php
\auth\destroySession($dblj, $sid);
session_regenerate_id(true);
flash('已退出 / Logged out.');
redirect('?cmd=' . $encode->encode('cmd=login'));
