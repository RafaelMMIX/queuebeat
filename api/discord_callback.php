<?php
require __DIR__ . '/lib.php';
start_session();
$back = cfg('base_url') . '#tab=pro';
$state = $_SESSION['dstate'] ?? '';
unset($_SESSION['dstate']);
if (empty($_GET['code']) || $state === '' || !hash_equals($state, (string) ($_GET['state'] ?? ''))) redirect($back . '&err=discord');

[$c, $t] = discord_token(['grant_type' => 'authorization_code', 'code' => $_GET['code'], 'redirect_uri' => discord_redirect()]);
if ($c !== 200 || empty($t['access_token'])) redirect($back . '&err=discord');
[$c, $me] = http('GET', DISCORD_API . '/users/@me', ['Authorization: Bearer ' . $t['access_token']]);
if ($c !== 200 || empty($me['id'])) redirect($back . '&err=discord');

$member = discord_is_member($t['access_token']) ? 1 : 0;
$name = $me['global_name'] ?? $me['username'] ?? 'Utilisateur';
$avatar = !empty($me['avatar']) ? "https://cdn.discordapp.com/avatars/{$me['id']}/{$me['avatar']}.png?size=128" : null;

$row = q('SELECT id FROM users WHERE discord_id = ?', [$me['id']])->fetch();
if ($row) {
  $id = $row['id'];
  q('UPDATE users SET username = ?, avatar = ?, discord_rt = ?, is_member = ?, checked_at = ? WHERE id = ?',
    [$name, $avatar, $t['refresh_token'] ?? null, $member, time(), $id]);
} else {
  q('INSERT INTO users (discord_id, username, avatar, discord_rt, is_member, checked_at, api_key, created_at) VALUES (?,?,?,?,?,?,?,?)',
    [$me['id'], $name, $avatar, $t['refresh_token'] ?? null, $member, time(), bin2hex(random_bytes(16)), time()]);
  $id = db()->lastInsertId();
}
session_regenerate_id(true);
$_SESSION['uid'] = (int) $id;
redirect($back);
