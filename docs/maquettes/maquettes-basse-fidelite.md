# Maquettes basse fidélité

> Ticket **S0-19** (#19), partie **A4** du sujet (maquettes et accessibilité dès la conception).
> Entrées : les écrans E1 à E7 de [parcours.md](../conception/parcours.md), l'[inventaire des composants](composants.md) (les maquettes n'utilisent que ces composants) et la [charte](charte.md) (tailles, plateau, règles d'accessibilité).
> Suite : les maquettes haute fidélité (S1-15) reprennent ces gabarits avec les couleurs et les icônes de la charte.

## 1. Ce qui est livré

**16 maquettes** : 8 écrans, chacun en version **ordinateur** (1280 de large) et **mobile** (360 de large). Le ticket en demandait 12 (6 écrans × 2) : le rejeu (E7) et le classement général (E6b) sont dessinés en plus, parce que ce sont des exigences de l'angle A et du sujet (rejeu pas à pas, classement paginé).

| N° | Écran | Route(s) | Ordinateur | Mobile |
|---|---|---|---|---|
| E1 | Connexion (et inscription, même gabarit) | `/connexion`, `/inscription` | [SVG](basse-fidelite/E1-connexion-ordinateur.svg) | [SVG](basse-fidelite/E1-connexion-mobile.svg) |
| E2 | Salon | `/salon` | [SVG](basse-fidelite/E2-salon-ordinateur.svg) | [SVG](basse-fidelite/E2-salon-mobile.svg) |
| E3 | Salle d'attente | `/parties/:id` (statut « en attente ») | [SVG](basse-fidelite/E3-salle-attente-ordinateur.svg) | [SVG](basse-fidelite/E3-salle-attente-mobile.svg) |
| E4 | Partie | `/parties/:id` (statut « en cours ») | [SVG](basse-fidelite/E4-partie-ordinateur.svg) | [SVG](basse-fidelite/E4-partie-mobile.svg) |
| E5 | Fin de partie | `/parties/:id` (statut « terminée ») | [SVG](basse-fidelite/E5-fin-de-partie-ordinateur.svg) | [SVG](basse-fidelite/E5-fin-de-partie-mobile.svg) |
| E6 | Profil, historique, statistiques, données personnelles | `/profil`, `/donnees-personnelles` | [SVG](basse-fidelite/E6-profil-ordinateur.svg) | [SVG](basse-fidelite/E6-profil-mobile.svg) |
| E6b | Classement général | `/classement` | [SVG](basse-fidelite/E6b-classement-ordinateur.svg) | [SVG](basse-fidelite/E6b-classement-mobile.svg) |
| E7 | Rejeu pas à pas | `/parties/:id/rejeu` | [SVG](basse-fidelite/E7-rejeu-ordinateur.svg) | [SVG](basse-fidelite/E7-rejeu-mobile.svg) |

**Comment elles sont faites.** Les SVG sont produits par un script, [scripts/maquettes-basse-fidelite.mjs](../../scripts/maquettes-basse-fidelite.mjs) (Node, sans dépendance) : `node scripts/maquettes-basse-fidelite.mjs` les régénère toutes. Elles sont donc versionnées, comparables d'une version à l'autre dans Git, et toutes cohérentes (même gabarit, mêmes annotations). Chaque SVG a un `<title>` et une `<desc>` pour être lisible par un lecteur d'écran.

### 1.1 Comment les lire

| Annotation | Signification |
|---|---|
| Pastille magenta numérotée | **Ordre de tabulation** (critère 2.4.3). Il est annoté sur **tous** les écrans ; le ticket l'exige au moins pour l'écran de partie |
| Code bleu encadré (G1, L7…) | Composant de l'[inventaire](composants.md) ; chaque composant est étiqueté au moins une fois par écran |
| Pointillés | État conditionnel (erreur, connexion perdue, notification, fenêtre ouverte) ou contenu masqué (onglet inactif, phase suivante) |
| R, V, J, B dans un cercle, un triangle, un carré, un losange | Marqueur de siège : **forme + lettre**, jamais la couleur seule ([charte § 3.4](charte.md)) |

Les maquettes sont en **niveaux de gris** : elles fixent la structure, l'ordre et le contenu. Les couleurs, les icônes Lucide et le thème nuit viennent avec la haute fidélité (S1-15).

## 2. Gabarit commun

| Zone | Ordinateur | Mobile |
|---|---|---|
| Lien d'évitement | « Aller au contenu », premier arrêt de tabulation, **visible seulement au focus** (critère 2.4.1). En partie : « Aller aux actions du tour » | Idem |
| En-tête | Nom du jeu ; navigation Salon, Profil, Classement (liens habillés en `G1 --ghost`, page courante soulignée et `aria-current="page"`) ; avatar, pseudo, « Se déconnecter » | Deux lignes : nom du jeu et bouton icône « Se déconnecter » (`aria-label`), puis les trois liens de navigation en 2.75rem de haut |
| Bandeau (G7) | Sous le titre de la page : « Connexion perdue, nouvelle tentative… » tant que la synchronisation échoue | Idem |
| Notifications (G6) | En bas à droite, au-dessus du contenu, sans prendre le focus | En bas, pleine largeur |
| Titre `h1` | Un par page ; reçoit le focus à chaque changement de route ([nyx-js § 8](../architecture/nyx-js.md)) | Idem |

**Même ordre du DOM sur les deux supports.** La version mobile empile les colonnes de la version ordinateur dans l'ordre de lecture ; aucune propriété CSS (`order`, placement de grille) ne change l'ordre visuel. L'ordre de tabulation est donc **identique** sur mobile et sur ordinateur, à une exception près, expliquée en § 3.4 : l'écran de partie mobile range le journal et la discussion dans des onglets.

## 3. Écrans

### 3.1 E1 — Connexion

- **Contenu** : titre, bandeau d'erreur (G7, « Identifiants incorrects. », message unique qui ne dit pas lequel des deux champs est faux, US-02), e-mail et mot de passe (G2, `autocomplete` renseigné), bouton « Se connecter » (G1 `--primary`), lien « Créer un compte ». Sur ordinateur, une présentation du jeu à gauche (illustration décorative, `alt` vide) ; sur mobile, elle passe **sous** le formulaire et l'illustration est masquée.
- **Inscription** (`/inscription`) : même gabarit ; champs Pseudonyme (3 à 20 caractères), Adresse e-mail, Mot de passe (12 caractères au moins) ; erreurs **sous le champ concerné** (US-01).
- **Ordre de tabulation** : 1 lien d'évitement · 2 e-mail · 3 mot de passe · 4 Se connecter · 5 Créer un compte.
- **Focus** : en cas d'erreur à l'envoi, le focus va au bandeau d'erreur (connexion) ou au premier champ en erreur (inscription).

### 3.2 E2 — Salon

- **Contenu** :
  - colonne gauche : « Créer une partie » (choix Publique / Privée en G3 `--segmented`, bouton principal) et « Rejoindre par code » (G2 `--inline`, erreur sous le champ, US-06) ;
  - colonne droite : « Invitations » à une revanche (G11, affiché seulement s'il y en a ; « Accepter » ou « Refuser », contrat : `GET /api/me/invitations`, `PATCH /api/invitations/{id}`, US-17), puis « Parties ouvertes » (tri local G2 `<select>`, US-04 ; tuiles G4 **non interactives** avec un bouton « Rejoindre » chacune, parce qu'une tuile interactive ne peut pas contenir de bouton) ;
  - en bas, sur toute la largeur : « Joueurs en ligne » (G11 + G9 + G8). Placés en dernier dans la page, ils restent en dernier sur mobile (§ 2).
- **État vide** : « Aucune partie ouverte. » + bouton « Créer une partie ».
- **Ordre de tabulation** : 1 à 5 gabarit · 6 visibilité · 7 Créer la partie · 8 code · 9 Rejoindre · 10 Accepter · 11 Refuser · 12 Trier par · 13 et suivants : « Rejoindre » de chaque partie.
- **Annonces** : l'arrivée d'une nouvelle partie n'est **pas** lue une à une ; `announcer` dit « 2 nouvelles parties ouvertes » au plus toutes les 30 s.

### 3.3 E3 — Salle d'attente

- **Contenu** : nom de la salle et, pour une partie privée, le code et « Copier le code » ; liste des joueurs (L5 : marqueur de siège L4, avatar G9, nom, pastilles G8 « Hôte », « ✓ Prêt » ou « Pas prêt » : **texte et icône**, US-07) ; place libre en pointillés ; boutons « Je suis prêt » (bascule `aria-pressed`), « Lancer la partie » (hôte seulement), « Quitter la salle » ; discussion (L13).
- **« Lancer la partie »** reste atteignable au clavier en `aria-disabled="true"`, avec la raison écrite dessous et reliée par `aria-describedby` : « Il faut au moins 3 joueurs prêts (2 pour l'instant). » (US-08).
- **Quitter** ouvre une confirmation (G5) dont le focus initial est sur « Rester », le bouton le moins dangereux.
- **Ordre de tabulation** : 1 à 5 gabarit · 6 Copier le code · 7 Je suis prêt · 8 Lancer la partie · 9 Quitter la salle · 10 et 11 « Signaler » des messages des autres · 12 message · 13 Envoyer.

### 3.4 E4 — Partie (ordre de tabulation détaillé)

C'est l'écran le plus dense et celui que le ticket demande d'annoter. Il est dessiné en **phase Action**, au tour du joueur (Sami, siège Vert) ; le bloc en pointillés montre ce que la **phase Déplacement** met à la place.

**Disposition sur ordinateur** (trois colonnes, lues de gauche à droite) :

| Colonne gauche | Colonne centrale | Colonne droite |
|---|---|---|
| Joueurs (L5), dans l'ordre de jeu ; celui dont c'est le tour a un bandeau **et** la pastille « À son tour » | Bandeau jour / nuit (L12) ; bandeau de connexion (G7, conditionnel) ; plateau (L1) avec la légende des symboles | Barre d'actions (L8) avec la phrase de phase et le compte à rebours (G12) ; dé (L6) ; main (L7) ; coups possibles (L10, en phase Déplacement) ; discussion repliée (G14 + L13) avec le nombre de messages non lus |
| Journal (G14 + L11), ouvert par défaut | | |

**Ordre de tabulation (ordinateur)** :

| N° | Élément | Clavier à l'intérieur |
|---|---|---|
| 1 | Lien d'évitement « Aller aux actions du tour » (vers la barre d'actions) | — |
| 2 | Règles (ouvre G5 `--lg`) | — |
| 3 | Abandonner (ouvre une confirmation G5, focus initial sur « Continuer la partie ») | — |
| 4 | Bouton du panneau « Journal » (`aria-expanded`) | Entrée, Espace |
| 5 | Plateau : **un seul arrêt** (*roving tabindex*) | Flèches : case jouable suivante ; Début, Fin ; Entrée : choisir le personnage puis la case d'arrivée ; Échap : annuler |
| 6 | Jouer une carte (amène le focus sur la première carte jouable) | — |
| 7 | Capacité… (choix du personnage puis de la cible, L9) | — |
| 8 | Lancer le dé (G1 `--primary`) | — |
| 9 à 12 | Les 4 cartes de la main ; une carte non jouable reste atteignable et affiche sa raison (« Non jouable : aucune cible possible ») | Entrée : choisir la carte, puis ouvrir le choix de la cible (L9) si elle en a une |
| 13… | Phase Déplacement : chaque coup de la liste (L10), le premier étant celui que jouerait l'action automatique | Entrée : jouer le coup |
| 14 | Bouton du panneau « Discussion », avec « 2 non lus » | Entrée, Espace ; panneau ouvert : message, Envoyer, « Signaler » |

**Gestion du focus** :
- Après un coup joué, le focus **reste sur le plateau** (US-11), sur la case d'arrivée.
- Après une carte jouée, le focus revient sur la main (sur la carte suivante, ou sur « Lancer le dé » si la main n'a plus de carte jouable).
- Le choix de la cible (L9) prend le focus à son ouverture ; Échap le rend à la carte ou au bouton d'origine.
- Hors de son tour, les boutons de la barre d'actions disparaissent ; la phrase dit qui joue. L'ordre de tabulation passe alors du plateau (5) à la main (consultable, non jouable) puis à la discussion.

**Version mobile** : en-tête réduit (lien d'évitement, « Règles » et « Abandonner » en boutons icônes avec `aria-label`), puis des **onglets** (G10) « Partie », « Discussion (2) », « Journal ». L'onglet « Partie » empile : bandeau jour / nuit, joueurs (une ligne chacun), **plateau** en cases de 1.5rem (24 px : 15 cases tiennent juste dans 360 de large ; sous 360, le plateau seul défile), barre d'actions, dé, main, coups possibles. Ordre de tabulation : 1 évitement · 2 Règles · 3 Abandonner · 4 onglets (un arrêt, flèches pour changer) · 5 plateau · 6 à 8 actions · 9 à 12 cartes · 13… coups.

**Thème nuit** : même disposition ; le bandeau L12 dit « ☾ Nuit — tour de table 1 sur 2 », les pièges nocturnes s'affichent sur les cases candidates, et la palette nuit de la charte s'applique à la zone de jeu. Rien d'autre ne bouge, pour ne pas perdre le joueur au moment où la nuit tombe.

### 3.5 E5 — Fin de partie

- **Contenu** : bandeau du vainqueur (G7 `--success`, « ♛ Lina (J) gagne la partie : ses 4 personnages sont arrivés. ») ; classement final (L15, tableau G13 avec `<caption>`) : rang, joueur (L4 + G9), personnages arrivés, progression ; le vainqueur porte la pastille « ♛ Vainqueur », un joueur parti « A abandonné » ou « Exclu » ; la ligne « (vous) » est encadrée et en gras (`aria-current`). Puis « Et maintenant ? » : « Revanche » (principal), « Revoir la partie » (rejeu), « Retour au salon ».
- **Revanche proposée par un autre joueur** : une notification (G6) l'annonce (« Yanis propose une revanche. ») et le bouton « Revanche » est remplacé par « Accepter (Yanis) » et « Refuser » (bloc en pointillés). L'invitation reste aussi visible dans le salon.
- **Mobile** : le tableau seul défile horizontalement (zone nommée « Classement final », atteignable au clavier, [G13](composants.md)).
- **Ordre de tabulation** : 1 à 5 gabarit · 6 Revanche · 7 Revoir la partie · 8 Retour au salon.

### 3.6 E6 — Profil, historique, statistiques, données personnelles

- **Identité** (G4) : avatar (G9), pseudonyme (G2, aide « 3 à 20 caractères… »), choix de l'avatar (G3 `--visual` : 6 avatars nommés, flèches pour choisir, US-03), « Enregistrer ».
- **Mes données** : lien « Gérer mes données personnelles » vers `/donnees-personnelles`.
- **Onglets** (G10) « Historique » (G11 : une ligne par partie, avec le siège joué L4, la date, la place et le nombre de tours de table, et un bouton « Revoir » vers le rejeu) et « Statistiques » (3 tuiles G4 : parties jouées, victoires, taux de victoire, US-03).
- **Page des données personnelles** (dessinée en aperçu sous le profil) : « Exporter mes données (JSON) » et « Supprimer mon compte » (G1 `--danger`) ; la suppression demande une confirmation (G5, focus initial sur « Annuler », US-21).
- **Ordre de tabulation** : 1 à 5 gabarit · 6 pseudonyme · 7 avatar (un arrêt, flèches) · 8 Enregistrer · 9 Gérer mes données · 10 onglets · 11 et suivants : « Revoir ».

### 3.7 E6b — Classement général

- **Contenu** : tableau (L15 en variante « classement général », G13) : rang, joueur (G9), parties, victoires, taux de victoire ; en-têtes triables (bouton dans le `<th>`, `aria-sort`) ; 50 joueurs par page (US-23) ; ligne « (vous) » encadrée ; pagination « Précédent », « Page 1 sur 3 », « Suivant ». Sur la page 1, « Précédent » est désactivé (bouton natif `disabled`, donc hors tabulation).
- **Mobile** : les colonnes Victoires et Taux sont à droite, le tableau défile horizontalement.
- **Ordre de tabulation** : 1 à 5 gabarit · 6 à 8 tris (Parties, Victoires, Taux) · 9 Suivant.

### 3.8 E7 — Rejeu pas à pas

- **Contenu** : joueurs à ce coup (L5), bandeau jour / nuit (L12), plateau en lecture seule (L1 `--replay`) avec le dernier coup entouré et fléché, commandes du rejeu (L14) : texte de l'événement courant, curseur de position (`aria-valuetext` « Coup 12 sur 87 : … »), boutons Début, Précédent, Lecture / Pause, Suivant, Fin ; dé (L6) ; journal (G14 + L11) avec l'événement courant encadré et marqué.
- **Comportement** : la lecture avance d'un coup par seconde et se met en pause dès qu'une autre commande est utilisée (critère 2.2.2) ; chaque pas est annoncé par `announcer`.
- **Ordre de tabulation** : 1 à 5 gabarit · 6 plateau (lecture des cases aux flèches) · 7 curseur · 8 à 12 boutons · 13 journal.

## 4. Vérification avec l'inventaire

Chaque maquette n'utilise que des composants de [composants.md](composants.md). Un écart avec la matrice du § 5 de l'inventaire a été corrigé **dans la matrice** : **E5 n'utilise pas la liste des joueurs (L5)**, parce que le classement final (L15) porte déjà les joueurs, leurs sièges et leur statut. La case E5 × L5 est vidée. La phrase de lecture rapide de la matrice cite aussi les joueurs en ligne du salon, en plus des invitations.

Le gabarit commun (lien d'évitement, navigation) n'ajoute pas de composant : ce sont des liens `<a>` habillés avec les classes de G1, comme le prévoit l'inventaire.

## 5. Décisions prises par ces maquettes (à valider)

| N° | Décision | Pourquoi |
|---|---|---|
| M1 | **8 écrans au lieu de 6** (16 maquettes) : le rejeu (E7) et le classement général (E6b) sont dessinés | Deux exigences du sujet (rejeu pas à pas de l'angle A, classement paginé) ; leur disposition n'est pas évidente |
| M2 | **Lien d'évitement** en tête de chaque page ; en partie, il mène directement aux actions du tour | Critère 2.4.1 ; en partie, il évite de traverser l'en-tête, le journal et le plateau à chaque tour |
| M3 | **En-tête réduit pendant la partie** : pas de navigation, seulement « Règles » et « Abandonner » | Quitter la partie par erreur doit être impossible : la seule sortie est « Abandonner », avec confirmation |
| M4 | Partie sur ordinateur en **trois colonnes** (joueurs et journal / plateau / actions, main, coups, discussion repliée) ; sur mobile, **onglets** Partie / Discussion / Journal | Tout ce qui sert à jouer est dans une seule colonne, dans l'ordre d'un tour ; sur mobile, le plateau et les actions restent sur le même onglet |
| M5 | **Même ordre du DOM sur mobile et ordinateur**, sans réordonnancement CSS | L'ordre de tabulation suit l'ordre visuel sur les deux supports (critères 1.3.2 et 2.4.3) et un seul ordre est à tester |
| M6 | Maquettes **générées par un script** (SVG versionnés) plutôt que dessinées dans Figma | Reproductibles, comparables dans Git, sans compte ni fichier externe ; Figma reste possible pour la haute fidélité (S1-15) |
| M7 | Maquettes **en niveaux de gris** ; les couleurs arrivent en haute fidélité | La basse fidélité fixe la structure ; la couleur détournerait la relecture vers l'esthétique |
| M8 | Dans le salon, les nouvelles parties ouvertes sont annoncées **en groupe**, au plus toutes les 30 s (« 2 nouvelles parties ouvertes »), comme les messages de la discussion | La liste change souvent ; une annonce par partie couperait la parole au lecteur d'écran |

## 6. Suite

- **S1-15** : fait, voir [maquettes-haute-fidelite.md](maquettes-haute-fidelite.md) (18 PNG, mêmes écrans, thème nuit, icônes ; M6 prolongé : HTML exporté par script plutôt que Figma).
- **S2-10, S2-11** : composants nyx-sass et nyx-js, puis l'application ; les ordres de tabulation ci-dessus deviennent des cas du cahier de tests manuels d'accessibilité (S4-01).
