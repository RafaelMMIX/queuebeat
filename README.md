<p align="center"><img src="assets/banner.png" alt="QueueBeat" width="800"></p>

# QueueBeat

Un overlay OBS gratuit qui affiche le son Spotify en cours sur ton live, avec des **song requests par points de chaîne Twitch**.

Tout tient dans **un seul fichier HTML**, sans serveur, sans bot à lancer et sans compte à créer chez moi.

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

## 🚀 Utilisation

1. Ouvre la page : **https://rafaelmmix.github.io/queuebeat/**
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

- Aucun serveur : la page parle directement à Spotify et à Twitch depuis ton navigateur ou OBS.
- Aucun secret dans le code : chacun utilise ses propres apps Spotify et Twitch (connexion PKCE / implicite).
- Tes connexions sont stockées dans **le lien OBS** et dans le stockage local du navigateur. **Ne montre jamais ce lien en live et ne le partage pas.**

## 🛠️ Héberger ta propre copie

Fork le dépôt, active **GitHub Pages** (Settings → Pages → branche `main`) et utilise ta propre adresse. N'importe quel hébergement en **https** marche aussi.

## ❓ Problèmes fréquents

- **« INVALID_CLIENT: Invalid redirect URI »** : l'adresse de retour dans ton app Spotify ou Twitch doit être *exactement* celle affichée sur la page, `/` final compris.
- **« Spotify n'est ouvert sur aucun appareil »** : lance un son sur Spotify avant le live.
- **« Spotify Premium requis »** : l'ajout à la file n'est possible qu'avec Premium.
- **« Connexion Twitch expirée »** : refais la connexion Twitch dans la page de config, puis recopie le lien dans OBS.

## 📄 Licence

MIT, fais-en ce que tu veux. Un petit crédit fait toujours plaisir 💚
