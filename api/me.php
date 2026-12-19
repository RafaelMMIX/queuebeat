<?php
require __DIR__ . '/lib.php';
$u = current_user();
if (!$u) out(['logged' => false, 'configured' => (bool) cfg('discord_client_id')]);
$u = recheck_member($u);
$plays = (int) q('SELECT COUNT(*) FROM plays WHERE user_id = ?', [$u['id']])->fetchColumn();
out([
  'logged' => true,
  'user' => ['name' => $u['username'], 'avatar' => $u['avatar']],
  'member' => (bool) $u['is_member'],
  'invite' => cfg('discord_invite') ?: null,
  'spotify' => !empty($u['sp_rt']),
  'plays' => $plays,
  'api_key' => $u['is_member'] ? $u['api_key'] : null,
]);
