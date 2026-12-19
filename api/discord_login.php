<?php
require __DIR__ . '/lib.php';
if (!cfg('discord_client_id')) fail(503, 'Connexion Discord pas configurée.');
start_session();
$_SESSION['dstate'] = bin2hex(random_bytes(16));
redirect('https://discord.com/oauth2/authorize?' . http_build_query([
  'client_id' => cfg('discord_client_id'), 'response_type' => 'code', 'redirect_uri' => discord_redirect(),
  'scope' => 'identify guilds', 'state' => $_SESSION['dstate'], 'prompt' => 'none',
], '', '&', PHP_QUERY_RFC3986));
