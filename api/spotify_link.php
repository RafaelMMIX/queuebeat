<?php
require __DIR__ . '/lib.php';
require_post();
$u = require_member();
$b = body_json();
$cid = (string) ($b['client_id'] ?? '');
$redir = (string) ($b['redirect_uri'] ?? '');
if (!preg_match('/^[A-Za-z0-9]{20,64}$/', $cid) || empty($b['code']) || empty($b['verifier'])) fail(400, 'Données manquantes');
if (strpos($redir, cfg('base_url')) !== 0) fail(400, 'Adresse de retour invalide');

[$c, $j] = sp_token(['grant_type' => 'authorization_code', 'code' => (string) $b['code'], 'redirect_uri' => $redir,
  'client_id' => $cid, 'code_verifier' => (string) $b['verifier']]);
if ($c !== 200 || empty($j['refresh_token'])) fail(400, 'Spotify a refusé : ' . ($j['error_description'] ?? $j['error'] ?? 'erreur inconnue'));

q('UPDATE users SET sp_client_id = ?, sp_rt = ?, sp_at = ?, sp_exp = ?, sp_last = 0, synced_at = 0 WHERE id = ?',
  [$cid, $j['refresh_token'], $j['access_token'], time() + (int) ($j['expires_in'] ?? 3600), $u['id']]);
$u = q('SELECT * FROM users WHERE id = ?', [$u['id']])->fetch();
$n = sync_user($u);
out(['ok' => true, 'imported' => $n]);
