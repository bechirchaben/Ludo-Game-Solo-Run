# Analyse des risques fonctionnels et techniques

> Ticket S0-07 (#7), partie A1 du sujet. Rédigé le 21/12/2026.
> Chaque risque a une **parade** reliée à un ticket ou à une règle d'architecture, et un **test** qui prouve que la parade fonctionne. Ces tests alimentent la stratégie de tests (S0-20) et les cahiers de tests (S4-01).

## 1. Échelles

| Note | Probabilité (P) | Impact (I) |
|---|---|---|
| 1 | Faible : cas rare ou demandant une action volontaire experte | Mineur : gêne ponctuelle, contournable |
| 2 | Moyenne : arrivera sans doute pendant les tests ou la démo | Gênant : partie faussée, fonction indisponible, mauvaise impression du jury |
| 3 | Forte : arrivera à coup sûr sans parade | Critique : faille de sécurité, exigence notée non tenue, compétence RNCP « non acquise » |

**Criticité C = P × I** (de 1 à 9). **C ≥ 6 : élevée**, traitée en priorité et testée automatiquement. **C = 3 ou 4 : moyenne**, testée au moins par un scénario de recette. **C ≤ 2 : faible**, surveillée.

## 2. Registre des risques

### 2.1 Intégrité de la partie

| ID | Risque (scénario concret) | P | I | C | Parade | Où | Test de vérification |
|---|---|---|---|---|---|---|---|
| R01 | **Triche** : un joueur modifie le JavaScript (console) pour choisir la valeur de son dé ou envoyer un état du plateau arrangé | 2 | 3 | **6** | Le **serveur est l'arbitre** : le client n'envoie que des **intentions** (`roll`, `move` + pièce), jamais une valeur ni un état. Le dé est tiré côté serveur avec `random_int` | Règles § 0 ; S2-07 (#44), S2-08 (#45) | Une requête `roll` contenant une valeur de dé : la valeur est ignorée ; une requête qui envoie un état : 422 |
| R02 | **Actions illégales envoyées à l'API** : coup hors de son tour, mauvaise phase, deuxième carte, cible protégée, coup qui dépasse l'arrivée | 3 | 3 | **9** | **Machine à états + moteur de règles** côté serveur. Toute requête sans transition valide est refusée (403 / 409 / 422) et **journalisée** | machines-a-etats.md § 6 ; S2-08 (#45) | Les 18 cas X1 à X18 en tests automatisés ; présence de chaque refus dans le journal |
| R03 | **Actions simultanées** : deux joueurs prennent la dernière place d'une salle, ou deux requêtes de coup arrivent en même temps | 2 | 3 | **6** | Une transition = **une transaction** avec verrou `SELECT … FOR UPDATE` et **numéro de version** (409 si périmé) | S0-10 (#10), S2-05 (#42), S2-08 (#45) | Deux requêtes concurrentes (script parallèle) : une seule appliquée, l'autre reçoit 409 |
| R04 | **Double clic ou requête rejouée par le réseau** : le même coup est appliqué deux fois | 3 | 2 | **6** | **Clé d'idempotence** par intention (le serveur renvoie le résultat déjà calculé) ; bouton désactivé pendant l'envoi | S2-08 (#45), S2-09 (#46) | Même requête envoyée deux fois avec la même clé : un seul coup en base, deux réponses identiques (X17) |
| R05 | **Joueur déconnecté ou absent** : la partie reste bloquée sur son tour | 3 | 2 | **6** | **Minuteur** de 30 s par décision, échéance en base, contrôlée à chaque lecture d'état et par une **commande planifiée** ; action automatique ; exclusion après 3 tours automatiques | Règles § 8, § 9.1 ; S3-04 (#54) | Échéance dépassée sans requête de joueur : l'action automatique est jouée ; 3 tours automatiques : exclusion |
| R06 | **Divergence entre l'aperçu client et le serveur** : le JS surligne un coup que le PHP refuse (ou l'inverse), car les règles sont écrites deux fois | 2 | 2 | 4 | Règles **déterministes** avec un ordre de calcul fixé ; un **même fichier de cas de règles** (JSON) exécuté par les tests PHP **et** JS | Règles § 4.4, § 11 ; S2-07 (#44), S2-09 (#46), S4-01 (#68) | Les cas T1 à T7 (et suivants) passent à l'identique dans les deux suites de tests |
| R07 | **Rejeu infidèle** : un aléa n'a pas été enregistré, et la partie revue diffère de la partie jouée | 2 | 3 | **6** | Chaque transition produit un **événement** avec ses aléas ; le rejeu ne tire **jamais** au hasard | machines-a-etats.md § 7 ; S3-07 (#57) | Rejouer une partie terminée : l'état final reconstruit est identique à l'état final enregistré |

### 2.2 Sécurité et données

| ID | Risque (scénario concret) | P | I | C | Parade | Où | Test de vérification |
|---|---|---|---|---|---|---|---|
| R08 | **Fuite de la main adverse** ou d'une donnée sensible (hash de mot de passe, jeton, e-mail) dans une réponse de l'API | 2 | 3 | **6** | L'état renvoyé est une **projection par joueur** : sa main, le **nombre** de cartes des autres. Sérialisation par liste blanche de champs, jamais l'entité brute | Règles § 10 ; CLAUDE.md § 8 ; S2-06 (#43), S3-03 (#53) | Lire l'état en tant que joueur A : aucune carte de B ; aucune réponse ne contient `password`, `token` ou l'e-mail d'un autre |
| R09 | **XSS** : un pseudonyme ou un message de chat contient `<script>` ou `<img onerror>` | 3 | 3 | **9** | Tout affichage passe par le **DOM virtuel** (`textContent`) ; `innerHTML` interdit avec des données ; en-tête **Content-Security-Policy** | CLAUDE.md § 6 ; S1-09 (#30), S3-05 (#55) | Envoyer `<img src=x onerror=alert(1)>` dans le chat et comme pseudonyme : affiché en texte brut, rien ne s'exécute |
| R10 | **Injection SQL** dans un champ (pseudonyme, code de partie, filtre) | 2 | 3 | **6** | **Requêtes préparées exclusivement** (PDO), query builder sans concaténation | CLAUDE.md § 4 ; S1-07 (#28) | Code de partie `' OR 1=1 --` : 404 normal ; revue par grep : aucune requête construite par concaténation |
| R11 | **Vol de session ou force brute** : jeton volé réutilisé, essais de mots de passe en masse | 2 | 3 | **6** | `password_hash` ; **jetons opaques** stockés **hachés**, avec expiration et révocation à la déconnexion ; **limitation du débit** sur la connexion ; message d'erreur qui ne révèle pas le champ faux | S1-05 (#26), S2-02 (#39) | Jeton expiré ou révoqué : 401 ; 10 échecs de connexion rapides : 429 |
| R12 | **Webhook falsifié ou rejoué** vers n8n, ou appel frauduleux des routes d'administration | 1 | 3 | 3 | Signature **HMAC-SHA256** avec **horodatage** (anti-rejeu) ; **clé d'administration** à portée limitée, refusée sur les routes de jeu | S2-12 (#49), S3-10 (#60) | Signature modifiée ou horodatage ancien : scénario n8n arrêté ; clé admin sur une route de jeu : 403 |
| R13 | **Fuite d'un secret** (clé d'API Claude, secret HMAC) dans le dépôt ou dans le JavaScript | 1 | 3 | 3 | Secrets dans `.env` (ignoré par Git), seul `.env.example` versionné ; appels à l'IA **uniquement** depuis l'API PHP | CLAUDE.md § 8 ; S3-13 (#63) ; S4-03 (#70) | Recherche dans le dépôt et dans le JS servi : aucune clé ; audit de sécurité Strix |

### 2.3 Services tiers et qualité d'usage

| ID | Risque (scénario concret) | P | I | C | Parade | Où | Test de vérification |
|---|---|---|---|---|---|---|---|
| R14 | **IA indisponible, lente ou coûteuse** : l'API Claude ne répond pas, dépasse 5 s ou coûte trop par message | 2 | 2 | 4 | Délai de **5 s**, **repli** vers la file de modération humaine ; seuls les messages **signalés** sont envoyés ; coût par message mesuré | S3-13 (#63) | Simuler une IA injoignable : le message part en file humaine (« à examiner ») ; coût mesuré dans la doc |
| R15 | **Latence ou réseau instable** : coups qui arrivent en retard, requêtes perdues | 2 | 2 | 4 | **Interrogation adaptative** (1 à 3 s, voir [synchronisation.md](../architecture/synchronisation.md)), réponse 304 quand rien ne change, **reprise avec temporisation croissante** après erreur, indicateur « connexion perdue », pause quand l'onglet est masqué | S0-15 (#15), S2-06 (#43) | Couper le réseau 10 s (outils du navigateur) : indicateur affiché, puis resynchronisation sans rechargement |
| R16 | **Interface inaccessible** découverte trop tard (clavier, lecteur d'écran, couleur seule) | 2 | 3 | **6** | Accessibilité **dans les critères** des user stories ; test au clavier et avec NVDA à chaque revue de sprint ; audit RGAA | user-stories.md ; S3-09 (#59), S4-04 (#71) | Partie complète jouée au clavier seul et avec NVDA ; taux de conformité RGAA mesuré |

### 2.4 Projet

| ID | Risque (scénario concret) | P | I | C | Parade | Où | Test de vérification |
|---|---|---|---|---|---|---|---|
| R17 | **Retard de planning en solo** : un sprint dérape et les exigences notées ne sont pas toutes livrées le 19/01 | 3 | 3 | **9** | Sprints d'une semaine ; **règle de coupe** (*Could*, puis *Should*, jamais *Must*) ; point quotidien dans SUIVI.md ; revue de sprint avec écart mesuré | SPRINTS.md ; S2-13 (#50), S3-16 (#67) | À chaque revue : tous les *Must* du sprint terminés, sinon coupe appliquée et notée |
| R18 | **Solo ou choix du jeu refusés** par l'équipe pédagogique (le jeu était celui de l'ancien groupe) | 2 | 3 | **6** | Demande envoyée **dès le Sprint 0** ; plan B : garder toute l'architecture et changer seulement de thème et de règles (le framework ne connaît pas le jeu) | S0-01 (#1) ; règle d'or (CLAUDE.md § 5) | Réponse archivée dans decisions.md avant le Go/No-Go (J3) |
| R19 | **Environnement non reproductible le jour du rendu** : la solution ne démarre pas chez le jury | 2 | 3 | **6** | **Docker Compose en une commande**, migrations et données de démonstration automatiques, 4 comptes de test documentés, CI qui lance tout | S1-01 (#22), S1-16 (#37), S2-01 (#38), S4-13 (#80) | Clone neuf, puis `docker compose up -d --build` sur une autre machine : jeu jouable sans étape manuelle |
| R20 | **Ne pas savoir expliquer son propre code** à l'oral (code produit avec l'aide de l'IA) | 2 | 3 | **6** | EXPLICATIONS.md mis à jour à chaque session ; journal des sessions d'IA ; relecture ligne par ligne au Sprint 5 | CLAUDE.md § 2 ; R-02 (#84), S4-09 (#76) | Répétition : expliquer sans support le noyau de chaque framework |

## 3. Carte de chaleur

| Probabilité ↓ / Impact → | 1 — Mineur | 2 — Gênant | 3 — Critique |
|---|---|---|---|
| **3 — Forte** | | R04, R05 | **R02, R09, R17** |
| **2 — Moyenne** | | R06, R14, R15 | R01, R03, R07, R08, R10, R11, R16, R18, R19, R20 |
| **1 — Faible** | | | R12, R13 |

**Lecture** : les trois risques à criticité 9 sont les **actions illégales** (R02), le **XSS** (R09) et le **retard en solo** (R17). Les deux premiers ont une parade d'architecture testée automatiquement. Le troisième est géré par la règle de coupe et le suivi quotidien.

## 4. Lien avec la stratégie de tests (S0-20)

| Criticité | Risques | Traitement dans les tests |
|---|---|---|
| Élevée (≥ 6) | R01 à R05, R07 à R11, R16 à R20 | Test **automatisé** (PHP ou JS) ou vérification de recette **à chaque sprint** |
| Moyenne (3-4) | R06, R12 à R15 | Au moins un **scénario de recette** (S4-02) |

Les colonnes « Test de vérification » ci-dessus seront reprises comme cas dans le format unique du cahier de tests (S0-20).

## 5. Suivi

Le registre est relu à **chaque revue de sprint** (`docs/pilotage/revues/sprint-N.md`) : on note les risques survenus, on réévalue P et I, et on ajoute les nouveaux risques.
