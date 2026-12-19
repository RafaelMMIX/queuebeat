<?php
// Supprime toutes les données de l'utilisateur connecté
require __DIR__ . '/lib.php';
require_post();
$u = require_user();
q('DELETE FROM plays WHERE user_id = ?', [$u['id']]);
q('DELETE FROM requests WHERE user_id = ?', [$u['id']]);
q('DELETE FROM users WHERE id = ?', [$u['id']]);
$_SESSION = [];
session_destroy();
out(['ok' => true]);
