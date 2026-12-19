# ⭐ Installer QueueBeat Pro sur ton serveur

Le Pro a besoin d'un hébergement avec **PHP 7.4 ou plus**, les extensions **curl** et **pdo_sqlite** (ou MySQL), et du **https**. Un hébergement mutualisé OVH convient.

## 1. Envoyer les fichiers

Envoie tout le dépôt dans un dossier de ton site, par exemple `www/queuebeat/` (FileZilla) :

```
queuebeat/
├── index.html
├── assets/
└── api/
    ├── .htaccess        ← bloque l'accès direct à la config
    ├── data/.htaccess   ← bloque l'accès à la base de données
    └── *.php
```

Vérifie que les fichiers `.htaccess` sont bien envoyés : FileZilla les cache parfois (Serveur → Forcer l'affichage des fichiers cachés).

## 2. Créer l'app Discord

1. https://discord.com/developers/applications → **New Application** (nom : QueueBeat).
2. **OAuth2** → **Redirects** → ajoute `https://www.rflh.fr/queuebeat/api/discord_callback.php` (avec ton adresse).
3. Copie le **Client ID** et le **Client Secret** (Reset Secret). Ne partage jamais le secret.

## 3. Remplir la config

Copie `api/config.example.php` en `api/config.php` et remplis :

| Clé | Valeur |
|---|---|
| `base_url` | l'adresse de la page, avec le `/` final, par ex. `https://www.rflh.fr/queuebeat/` |
| `discord_client_id` / `discord_client_secret` | ceux de l'étape 2 |
| `discord_guild_id` | l'ID du serveur Discord qui donne le Pro |
| `discord_invite` | un lien d'invitation permanent vers ce serveur (facultatif, mais conseillé) |
| `cron_key` | une longue chaîne au hasard |

Par défaut, la base est un fichier SQLite créé tout seul dans `api/data/`. Si ton hébergement n'a pas `pdo_sqlite`, mets les infos MySQL (`db_dsn`, `db_user`, `db_pass`) de ton espace client.

`config.php` est dans `.gitignore` : il ne partira jamais sur GitHub.

## 4. Programmer la synchro (toutes les heures)

Spotify ne garde que les 50 derniers sons écoutés, alors le serveur doit passer régulièrement.

- **OVH** : Espace client → Hébergements → **Tâches planifiées - Cron** → Ajouter. Commande : `www/queuebeat/api/cron.php`, langage PHP, fréquence : **toutes les heures**.
- **Ailleurs** : appelle `https://.../queuebeat/api/cron.php?key=TA_CRON_KEY` toutes les heures (cron-job.org par exemple).

Les stats se mettent aussi à jour chaque fois qu'un membre ouvre l'onglet Pro.

## 5. Tester

1. Ouvre `https://.../queuebeat/`, fais la config Spotify, puis l'onglet **⭐ Pro** → **Se connecter avec Discord**.
2. Si tu es sur le serveur : **Lier Spotify pour mes stats**.
3. Ouvre `https://.../queuebeat/api/config.php` : la page doit être **vide ou bloquée** (403). Si tu vois du texte, les `.htaccess` ne sont pas actifs.

## Problèmes fréquents

- **« QueueBeat Pro n'est pas configuré sur ce serveur »** : `api/config.php` manque.
- **« Base de données inaccessible »** : le dossier `api/data/` n'est pas inscriptible, ou `pdo_sqlite` manque → passe sur MySQL.
- **Discord renvoie « Invalid OAuth2 redirect_uri »** : la redirection de l'app doit être exactement `<base_url>api/discord_callback.php`.
- Un membre qui quitte le serveur perd le Pro sous 24 h (vérification quotidienne).
