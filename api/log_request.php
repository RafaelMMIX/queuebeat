<?php
// Appelé par l'overlay (OBS) quand une song request est ajoutée. Authentifié par la clé Pro.
require __DIR__ . '/lib.php';
require_post();
$b = body_json();
$key = (string) ($b['key'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $key)) fail(400, 'Clé invalide');
$u = q('SELECT id, is_member FROM users WHERE api_key = ?', [$key])->fetch();
if (!$u || !$u['is_member']) fail(403, 'Clé Pro inconnue');
$last = (int) q('SELECT MAX(at) FROM requests WHERE user_id = ?', [$u['id']])->fetchColumn();
if ($last > (time() - 2) * 1000) fail(429, 'Trop rapide');
$t = is_array($b['track'] ?? null) ? $b['track'] : [];
$cut = function ($v, $n) { return mb_substr(trim((string) $v), 0, $n); };
q('INSERT INTO requests (user_id, at, viewer, track_id, name, artists, image) VALUES (?,?,?,?,?,?,?)', [
  $u['id'], (int) round(microtime(true) * 1000), $cut($b['viewer'] ?? '?', 64), $cut($t['id'] ?? '', 64),
  $cut($t['name'] ?? '', 200), $cut($t['artists'] ?? '', 300),
  preg_match('#^https://i\.scdn\.co/#', (string) ($t['image'] ?? '')) ? $cut($t['image'], 300) : null,
]);
out(['ok' => true]);
