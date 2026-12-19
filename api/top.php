<?php
// Tops calculés par Spotify (utile au début, avant d'avoir de l'historique)
require __DIR__ . '/lib.php';
$u = require_member();
$tr = (string) ($_GET['range'] ?? 'medium_term');
if (!in_array($tr, ['short_term', 'medium_term', 'long_term'], true)) $tr = 'medium_term';
$ck = 'top_' . $tr;
if (!empty($_SESSION[$ck]) && $_SESSION[$ck]['t'] > time() - 3600) out($_SESSION[$ck]['d']);
if (empty($u['sp_rt'])) fail(409, 'Spotify pas lié');

[$c1, $t] = sp_get($u, '/me/top/tracks?limit=10&time_range=' . $tr);
[$c2, $a] = sp_get($u, '/me/top/artists?limit=10&time_range=' . $tr);
if ($c1 !== 200 || $c2 !== 200) fail(502, 'Spotify ne répond pas');
$img = function ($imgs) { return $imgs[1]['url'] ?? ($imgs[0]['url'] ?? null); };
$d = [
  'tracks' => array_map(function ($x) use ($img) {
    return ['name' => $x['name'], 'artists' => implode(', ', array_column($x['artists'] ?? [], 'name')),
      'image' => $img($x['album']['images'] ?? []), 'url' => $x['external_urls']['spotify'] ?? null];
  }, $t['items'] ?? []),
  'artists' => array_map(function ($x) use ($img) {
    return ['name' => $x['name'], 'image' => $img($x['images'] ?? []), 'url' => $x['external_urls']['spotify'] ?? null];
  }, $a['items'] ?? []),
];
$_SESSION[$ck] = ['t' => time(), 'd' => $d];
out($d);
