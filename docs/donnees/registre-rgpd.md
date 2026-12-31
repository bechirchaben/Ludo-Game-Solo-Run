# Registre des traitements de données personnelles (RGPD) et validation des champs

> Ticket S0-09 (#9), partie A3 du sujet. Rédigé le 21/12/2026.
> Colonnes concernées : celles marquées 🔒 dans le [dictionnaire des données](dictionnaire.md).
> Contexte : projet pédagogique. Le Studio Nyx est fictif, et les seuls comptes réels sont les **comptes de démonstration générés** (aucune donnée personnelle réelle, CLAUDE.md § 8). Le registre est néanmoins tenu comme pour une mise en production.

## 1. Responsable et principes

| | |
|---|---|
| **Responsable de traitement** | Studio Nyx (fictif) — contact : `dpo@studio-nyx.example` (adresse fictive) |
| **Hébergement** | Conteneurs Docker du studio (API, PostgreSQL, n8n) ; aucune donnée hors de ces conteneurs, sauf l'appel à l'IA (§ 3) |
| **Minimisation** | On ne collecte que ce qui sert : pas de nom, de date de naissance, d'adresse, de téléphone ni de localisation |
| **Sécurité** | Mots de passe hachés, jetons stockés hachés, HTTPS en production, requêtes préparées, journal de sécurité, contrôle d'accès par rôle ([risques.md](../conception/risques.md) R08 à R13) |

## 2. Registre des traitements

| # | Traitement | Finalité | Base légale (art. 6 RGPD) | Personnes | Données (colonnes 🔒) | Destinataires | Durée de conservation |
|---|---|---|---|---|---|---|---|
| T1 | **Gestion des comptes** | Créer un compte, se connecter, personnaliser son profil | Exécution du contrat (6.1.b) : les conditions d'utilisation du jeu | Joueurs, modérateurs | `users.email`, `users.nickname`, `users.password_hash`, `users.last_seen_at` | Le joueur lui-même ; le pseudonyme est visible par les autres joueurs | Tant que le compte existe. **Compte inactif depuis 3 ans** (`last_seen_at`) : anonymisé automatiquement |
| T2 | **Sessions de connexion** | Authentifier chaque requête | Exécution du contrat (6.1.b) | Joueurs connectés | `auth_tokens.token_hash` | Aucun | Jeton valable **2 h**, prolongé à l'usage, **24 h au plus** ; ligne supprimée **30 jours** après expiration ou révocation |
| T3 | **Organisation et déroulement des parties** | Faire jouer, afficher l'historique, le classement et le rejeu | Exécution du contrat (6.1.b) | Joueurs | `game_players` (lien joueur-partie, résultat), `moves.user_id`, pseudonyme affiché | Les autres joueurs de la partie (pseudonyme, coups) ; tous les joueurs pour le classement | Résultats : tant que le compte existe (anonymisés ensuite). **Historique des coups** (`moves`) : **2 ans** après la fin de la partie, puis supprimé (rejeu indisponible). **Instantané** (`game_states`) : supprimé dès la fin de la partie. Parties **annulées** : supprimées après **7 jours** |
| T4 | **Chat de partie** | Permettre aux joueurs d'échanger pendant une partie | Exécution du contrat (6.1.b) | Joueurs | `messages.body`, auteur | Les joueurs de la partie | **30 jours** après la fin de la partie. Message **signalé** : **6 mois** après la décision de modération (preuve en cas de litige) |
| T5 | **Modération** | Protéger les joueurs des contenus abusifs, sans exposer les modérateurs à tous les messages | Intérêt légitime (6.1.f) : sécurité de la communauté | Auteurs et signaleurs | `message_reports` (signaleur, motif), `messages.ai_verdict`, texte du message | Modérateurs (outil n8n) ; **IA : texte du message seul** (§ 3) | Comme le message signalé (6 mois après décision) |
| T6 | **Journal de sécurité** | Détecter la triche et les attaques, diagnostiquer | Intérêt légitime (6.1.f) : sécurité du service | Auteurs de requêtes refusées | `action_logs.user_id`, chemin, code d'erreur (jamais de mot de passe, de jeton ni de corps de message) | Administrateurs | **6 mois** |
| T7 | **Automatisations et statistiques internes** | Récapitulatif hebdomadaire, alertes de modération | Intérêt légitime (6.1.f) : pilotage du studio | Joueurs (agrégés), auteurs de messages signalés | `webhook_logs.payload` : identifiants et pseudonymes **seulement** ; statistiques **agrégées** (sans donnée individuelle) | Responsable studio, modérateurs (via n8n) | `webhook_logs` : **3 mois**. Exécutions n8n : **7 jours** (`EXECUTIONS_DATA_PRUNE=true`, `EXECUTIONS_DATA_MAX_AGE=168`) |
| T8 | **Limitation du débit** | Protéger le service contre la force brute, le spam et l'abus d'interrogation (429) | Intérêt légitime (6.1.f) : sécurité du service | Tout visiteur de l'API | `nyx_rate_limits` (table technique de nyx-php) : **empreinte HMAC-SHA256** de l'IP ou de l'identifiant du compte (clé `APP_SECRET`), jamais l'IP en clair ; horodatage | Aucun | Ligne supprimée dès qu'elle sort de la fenêtre d'une minute (**2 minutes** au plus). Ajouté par S0-12 |

La **purge** est faite par une commande planifiée (`bin/nyx purge`, ticket S3-14) qui applique ces durées chaque nuit.

## 3. Ce qui sort de l'API (services tiers)

| Destinataire | Ce qui est envoyé | Ce qui n'est **jamais** envoyé | Garanties |
|---|---|---|---|
| **IA (API Claude, Anthropic)** — sous-traitant hors UE | Le **texte** du message signalé, seul | E-mail, pseudonyme, identifiant, adresse IP, historique | Appel depuis l'API PHP uniquement (clé côté serveur) ; délai de 5 s et repli humain ; conditions de conservation et de transfert du fournisseur à vérifier et citer lors de l'intégration (S3-13) |
| **n8n** — auto-hébergé, interne au studio | Identifiants, pseudonymes, codes d'événement, statistiques agrégées, texte du message signalé (pour l'alerte de modération) | **E-mail**, mot de passe, jeton | Webhooks signés HMAC ; n8n n'a **aucun accès à la base** (uniquement l'API) ; purge des exécutions à 7 jours |
| **Navigateur des autres joueurs** | Pseudonyme, avatar, coups, messages de chat, nombre de cartes | E-mail, main du joueur, hash, jeton | Projection de l'état par joueur (risque R08) |

**Critère du ticket : aucune adresse e-mail n'est transmise à un service tiers.** L'e-mail ne sort de l'API que vers son propriétaire (profil, export).

## 4. Droits des personnes

| Droit | Comment l'exercer | Réalisation |
|---|---|---|
| **Information** (art. 13) | Page « Données personnelles » accessible depuis chaque écran, et mention courte sous le formulaire d'inscription | S3-14 (#64) |
| **Accès et portabilité** (art. 15 et 20) | Bouton « Exporter mes données » du profil : fichier **JSON** avec le compte, les parties, les messages et les signalements faits | US-21, S3-14 |
| **Rectification** (art. 16) | Modification du pseudonyme et de l'avatar dans le profil | US-03, S2-03 (#40) |
| **Effacement** (art. 17) | Bouton « Supprimer mon compte » : anonymisation **immédiate et irréversible** (e-mail et mot de passe effacés, pseudonyme remplacé, jetons supprimés, messages supprimés sauf ceux en cours de modération, conservés jusqu'au terme de leur durée) ; les résultats restent rattachés à un compte anonyme pour garder les rejeux des autres cohérents | US-21, S3-14 |
| **Opposition** (art. 21) | Contact du responsable ; concerne les traitements fondés sur l'intérêt légitime (T5 à T7) | Réponse sous 1 mois |

## 5. Validation des champs saisis

Les règles sont appliquées par le **composant de validation** de l'API (S1-06) avant toute écriture. Le client applique les mêmes règles pour un retour immédiat, mais **le serveur ne lui fait jamais confiance**. En cas d'échec : **422 `VALIDATION_FAILED`**, avec dans `details` la liste des erreurs **par champ**, pour que l'interface affiche chaque message sous son champ (US-01).

| Champ | Écran | Normalisation | Règles | Erreur (code) |
|---|---|---|---|---|
| E-mail | Inscription, connexion | Espaces retirés, minuscules | Obligatoire ; format e-mail ; 254 caractères au plus ; unique (inscription) | `required`, `email`, `max_length`, `taken` (409) |
| Pseudonyme | Inscription, profil | Espaces retirés | Obligatoire ; 3 à 20 caractères ; `[A-Za-z0-9_-]` ; unique ; ne commence pas par `supprime-` (réservé à l'anonymisation) | `required`, `min_length`, `max_length`, `pattern`, `taken` (409) |
| Mot de passe | Inscription | Aucune (jamais modifié ni retaillé) | Obligatoire ; 12 à 64 caractères et **72 octets au plus** (limite de bcrypt, algorithme par défaut de `password_hash`) | `required`, `min_length`, `max_length` |
| Mot de passe | Connexion | Aucune | Obligatoire ; en cas d'échec, message **unique** sans dire quel champ est faux (401) | `INVALID_CREDENTIALS` |
| Avatar | Profil | — | Entier ; existe dans `avatars` | `integer_between`, `in` |
| Visibilité | Création de partie | — | `public` ou `private` | `in` |
| Code de partie | Rejoindre | Espaces retirés, majuscules | Obligatoire ; exactement 6 caractères parmi `A-Z` (sans `O`, `I`) et `2-9` | `required`, `pattern` ; code inconnu : 404 |
| Message de chat | Salle d'attente et partie | Caractères de contrôle et de sens de lecture retirés ; espaces et retours à la ligne réduits à une espace ; un texte invisible est vide (S3-05) | Obligatoire ; 1 à 280 caractères ; débit limité (`CHAT_RATE_LIMIT_PER_MINUTE` = 10) | `required`, `max_length` ; débit : 429 |
| Motif de signalement | Partie | — | `insult`, `harassment`, `spam` ou `other` | `in` |
| Clé d'idempotence | Toute action de jeu | — | UUID | `uuid` |
| Paramètres d'action (carte, cible, personnage, valeur de *Dé Pipé*) | Partie | — | Format : code connu (`in`), entier (`integer_between`, ex. 1 à 6 pour *Dé Pipé*). **Légalité** : vérifiée ensuite par le moteur de règles (409 / 422, [machines-a-etats.md](../conception/machines-a-etats.md) § 6) | `in`, `integer_between` |

**Règles du composant de validation utilisées** (le sujet en exige au moins 8, S1-06) : `required`, `string`, `min_length`, `max_length`, `email`, `pattern`, `in`, `integer_between`, `uuid`, `boolean` (S2-05). Cela fait 10 règles génériques, sans aucun mot du jeu (règle d'or). L'unicité (`taken`) est vérifiée par le dépôt de données, et non par le validateur, car elle demande la base.

## 6. Cohérence avec le dictionnaire

Chaque colonne marquée 🔒 dans le dictionnaire apparaît dans au moins un traitement du § 2 (vérifié par script lors de la rédaction). Les durées de conservation ne sont **pas recopiées** dans le dictionnaire : ce registre en est la **seule source**, pour qu'elles ne puissent jamais se contredire.
