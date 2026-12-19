<?php
// Copie ce fichier en "config.php" (dans le même dossier) puis remplis les valeurs.
// config.php ne doit JAMAIS être envoyé sur GitHub (il est dans .gitignore).

return [
  // Adresse publique de la page QueueBeat, avec le / final.
  'base_url' => 'https://www.rflh.fr/queuebeat/',

  // App Discord : https://discord.com/developers/applications → ton app → OAuth2
  // Redirect à ajouter dans l'app : <base_url>api/discord_callback.php
  'discord_client_id'     => '',
  'discord_client_secret' => '',

  // Serveur Discord qui donne l'accès Pro
  'discord_guild_id' => '1575611211146461194',
  // Lien d'invitation affiché aux gens qui ne sont pas encore sur le serveur (facultatif)
  'discord_invite'   => '',

  // Base de données. SQLite (un simple fichier) marche partout où PHP a pdo_sqlite.
  // Pour MySQL : 'mysql:host=xxx.mysql.db;dbname=xxx;charset=utf8mb4' + db_user / db_pass
  'db_dsn'  => 'sqlite:' . __DIR__ . '/data/queuebeat.sqlite',
  'db_user' => null,
  'db_pass' => null,

  // Clé secrète pour lancer cron.php depuis une URL (?key=...). Mets une longue chaîne au hasard.
  'cron_key' => '',

  // Fuseau horaire utilisé pour les stats par heure / par jour
  'timezone' => 'Europe/Paris',
];
