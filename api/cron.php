<?php
// Synchronise les écoutes de tous les membres Pro.
// OVH : Hébergement → Tâches planifiées (Cron) → script "queuebeat/api/cron.php", toutes les heures.
// Ou par URL : https://.../api/cron.php?key=TA_CRON_KEY
require __DIR__ . '/lib.php';
if (PHP_SAPI !== 'cli') {
  $k = (string) cfg('cron_key');
  if ($k === '' || !hash_equals($k, (string) ($_GET['key'] ?? ''))) fail(403, 'Accès refusé');
}
@set_time_limit(300);
$users = q('SELECT * FROM users WHERE sp_rt IS NOT NULL')->fetchAll();
$total = 0; $done = 0;
foreach ($users as $u) {
  $u = recheck_member($u);
  if (!$u['is_member']) continue;
  $total += sync_user($u);
  $done++;
}
$msg = date('c') . " : $done membre(s) synchronisé(s), $total nouvelle(s) écoute(s)";
if (PHP_SAPI === 'cli') echo $msg, "\n"; else out(['ok' => true, 'message' => $msg]);
