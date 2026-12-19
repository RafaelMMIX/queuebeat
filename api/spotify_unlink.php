<?php
require __DIR__ . '/lib.php';
require_post();
$u = require_user();
q('UPDATE users SET sp_rt = NULL, sp_at = NULL, sp_exp = 0 WHERE id = ?', [$u['id']]);
out(['ok' => true]);
