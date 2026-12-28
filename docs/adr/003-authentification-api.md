# ADR 003 — Authentification de l'API

| | |
|---|---|
| **Statut** | Accepté (l'expiration glissante, règle déduite, a été validée le 22/12/2026) |
| **Date** | 22/12/2026 |
| **Tickets** | S1-05 (middleware), S2-02 et S2-03 (comptes, sessions), S4-03 (audit de sécurité) |
| **Exigences** | A2 (ADR « auth »), B4 (hash, jetons à durée limitée), règle de CLAUDE.md : jamais de jeton dans une réponse, sauf à son propriétaire |
| **Détail** | [dictionnaire](../donnees/dictionnaire.md) (`auth_tokens`), [registre RGPD](../donnees/registre-rgpd.md) (T2), [contrat d'API](../api/contrat-api.md) § 8 |

## Contexte

Le navigateur (nyx-js) appelle une API JSON (nyx-php). Chaque requête doit identifier le joueur.

Contraintes :
- jetons à **durée limitée** (sujet) ;
- **déconnexion réelle** : le jeton doit être inutilisable après la déconnexion ;
- aucun secret côté client hormis le jeton du joueur lui-même ;
- une fuite de la base ne doit pas donner de sessions utilisables ;
- l'administration (n8n) utilise une **autre** clé, à portée limitée (S2-12).

## Options étudiées

### Option A — Jeton opaque aléatoire, stocké haché (choisie)

32 octets de `random_bytes`, envoyés une fois au client. La base ne garde que leur empreinte SHA-256 (`auth_tokens.token_hash`).
- ➕ Révocable immédiatement : `revoked_at` à la déconnexion.
- ➕ Une fuite de la base ne donne aucun jeton utilisable. Un simple SHA-256 suffit ici, car le jeton a 256 bits d'aléa : impossible à retrouver par force brute, contrairement à un mot de passe.
- ➕ Aucune cryptographie à gérer côté serveur : ni clé de signature, ni choix d'algorithme.
- ➖ Une lecture en base par requête, indexée et rapide.

### Option B — JWT signé, sans état

Le jeton contient l'identité et l'expiration, signés par le serveur.
- ➕ Aucune lecture en base pour vérifier.
- ➖ **Pas révocable** avant expiration sans liste noire en base, ce qui annule l'avantage.
- ➖ Pièges connus : algorithme `none`, confusion d'algorithmes, gestion et rotation de la clé.
- ➖ La lecture en base économisée a lieu de toute façon : il faut charger le joueur.

### Option C — Session PHP par cookie

- ➕ Mécanisme natif de PHP.
- ➖ Exige une protection **CSRF** (jeton anti-CSRF, `SameSite`), et `credentials` en CORS.
- ➖ Fichiers de session sur le disque du conteneur : perdus à chaque redémarrage, ou à stocker ailleurs.
- ➖ Mélange un état serveur implicite avec une API qui se veut sans état.

## Décision

**Option A.**

- **Jeton** : 32 octets aléatoires, renvoyé **une seule fois** à la connexion ou à l'inscription (`Session`), puis envoyé dans `Authorization: Bearer …`. Le middleware `AuthMiddleware` hache le jeton reçu et cherche la ligne : non révoquée, non expirée.
- **Durée** : 2 h (`AUTH_TOKEN_TTL`), avec **expiration glissante plafonnée**. À une requête authentifiée, si le jeton expire dans moins d'une heure, `expires_at` est repoussé à maintenant + 2 h, sans dépasser **24 h** après sa création. Cette écriture a lieu au plus une fois par heure, en même temps que la mise à jour de `last_seen_at`.
  *Règle déduite* : avec une durée fixe de 2 h, un joueur connecté depuis 1 h 50 perdrait sa session en pleine partie. Le minuteur jouerait alors à sa place.
- **Rangement côté client** : `localStorage` (nyx-js § 13). Le risque XSS est réduit par l'échappement systématique du DOM virtuel (ADR 001) et par une politique de sécurité du contenu (CSP) sans script en ligne, à l'exception du script de thème, autorisé par son empreinte (S4-03).
- **Administration** : `X-Admin-Key`, comparée en temps constant (`hash_equals`). Elle n'ouvre que `/api/admin/*`, et un jeton de joueur n'y donne pas accès.
- **Mots de passe** : `password_hash` / `password_verify` (algorithme par défaut de PHP), connexion limitée à 10 essais par minute et par IP.

## Conséquences

- ✅ La déconnexion révoque réellement le jeton. Une fuite de la base ne donne aucune session.
- ✅ Le framework ne connaît que l'interface de vérification. Le stockage des jetons appartient à l'application (règle d'or).
- ⚠️ Une requête SQL par requête authentifiée. Elle est indexée par `token_hash` (UNIQUE), et c'est mesuré en S3-15.
- ⚠️ `localStorage` reste lisible par un script injecté. C'est accepté avec les protections ci-dessus. Un cookie `HttpOnly` aurait demandé la protection CSRF de l'option C.
- 📝 Le dictionnaire de données (`expires_at`) et le registre RGPD (T2) sont mis à jour avec l'expiration glissante.

## Précision du 28/12/2026 (S2-02) : **à valider**

La mise en œuvre (`DatabaseSessionTokens`) a relevé une contradiction entre cet ADR et le [dictionnaire](../donnees/dictionnaire.md). La décision liait l'écriture de `expires_at` à celle de `last_seen_at`, « au plus une fois par heure ». Le dictionnaire, lui, demande `users.last_seen_at` **au plus une fois par minute**, pour l'indicateur « en ligne » : une valeur vieille d'une heure le rendrait faux.

Les deux écritures sont donc **séparées** :
- `auth_tokens.expires_at` : repoussée quand il reste **moins de la moitié** de `AUTH_TOKEN_TTL` (moins d'une heure avec 2 h), à `min(maintenant + TTL, created_at + AUTH_TOKEN_MAX_AGE)`, jamais en arrière. Après un report il reste 2 h : la règle donne bien au plus une écriture par heure ;
- `users.last_seen_at` : écrite si la valeur en base a plus de 60 s.

Le reste de la décision est inchangé. Le jeton fait 32 octets aléatoires, transmis en 64 caractères hexadécimaux. Le serveur refuse sans requête SQL un jeton d'un autre format.
