<p align="center"><img src="assets/banner.png" alt="QueueBeat" width="800"></p>

# QueueBeat

Un overlay OBS gratuit qui affiche le son Spotify en cours sur ton live, avec des **song requests par points de chaîne Twitch**.

L'overlay et la file d'attente tiennent dans **un seul fichier HTML**, sans serveur, sans bot à lancer et sans compte à créer. La version **Pro** (stats d'écoute) ajoute un petit serveur PHP, optionnel.

## ✨ Fonctionnalités

- Pochette, titre, artiste et barre de progression fluide
- Couleur d'accent qui s'adapte à chaque pochette
- Animation d'entrée, égaliseur animé, défilement des titres trop longs
- Se cache tout seul quand la musique est en pause (option)
- 4 positions : bas gauche, bas droite, haut gauche, haut droite
- **Song requests** : les viewers dépensent des points de chaîne pour ajouter un son à ta file Spotify
  - Recherche par titre + artiste, ou lien Spotify
  - Bulle « X a ajouté… » à l'écran et « Demandé par X » quand le son passe
  - Message dans le chat
  - **Remboursement automatique** si le son est introuvable, explicite ou trop long
  - Filtre des sons explicites et durée max réglables
- **File d'attente** : le son en cours et les prochains sons de ta file Spotify, en direct

### ⭐ QueueBeat Pro (gratuit pour les membres du serveur Discord)

Sur **https://www.rflh.fr/queuebeat/**, connecte-toi avec Discord : si tu as rejoint le serveur, tu débloques :
- ⏱️ ton temps d'écoute : aujourd'hui, sur 7 jours, 30 jours ou depuis le début
- 🏆 tes sons et artistes les plus joués
- 📊 tes heures et jours d'écoute préférés
- 🎟️ les stats de tes song requests : qui demande le plus, quels sons
- 🎶 les song requests repérées dans ta file d'attente

## 🚀 Utilisation

> 💡 **Pas envie de l'héberger toi-même ?** Va directement sur **https://www.rflh.fr/queuebeat/**, rien à installer.
> Tes connexions restent dans ton navigateur et dans ton lien OBS : rien n'est envoyé au site.

1. Ouvre la page : **https://www.rflh.fr/queuebeat/** (ou ta propre copie, voir plus bas).
   Pour voir le design sans rien configurer, ajoute `#demo=1` à la fin de l'adresse.
2. Suis les étapes affichées :
   - crée une app sur le [dashboard Spotify](https://developer.spotify.com/dashboard) et colle son Client ID ;
   - *(optionnel)* crée une app sur la [console Twitch](https://dev.twitch.tv/console/apps) pour les song requests, puis crée la récompense depuis la page.
3. Copie le lien généré dans OBS : **Sources → Navigateur**, en **500 × 220**.

## 📋 Ce qu'il faut

| | Overlay seul | Song requests |
|---|:-:|:-:|
| Compte Spotify | ✅ | ✅ |
| Spotify Premium | – | ✅ |
| Affilié ou partenaire Twitch | – | ✅ |
| Spotify ouvert sur un appareil pendant le live | ✅ | ✅ |

## 🔒 Confidentialité

- Overlay et file d'attente : aucun serveur, la page parle directement à Spotify et à Twitch depuis ton navigateur ou OBS.
- Pro : le serveur enregistre ton pseudo Discord et les sons que tu écoutes (titre, artiste, heure) pour calculer tes stats. Le bouton **Supprimer toutes mes données** efface tout, d'un coup.
- Aucun secret dans le code : chacun utilise ses propres apps Spotify et Twitch (connexion PKCE / implicite).
- Tes connexions sont stockées dans **le lien OBS** et dans le stockage local du navigateur. **Ne montre jamais ce lien en live et ne le partage pas.**

## 🛠️ Héberger ta propre copie

Fork le dépôt, active **GitHub Pages** (Settings → Pages → branche `main`) et utilise ta propre adresse. N'importe quel hébergement en **https** marche aussi.
Sans le dossier `api/` (ou sur GitHub Pages), l'onglet Pro renvoie simplement vers la page officielle.

Pour héberger aussi le Pro (PHP), suis **[INSTALL-PRO.md](INSTALL-PRO.md)**.

## ❓ Problèmes fréquents

- **« INVALID_CLIENT: Invalid redirect URI »** : l'adresse de retour dans ton app Spotify ou Twitch doit être *exactement* celle affichée sur la page, `/` final compris.
- **« Spotify n'est ouvert sur aucun appareil »** : lance un son sur Spotify avant le live.
- **« Spotify Premium requis »** : l'ajout à la file n'est possible qu'avec Premium.
- **« Connexion Twitch expirée »** : refais la connexion Twitch dans la page de config, puis recopie le lien dans OBS.

## 📄 Licence

MIT, fais-en ce que tu veux. Un petit crédit fait toujours plaisir 💚
