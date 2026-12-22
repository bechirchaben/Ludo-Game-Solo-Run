# Registre des décisions de pilotage

> Décisions d'organisation (les décisions techniques sont des ADR dans docs/adr/).

| Date | Décision | Raison | Statut |
|---|---|---|---|
| 18/12/2026 | Projet réalisé **en solo** | Pas de groupe trouvé | À faire valider par l'équipe pédagogique (S0-01) |
| 18/12/2026 | **Sprints d'une semaine** (S0 à S5) au lieu de 2 semaines | 32 jours restants avant le dépôt du 19/01/2027 | À faire valider (S0-01) |
| 18/12/2026 | Revue de code en solo : checklist + relecture différée + relecture assistée | Pas de second membre pour relire les PR | Documenté dans CONTRIBUTING.md § 5 |
| 18/12/2026 | Le jeu se joue à **3 ou 4 joueurs** (le mode 2 joueurs d'origine est retiré) | Le sujet impose au moins 3 joueurs par partie | Adopté |
| 18/12/2026 | Nouveau dépôt `Ludo-Game-Solo-Run` ; l'ancien dépôt de groupe `ludo-realm-of-shadows` et son tableau ne sont plus utilisés | Changement d'organisation | Adopté |
| 18/12/2026 | Règles v1 : carte et capacité jouables **avant le lancer uniquement** | Machine à états plus petite, moins de cas de test, interface plus simple | Adopté (S0-03) |
| 18/12/2026 | Contenu du jeu : **cœur solide + nuit légère** (nuit en priorité Could) | Garder l'identité du jeu sans risquer de ne pas finir en solo | Adopté (S0-03) |
| 18/12/2026 | Minuteur de **30 s** par décision ; pièges **visibles** | Rythme de partie ; aperçu client exact sans information cachée | Adopté (S0-03) |
| 21/12/2026 | **Angle A** (stratégie au tour par tour) déclaré ; public : groupes d'amis à distance, 10 ans et plus ; parties de 20 à 30 min | Le Ludo se joue chacun son tour à 3-4 ; l'angle B exige 6 joueurs et des manches simultanées | Adopté (S0-02), non modifiable après J3 |
| 21/12/2026 | Une salle d'attente sans événement pendant **30 min** est annulée (`cancelled`) par une commande planifiée | Éviter les salles fantômes dans le salon | Adopté (S0-05), à confirmer |
| 21/12/2026 | Compte : pseudonyme (3-20 caractères), e-mail (identifiant de connexion, jamais montré aux autres), mot de passe d'au moins 12 caractères ; pas de « mot de passe oublié » par e-mail dans cette version | Formulaire simple ; un envoi d'e-mails demanderait un service tiers de plus | Adopté (S0-06), repris dans le registre RGPD (S0-09) |
| 21/12/2026 | Un **fichier de cas de règles partagé** (JSON) est exécuté par les tests PHP et JS | Garantir que l'aperçu client et le serveur calculent pareil (risque R06) | Proposé (S0-07), à acter dans un ADR (S0-16) |
| 21/12/2026 | État d'une partie en cours = **instantané JSON** (`game_states`) recalculable ; **historique des coups** (`moves`) = source de vérité du rejeu | Moteur de règles en fonction pure, lecture d'état en une requête, rejeu sans tirage | Proposé (S0-08), à acter dans un ADR (S0-16) |
| 21/12/2026 | Énumérations en `varchar` + `CHECK` (pas de type `ENUM`) ; comptes **anonymisés**, jamais supprimés physiquement | Migrations plus simples ; historique des parties cohérent après suppression d'un compte | Adopté (S0-08) |
| 21/12/2026 | IA : **texte du message seul** envoyé (ni pseudonyme ni identifiant) ; durées de conservation chiffrées (compte inactif 3 ans, coups 2 ans, chat 30 jours, signalés 6 mois, journal de sécurité 6 mois, webhooks 3 mois, exécutions n8n 7 jours) | Minimisation RGPD | Adopté (S0-09) |
| 21/12/2026 | Concurrence : verrou de ligne `SELECT … FOR UPDATE` + version attendue (409) + clé d'idempotence ; ordre des verrous `users` puis `games` ; aucun appel réseau dans une transaction ; `lock_timeout` 2 s (503 `GAME_BUSY`) | Une seule écriture à la fois par partie, simple à tester ; écarté : verrou optimiste seul, `SERIALIZABLE`, verrou par fichier | Adopté (S0-10) |
| 21/12/2026 | Contrat d'API : OpenAPI 3.1, une seule version (pas de `/v1`), commandes de la machine à états en `POST` sur sous-chemins, un seul point d'entrée `POST /actions` (champ `type`), pioche sans adresse (automatique) ; 403 = droit, 409 = état à recharger, 422 = intention invalide | Contrat lisible et relié une à une aux transitions ; le client sait réagir au code HTTP seul | Adopté (S0-11) |
| 21/12/2026 | Revanche unique par partie (`games.rematch_of` UNIQUE, 409 `REMATCH_ALREADY_PROPOSED`) ; chat hors version de la partie (ETag) ; rejeu calculé par le serveur en projection publique ; `IDEMPOTENCY_KEY_REUSED` (422) ; limite de 10 connexions/min/IP ; suppression du compte sans ressaisie du mot de passe | Règles déduites lors de l'écriture du contrat (contrat-api.md § 9) | Proposé (S0-11), à valider ; la suppression sans mot de passe sera revue en S4-03 |
