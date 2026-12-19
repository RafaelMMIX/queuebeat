<?php
require __DIR__ . '/lib.php';
require_post();
start_session();
$_SESSION = [];
session_destroy();
out(['ok' => true]);
