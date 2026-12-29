# ADR 007 — Plateforme no code

| | |
|---|---|
| **Statut** | Accepté |
| **Date** | 22/12/2026 |
| **Tickets** | S2-12 (webhooks HMAC, routes d'administration), S3-10 et S3-11 (automatisations), S3-12 (outil interne) |
| **Exigences** | B7 : grille de choix (≥ 5 critères, ≥ 2 plateformes) et ADR, webhooks HMAC, ≥ 2 automatisations, outil interne, sobriété, ≥ 2 mécanismes de sécurité ; ticket S0-16 : ≥ 3 sources de veille |
| **Détail** | [registre RGPD](../donnees/registre-rgpd.md) (sous-traitants, T7), [contrat d'API](../api/contrat-api.md) (webhooks, `/api/admin/*`) |

## Contexte

Le studio a besoin d'automatisations que les modérateurs et l'équipe peuvent faire évoluer **sans toucher au code du jeu** :
1. **Modération** (S3-10) : un message signalé 3 fois est masqué, puis un modérateur est alerté.
2. **Récapitulatif hebdomadaire** (S3-11) : chaque lundi, les statistiques de la semaine sont envoyées à l'équipe.
3. **Outil interne** (S3-12) : une interface de modération qui remplace une procédure manuelle (consultation de la base, puis tableur).

Contraintes du projet :
- la plateforme **n'accède jamais à la base** : seulement à l'API, avec une clé d'administration à portée limitée ;
- les événements arrivent par **webhooks signés HMAC-SHA256**, horodatés contre le rejeu ;
- les données restent **chez nous** autant que possible (RGPD : le texte d'un message signalé est une donnée personnelle) ;
- le budget est **nul** (projet étudiant) ;
- tout doit se lancer avec `docker compose up` et s'exporter dans le dépôt (`nocode/`).

## Grille de choix

Quatre plateformes ont été comparées. Chaque note va de 1 (mauvais) à 5 (excellent). Le poids traduit l'importance du critère pour ce projet. Les sources sont listées à la fin.

| Critère | Poids | n8n | Activepieces | Node-RED | Make |
|---|---|---|---|---|---|
| 1. **Auto-hébergement Docker**, données chez nous | 3 | 5 — image officielle, auto-hébergement prévu | 5 — image officielle, édition communautaire auto-hébergeable | 5 — image officielle | 1 — service en nuage uniquement, zones de données US ou UE |
| 2. **Licence et coût** pour un usage interne | 2 | 4 — gratuit en usage interne (*Sustainable Use License*), mais licence « fair-code » et non open source au sens de l'OSI | 5 — cœur sous licence MIT | 5 — Apache 2.0 | 3 — offre gratuite plafonnée en opérations |
| 3. **Webhooks entrants et vérification HMAC** | 3 | 4 — nœud Webhook avec corps brut, puis nœud Crypto ou Code ; pas de vérification intégrée | 3 — webhooks présents ; vérification par une étape de code (non vérifié en détail) | 4 — nœud `http in` et nœud `function` | 2 — webhooks présents ; vérification HMAC non vérifiée |
| 4. **Planification, conditions, appels HTTP** à l'API | 2 | 5 — nœuds Schedule, If, HTTP Request | 5 | 5 — nœuds `inject`, `switch`, `http request` | 5 |
| 5. **Outil interne** (formulaire, page pour modérateurs) | 2 | 4 — nœud de formulaire intégré, pages par webhook | 3 — non vérifié en détail | 3 — tableau de bord par un module supplémentaire | 2 — pas d'interface interne native |
| 6. **Export JSON versionnable** des scénarios | 2 | 5 — export et import d'un workflow en JSON | 4 | 5 — flux en JSON | 4 — *blueprints* JSON |
| 7. **Prise en main par un non-développeur**, documentation | 1 | 5 | 4 | 3 — pensé pour des développeurs | 5 |
| 8. **Sobriété** (ressources, purge des exécutions) | 1 | 4 — purge réglable (`EXECUTIONS_DATA_MAX_AGE`) | 4 | 5 — très léger | 3 — hors de notre contrôle |
| **Total pondéré** (sur 80) | | **72** | **66** | **71** | **45** |

Calcul : somme des notes × poids. Par exemple, n8n obtient 5×3 + 4×2 + 4×3 + 5×2 + 4×2 + 5×2 + 5×1 + 4×1 = 72.

**Lecture honnête de la grille.** n8n et Node-RED sont à égalité, à un point près : la grille ne suffit pas à les départager. Deux critères qualitatifs font la différence pour ce projet. D'abord, l'outil interne s'adresse à des **modérateurs non développeurs** : les formulaires intégrés de n8n répondent directement à S3-12. Ensuite, le sujet parle de **no code**, et l'éditeur de n8n est pensé pour ce public, alors que Node-RED demande souvent du JavaScript dans des nœuds `function`. Activepieces vient juste derrière ; Make est nettement éliminé.

## Options étudiées

- **n8n (choisi)** : la meilleure note sur les critères qui comptent ici, l'outil interne (formulaires) et la prise en main par des non-développeurs. Sa licence n'est pas open source au sens strict, mais elle autorise explicitement notre usage, interne et auto-hébergé.
- **Node-RED** : presque à égalité (71 contre 72), très léger et sous licence libre. Il est pensé pour des développeurs et l'Internet des objets ; l'outil interne demande un module de tableau de bord supplémentaire.
- **Activepieces** : licence MIT et interface claire. Plusieurs points (vérification HMAC, formulaires) n'ont pas pu être vérifiés dans la documentation officielle, d'où des notes prudentes.
- **Make** : excellent en prise en main, mais **non auto-hébergeable**. Le texte des messages signalés partirait chez un tiers, et le plafond d'opérations de l'offre gratuite limiterait les essais. Éliminé par le critère 1.

## Décision

**n8n auto-hébergé**, comme service de Docker Compose. Règles d'intégration :

| Mécanisme de sécurité (exigence B7 : au moins 2) | Détail |
|---|---|
| **Webhooks signés** | En-tête `X-Nyx-Signature: sha256=<HMAC>`, calculé sur `"<horodatage>.<corps>"` avec `WEBHOOK_SECRET`. n8n recalcule la signature sur le **corps brut** et compare. Un horodatage de plus de 5 min est refusé (anti-rejeu) |
| **Clé d'administration à portée limitée** | `X-Admin-Key` n'ouvre que `/api/admin/*`. n8n n'a **aucun** accès à la base |
| **Données minimales** | Les webhooks ne contiennent ni e-mail, ni mot de passe, ni jeton (registre RGPD) |
| **Accès à l'éditeur** | Compte propriétaire n8n (gestion des utilisateurs obligatoire depuis n8n 1.0), éditeur non exposé hors du réseau local |
| **Purge** | Exécutions supprimées après 7 jours (`EXECUTIONS_DATA_MAX_AGE=168`, traitement T7) |
| **Envoi après la réponse** | Les webhooks partent **après** la réponse au joueur (`fastcgi_finish_request()`), jamais dans la transaction de jeu. Jusqu'à 5 tentatives, chacune avec le même `X-Nyx-Delivery` pour que n8n ignore un doublon. Tout est journalisé dans `webhook_logs`. Une panne de n8n ne ralentit donc jamais la partie |

## Conséquences

- ✅ Les modérateurs peuvent modifier un seuil ou un message d'alerte dans l'éditeur, sans déploiement du jeu.
- ✅ Les workflows sont exportés en JSON dans `nocode/` et versionnés avec le code.
- ⚠️ **Correction à faire** : `.env.example` contenait `N8N_BASIC_AUTH_USER` et `N8N_BASIC_AUTH_PASSWORD`. L'authentification basique a été **supprimée** en n8n 1.0, et ces variables n'ont plus d'effet. Elles sont remplacées dans cette PR par `N8N_ENCRYPTION_KEY` (chiffrement des identifiants enregistrés), et le compte propriétaire est créé au premier lancement.
- ⚠️ n8n n'a pas de vérification HMAC intégrée au nœud Webhook. La vérification se fait par un nœud Crypto ou Code, en **comparaison à temps constant** dans le nœud Code (`crypto.timingSafeEqual`). Un test de recette (S4-02) envoie une signature fausse et vérifie que le scénario s'arrête.
- ⚠️ La licence peut évoluer. C'est suivi par la veille ci-dessous ; la sortie serait Node-RED (deuxième de la grille, à un point), car les workflows n'appellent que des webhooks et l'API HTTP.

## Mise en œuvre (S2-12, 29/12/2026)

Ces points précisent la décision, qui ne change pas.

| Prévu | Livré | Raison |
|---|---|---|
| Secret HMAC côté n8n : emplacement non fixé | Identifiant n8n **chiffré**, lu par le nœud Crypto | `$env` est bloqué par défaut depuis n8n 2.0 ; le secret n'apparaît ni dans l'export JSON, ni dans l'environnement de n8n |
| `crypto.timingSafeEqual` dans le nœud Code | Boucle qui compare tous les caractères (OU exclusif) | n8n interdit `require('crypto')` par défaut ; la boucle ne s'arrête pas au premier caractère faux |
| Signature fausse : scénario arrêté | Réponse **401**, puis arrêt ; aucun champ du corps n'est transmis | Le refus est visible dans `webhook_logs` |
| Jusqu'à 5 tentatives | 1re après la réponse au joueur ; les suivantes par le planificateur (`webhooks:retry`), après 1, 5, 15 et 60 min | Attendre dans PHP occuperait des processus pendant une panne de n8n |
| Doublon ignoré par n8n | Nœud *Remove Duplicates* sur `X-Nyx-Delivery`, après la réponse 200 | L'API ne renvoie pas un envoi déjà traité |

Workflow : [evenements-verifies.json](../../nocode/evenements-verifies.json). Les automatisations de S3-10 se branchent après son dernier nœud, « Événement vérifié ».

## Veille et sources (consultées le 22/12/2026)

| Source | Ce qu'elle établit |
|---|---|
| n8n, FAQ de la licence communautaire : <https://docs.n8n.io/n8n-community-license/community-license/license-faq> | Usage interne auto-hébergé gratuit ; définition de l'usage interne |
| n8n, guide de migration 1.0 : <https://docs.n8n.io/changelog/v10-migration-guide> | Gestion des utilisateurs obligatoire, fin de l'authentification basique |
| n8n, ruptures de compatibilité 2.0 : <https://docs.n8n.io/changelog/v20-breaking-changes> | Relu le 24/12/2026 avec les ruptures de la 3.0 : image fixée à `n8nio/n8n:2.50.20` (ligne 2.x maintenue jusqu'au 1er/12/2027 au moins), voir [docker.md § 6](../architecture/docker.md#6-n8n--ruptures-de-compatibilité-lues) |
| Forum n8n, proposition de vérification HMAC dans le nœud Webhook : <https://community.n8n.io/t/feature-proposal-hmac-signature-verification-for-webhook-node/223375> | Pas de vérification intégrée aujourd'hui : nœud Crypto ou Code nécessaire |
| Activepieces, licence : <https://www.activepieces.com/docs/about/license> | Cœur MIT, code « entreprise » sous licence commerciale |
| Node-RED, licence : <https://nodered.org/about/license/> ; Docker : <https://nodered.org/docs/getting-started/docker> | Apache 2.0, image officielle |
| Make, zones de données : <https://help.make.com/ai-providers-and-data-zones-in-make> | Service en nuage, zones US ou UE |

**Veille continue** : notes de version de n8n (<https://github.com/n8n-io/n8n/releases>), relues à chaque revue de sprint, avec une attention particulière aux changements de licence, de sécurité et de nœuds utilisés (Webhook, Crypto, Code, Form, Schedule, HTTP Request). Toute alerte de sécurité est notée dans `docs/pilotage/decisions.md`.
