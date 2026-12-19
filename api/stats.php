<?php
require __DIR__ . '/lib.php';
$u = require_member();
if (!empty($u['sp_rt']) && time() - (int) $u['synced_at'] > 120) sync_user($u);

$range = (string) ($_GET['range'] ?? '7d');
$now = time();
if ($range === 'today') $since = strtotime('today');
elseif ($range === '30d') $since = strtotime('today') - 29 * 86400;
elseif ($range === 'all') $since = 0;
else { $range = '7d'; $since = strtotime('today') - 6 * 86400; }

// Axe du graphique : heures (aujourd'hui), jours (7 j / 30 j) ou mois (tout)
$series = [];
if ($range === 'today') {
  for ($h = 0; $h < 24; $h++) $series[(string) $h] = ['label' => $h . 'h', 'ms' => 0];
} elseif ($range === 'all') {
  $first = (int) q('SELECT MIN(played_at) FROM plays WHERE user_id = ?', [$u['id']])->fetchColumn();
  $start = $first ? max(strtotime(date('Y-m-01', intdiv($first, 1000))), strtotime('first day of -23 months', strtotime(date('Y-m-01')))) : strtotime(date('Y-m-01'));
  for ($t = $start; $t <= $now; $t = strtotime('+1 month', $t)) $series[date('Y-m', $t)] = ['label' => date('m/y', $t), 'ms' => 0];
} else {
  for ($t = $since; $t <= $now; $t = strtotime("+1 day", $t)) $series[date('Y-m-d', $t)] = ['label' => date('d/m', $t), 'ms' => 0];
}

$rows = q('SELECT played_at, track_id, name, artist, artists, image, duration_ms FROM plays WHERE user_id = ? AND played_at >= ? ORDER BY played_at DESC',
  [$u['id'], $since * 1000])->fetchAll();

$total = 0; $tracks = []; $artists = []; $hours = array_fill(0, 24, 0); $days = array_fill(0, 7, 0);
foreach ($rows as $r) {
  $ts = intdiv((int) $r['played_at'], 1000);
  $d = (int) $r['duration_ms'];
  $total += $d;
  $hours[(int) date('G', $ts)] += $d;
  $days[(int) date('N', $ts) - 1] += $d;
  $key = $range === 'today' ? date('G', $ts) : ($range === 'all' ? date('Y-m', $ts) : date('Y-m-d', $ts));
  if (isset($series[$key])) $series[$key]['ms'] += $d;

  $tk = $r['track_id'] ?: $r['name'];
  if (!isset($tracks[$tk])) $tracks[$tk] = ['name' => $r['name'], 'artists' => $r['artists'], 'image' => $r['image'], 'id' => $r['track_id'], 'count' => 0, 'ms' => 0];
  $tracks[$tk]['count']++; $tracks[$tk]['ms'] += $d;

  $ak = $r['artist'] ?: '?';
  if (!isset($artists[$ak])) $artists[$ak] = ['name' => $ak, 'image' => $r['image'], 'count' => 0, 'ms' => 0];
  $artists[$ak]['count']++; $artists[$ak]['ms'] += $d;
}
$top = function ($arr) {
  $arr = array_values($arr);
  usort($arr, function ($a, $b) { return [$b['count'], $b['ms']] <=> [$a['count'], $a['ms']]; });
  return array_map(function ($x) { $x['min'] = round($x['ms'] / 60000); unset($x['ms']); return $x; }, array_slice($arr, 0, 10));
};
$min = function ($ms) { return round($ms / 60000, 1); };

// Song requests
$reqs = q('SELECT at, viewer, track_id, name, artists, image FROM requests WHERE user_id = ? AND at >= ? ORDER BY at DESC',
  [$u['id'], $since * 1000])->fetchAll();
$viewers = []; $reqTracks = [];
foreach ($reqs as $r) {
  $viewers[$r['viewer']] = ($viewers[$r['viewer']] ?? 0) + 1;
  $k = $r['track_id'] ?: $r['name'];
  if (!isset($reqTracks[$k])) $reqTracks[$k] = ['name' => $r['name'], 'artists' => $r['artists'], 'image' => $r['image'], 'count' => 0];
  $reqTracks[$k]['count']++;
}
arsort($viewers);
usort($reqTracks, function ($a, $b) { return $b['count'] <=> $a['count']; });

out([
  'range' => $range,
  'since_first' => ($f = q('SELECT MIN(played_at) FROM plays WHERE user_id = ?', [$u['id']])->fetchColumn()) ? (int) $f : null,
  'synced_at' => (int) $u['synced_at'],
  'spotify' => !empty($u['sp_rt']),
  'total_min' => $min($total),
  'plays' => count($rows),
  'unique_tracks' => count($tracks),
  'unique_artists' => count($artists),
  'top_tracks' => $top($tracks),
  'top_artists' => $top($artists),
  'series' => array_map(function ($s) use ($min) { return ['label' => $s['label'], 'min' => $min($s['ms'])]; }, array_values($series)),
  'hours' => array_map($min, $hours),
  'weekdays' => array_map($min, $days),
  'recent' => array_map(function ($r) {
    return ['at' => (int) $r['played_at'], 'name' => $r['name'], 'artists' => $r['artists'], 'image' => $r['image']];
  }, array_slice($rows, 0, 20)),
  'requests' => [
    'total' => count($reqs),
    'viewers' => array_map(function ($n, $c) { return ['name' => (string) $n, 'count' => $c]; }, array_keys(array_slice($viewers, 0, 10, true)), array_slice($viewers, 0, 10, true)),
    'tracks' => array_slice($reqTracks, 0, 10),
    'recent' => array_slice($reqs, 0, 10),
  ],
]);
