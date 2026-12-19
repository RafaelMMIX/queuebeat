<?php
// QueueBeat Pro : fonctions communes. Ce fichier n'est pas fait pour être ouvert directement.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') { http_response_code(404); exit; }

const DISCORD_API = 'https://discord.com/api/v10';

/* ---------- Config / réponses ---------- */
function cfg($k) {
  static $c = null;
  if ($c === null) {
    $f = __DIR__ . '/config.php';
    if (!is_file($f)) fail(503, "QueueBeat Pro n'est pas configuré sur ce serveur.");
    $c = require $f;
    date_default_timezone_set($c['timezone'] ?? 'Europe/Paris');
  }
  return $c[$k] ?? null;
}
function out($data, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
function fail($code, $msg) { out(['error' => $msg], $code); }
function require_post() {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail(405, 'POST attendu');
  if (($_SERVER['HTTP_X_QUEUEBEAT'] ?? '') !== '1') fail(403, 'Requête refusée');
}
function body_json() {
  $j = json_decode(file_get_contents('php://input') ?: '', true);
  return is_array($j) ? $j : [];
}
function redirect($url) { header('Location: ' . $url, true, 302); exit; }

/* ---------- Base de données ---------- */
function db() {
  static $pdo = null;
  if ($pdo) return $pdo;
  $dsn = cfg('db_dsn');
  if (strpos($dsn, 'sqlite:') === 0) {
    $dir = dirname(substr($dsn, 7));
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
  }
  try {
    $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'), [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
  } catch (Throwable $e) {
    error_log('QueueBeat DB: ' . $e->getMessage());
    fail(500, 'Base de données inaccessible.');
  }
  if (is_sqlite($pdo)) { $pdo->exec('PRAGMA journal_mode=WAL'); $pdo->exec('PRAGMA busy_timeout=5000'); }
  migrate($pdo);
  return $pdo;
}
function is_sqlite($pdo = null) { return ($pdo ?: db())->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'; }
function migrate($pdo) {
  if (is_sqlite($pdo)) {
    $pk = 'INTEGER PRIMARY KEY AUTOINCREMENT'; $s = 'TEXT'; $big = 'INTEGER'; $end = '';
  } else {
    $pk = 'INT AUTO_INCREMENT PRIMARY KEY'; $s = 'VARCHAR(191)'; $big = 'BIGINT'; $end = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
  }
  $pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id $pk, discord_id $s NOT NULL UNIQUE, username TEXT, avatar TEXT, discord_rt TEXT,
    is_member INTEGER NOT NULL DEFAULT 0, checked_at $big NOT NULL DEFAULT 0,
    sp_client_id TEXT, sp_rt TEXT, sp_at TEXT, sp_exp $big NOT NULL DEFAULT 0,
    sp_last $big NOT NULL DEFAULT 0, synced_at $big NOT NULL DEFAULT 0,
    api_key $s UNIQUE, created_at $big NOT NULL DEFAULT 0)$end");
  $pdo->exec("CREATE TABLE IF NOT EXISTS plays (
    id $pk, user_id INTEGER NOT NULL, played_at $big NOT NULL, track_id $s, name TEXT, artist TEXT,
    artists TEXT, album TEXT, image TEXT, duration_ms INTEGER NOT NULL DEFAULT 0,
    UNIQUE (user_id, played_at))$end");
  $pdo->exec("CREATE TABLE IF NOT EXISTS requests (
    id $pk, user_id INTEGER NOT NULL, at $big NOT NULL, viewer $s, track_id $s,
    name TEXT, artists TEXT, image TEXT)$end");
  try { $pdo->exec('CREATE INDEX idx_req_user ON requests (user_id, at)'); } catch (Throwable $e) {}
}
function q($sql, $params = []) { $st = db()->prepare($sql); $st->execute($params); return $st; }

/* ---------- HTTP ---------- */
function http($method, $url, $headers = [], $body = null) {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $headers,
  ]);
  if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? http_build_query($body) : $body);
  $res = curl_exec($ch);
  $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  curl_close($ch);
  if ($res === false) return [0, []];
  $j = json_decode($res, true);
  return [$code, is_array($j) ? $j : []];
}

/* ---------- Session ---------- */
function start_session() {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  $dir = __DIR__ . '/data/sessions';
  if (!is_dir($dir)) @mkdir($dir, 0750, true);
  if (is_dir($dir)) session_save_path($dir);
  $life = 60 * 60 * 24 * 30;
  ini_set('session.gc_maxlifetime', (string) $life);
  session_name('qb_sess');
  session_set_cookie_params([
    'lifetime' => $life, 'path' => parse_url(cfg('base_url'), PHP_URL_PATH) ?: '/',
    'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
  ]);
  session_start();
}
function current_user() {
  start_session();
  if (empty($_SESSION['uid'])) return null;
  return q('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']])->fetch() ?: null;
}
function require_user() { $u = current_user(); if (!$u) fail(401, 'Pas connecté'); return $u; }
function require_member() {
  $u = recheck_member(require_user());
  if (!$u['is_member']) fail(403, 'Réservé aux membres du serveur Discord');
  return $u;
}

/* ---------- Discord ---------- */
function discord_redirect() { return cfg('base_url') . 'api/discord_callback.php'; }
function discord_token($params) {
  return http('POST', DISCORD_API . '/oauth2/token', ['Content-Type: application/x-www-form-urlencoded'],
    $params + ['client_id' => cfg('discord_client_id'), 'client_secret' => cfg('discord_client_secret')]);
}
// true / false, ou null si Discord n'a pas répondu
function discord_is_member($access) {
  [$c, $guilds] = http('GET', DISCORD_API . '/users/@me/guilds?limit=200', ['Authorization: Bearer ' . $access]);
  if ($c !== 200) return null;
  foreach ($guilds as $g) if ((string) ($g['id'] ?? '') === (string) cfg('discord_guild_id')) return true;
  return false;
}
// Revérifie l'appartenance au serveur une fois par jour
function recheck_member($u) {
  if (time() - (int) $u['checked_at'] < 86400) return $u;
  if (empty($u['discord_rt'])) { q('UPDATE users SET is_member = 0, checked_at = ? WHERE id = ?', [time(), $u['id']]); $u['is_member'] = 0; return $u; }
  [$c, $t] = discord_token(['grant_type' => 'refresh_token', 'refresh_token' => $u['discord_rt']]);
  if ($c === 0 || $c >= 500) return $u; // Discord indisponible : on garde le statut actuel
  if ($c !== 200) {
    q('UPDATE users SET is_member = 0, discord_rt = NULL, checked_at = ? WHERE id = ?', [time(), $u['id']]);
    $u['is_member'] = 0; $u['discord_rt'] = null; return $u;
  }
  $m = discord_is_member($t['access_token']);
  if ($m === null) $m = (bool) $u['is_member'];
  q('UPDATE users SET is_member = ?, discord_rt = ?, checked_at = ? WHERE id = ?', [$m ? 1 : 0, $t['refresh_token'] ?? $u['discord_rt'], time(), $u['id']]);
  $u['is_member'] = $m ? 1 : 0; $u['checked_at'] = time();
  return $u;
}

/* ---------- Spotify ---------- */
function sp_token($params) {
  return http('POST', 'https://accounts.spotify.com/api/token', ['Content-Type: application/x-www-form-urlencoded'], $params);
}
function sp_access(&$u) {
  if (empty($u['sp_rt'])) return null;
  if (!empty($u['sp_at']) && (int) $u['sp_exp'] > time() + 60) return $u['sp_at'];
  [$c, $j] = sp_token(['grant_type' => 'refresh_token', 'refresh_token' => $u['sp_rt'], 'client_id' => $u['sp_client_id']]);
  if ($c !== 200) {
    if ($c === 400 && ($j['error'] ?? '') === 'invalid_grant') { // connexion révoquée par l'utilisateur
      q('UPDATE users SET sp_rt = NULL, sp_at = NULL WHERE id = ?', [$u['id']]);
      $u['sp_rt'] = null;
    }
    return null;
  }
  $u['sp_at'] = $j['access_token'];
  $u['sp_exp'] = time() + (int) ($j['expires_in'] ?? 3600);
  if (!empty($j['refresh_token'])) $u['sp_rt'] = $j['refresh_token'];
  q('UPDATE users SET sp_at = ?, sp_exp = ?, sp_rt = ? WHERE id = ?', [$u['sp_at'], $u['sp_exp'], $u['sp_rt'], $u['id']]);
  return $u['sp_at'];
}
function sp_get(&$u, $path) {
  $at = sp_access($u);
  if (!$at) return [0, []];
  return http('GET', 'https://api.spotify.com/v1' . $path, ['Authorization: Bearer ' . $at]);
}
// Récupère les sons écoutés depuis la dernière synchro (Spotify garde les 50 derniers)
function sync_user(&$u) {
  if (empty($u['sp_rt'])) return 0;
  [$c, $j] = sp_get($u, '/me/player/recently-played?limit=50' . ($u['sp_last'] ? '&after=' . $u['sp_last'] : ''));
  if ($c !== 200) return 0;
  $ins = db()->prepare((is_sqlite() ? 'INSERT OR IGNORE' : 'INSERT IGNORE') .
    ' INTO plays (user_id, played_at, track_id, name, artist, artists, album, image, duration_ms) VALUES (?,?,?,?,?,?,?,?,?)');
  $n = 0; $max = (int) $u['sp_last'];
  foreach (($j['items'] ?? []) as $it) {
    $t = $it['track'] ?? null;
    if (!$t || empty($it['played_at'])) continue;
    try { $ms = (int) (new DateTime($it['played_at']))->format('Uv'); } catch (Throwable $e) { continue; }
    $names = array_map(function ($a) { return $a['name'] ?? ''; }, $t['artists'] ?? []);
    $imgs = $t['album']['images'] ?? [];
    $img = $imgs[1]['url'] ?? ($imgs[0]['url'] ?? null);
    $ins->execute([$u['id'], $ms, $t['id'] ?? null, $t['name'] ?? '', $names[0] ?? '', implode(', ', $names),
      $t['album']['name'] ?? '', $img, (int) ($t['duration_ms'] ?? 0)]);
    $n += $ins->rowCount();
    if ($ms > $max) $max = $ms;
  }
  q('UPDATE users SET sp_last = ?, synced_at = ? WHERE id = ?', [$max, time(), $u['id']]);
  $u['sp_last'] = $max; $u['synced_at'] = time();
  return $n;
}
