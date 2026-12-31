# Inventaire des composants d'interface

> Ticket **S0-18** (#18), partie **A4** du sujet. Ce document est le cahier des charges **commun** à nyx-sass (les styles) et à nyx-js (le comportement), et à l'application `apps/ludo/web`.
> Il s'appuie sur la [charte](charte.md) (couleurs, formes, tailles), sur [nyx-sass.md](../architecture/nyx-sass.md) § 3 et § 8 (nommage BEM, liste des blocs) et sur [nyx-js.md](../architecture/nyx-js.md) § 6 et § 8 (composants, annonces, focus). Les écrans E1 à E7 sont ceux de [parcours.md](../conception/parcours.md).
> Les maquettes (S0-19, S1-15) n'utilisent **que** des composants de cet inventaire : la matrice du § 5 sert à le vérifier.

## 1. Principes communs

### 1.1 Deux couches, séparées par la règle d'or

| Couche | Préfixe | Où | Ce qu'elle sait |
|---|---|---|---|
| **Générique** | `nyx-` | `frameworks/nyx-sass` (styles), `frameworks/nyx-js/src/ui` (comportement) | Rien du jeu. Un bouton, un onglet, un compte à rebours servent à n'importe quelle application |
| **Jeu** | `ludo-` | `apps/ludo/web/styles` et `apps/ludo/web/components` | Le plateau, les personnages, les cartes, la nuit. Un composant `ludo-` **compose** des composants `nyx-` au lieu de les réécrire |

Vérification : `grep -riE "pawn|board|card|player|game|dice|ludo" frameworks/` reste vide. C'est pourquoi la liste des joueurs s'appelle `.ludo-seats` côté jeu et `.nyx-list` côté framework, et pourquoi le bloc générique « carte » s'appelle `.nyx-tile` (nyx-sass § 8.2).

### 1.2 Où vit le comportement

La plupart des composants génériques n'ont **pas besoin de JavaScript** : ce sont des éléments HTML natifs (`<button>`, `<input>`, `<table>`, `<dialog>`) habillés par nyx-sass.

Cinq composants génériques ont un comportement qui serait réécrit à chaque usage (clavier des onglets, file des notifications, piège du focus…). Ils sont fournis par **nyx-js**, dans un nouveau dossier `src/ui/` : `Modal`, `Tabs`, `Toaster`, `Countdown`, `Disclosure`. Ils s'appuient sur ce que nyx-js prévoit déjà (`FocusManager`, `announcer`, nettoyage automatique des minuteurs). Leur balisage produit exactement les classes de nyx-sass.

### 1.3 États communs

| État | Comment il se voit | Comment il s'annonce |
|---|---|---|
| Focus | Anneau `focus` de 0.1875rem, décalé (magenta la nuit) | Natif |
| Désactivé | `disabled-bg` / `disabled-text`, curseur par défaut | `disabled` natif, ou `aria-disabled="true"` quand l'élément doit rester atteignable pour lire **pourquoi** il est désactivé |
| Chargement | Indicateur dans le composant ; sa taille ne change pas | `aria-busy="true"` sur la zone ; le bouton reste désactivé pendant la requête |
| Erreur | Contour `danger`, icône et message sous l'élément | `aria-invalid="true"` + `aria-describedby` vers le message |
| Sélectionné / pressé / ouvert | Contour ou fond `primary-soft` **et** une marque visible (coche, icône) | `aria-selected`, `aria-pressed`, `aria-expanded` (nyx-sass stylise **par l'attribut ARIA**, § 3.1) |

### 1.4 Règles d'accessibilité valables pour tous

- **Clavier** : tout ce qui se fait à la souris se fait au clavier. L'ordre de tabulation suit l'ordre visuel.
- **Cibles** : au moins 2.75rem (`--nyx-touch-target`) pour un contrôle tactile. Seule exception, les cases du plateau (1.5rem au moins), qui ont une commande équivalente : la liste des coups ([charte § 6](charte.md)).
- **Jamais la couleur seule** : un état porte toujours une forme, une icône ou un texte en plus.
- **Annonces** : un composant n'a **jamais sa propre région `aria-live`**. Il passe par `announcer.say()` (nyx-js § 8.1), qui regroupe et espace les annonces. Deux régions qui parlent en même temps se coupent la parole.
- **Données affichées** : toujours par `textContent` (DOM virtuel), jamais `innerHTML`.

## 2. Récapitulatif

**14 composants génériques et 15 composants du jeu** : le ticket en demande au moins 12.

| N° | Composant | Bloc CSS | Comportement (JS) | Élément ou rôle |
|---|---|---|---|---|
| G1 | Bouton | `.nyx-button` | — | `<button>` |
| G2 | Champ de formulaire | `.nyx-field` | — | `<label>` + `<input>`, `<textarea>`, `<select>` |
| G3 | Groupe de choix | `.nyx-choice` | — | `<fieldset>` + `<input type="radio">` |
| G4 | Tuile | `.nyx-tile` | — | `<article>`, ou `<button>` si interactive |
| G5 | Fenêtre modale | `.nyx-modal` | `Modal` | `<dialog>` |
| G6 | Notification | `.nyx-toast` | `Toaster` | conteneur visuel ; annonce par `announcer` |
| G7 | Bandeau | `.nyx-banner` | — | `role="status"` ou `role="alert"` |
| G8 | Pastille | `.nyx-badge` | — | `<span>` |
| G9 | Avatar | `.nyx-avatar` | — | `<img alt>` ou initiales |
| G10 | Onglets | `.nyx-tabs` | `Tabs` | `tablist` / `tab` / `tabpanel` |
| G11 | Liste | `.nyx-list` | — | `<ul>` / `<ol>` |
| G12 | Compte à rebours | `.nyx-countdown` | `Countdown` | `role="timer"` |
| G13 | Tableau | `.nyx-table` | — | `<table>` |
| G14 | Panneau repliable | `.nyx-panel` | `Disclosure` | `<section>` + bouton `aria-expanded` |
| L1 | Plateau | `.ludo-board` | `Board` (+ `gridTarget`) | `role="grid"` |
| L2 | Case | `.ludo-board__cell` | dans `Board` | `role="gridcell"` |
| L3 | Personnage (pion) | `.ludo-piece` | — | décoratif dans la case (nom porté par la case) |
| L4 | Marqueur de siège | `.ludo-seat` | — | SVG `aria-hidden` + texte |
| L5 | Liste des joueurs | `.ludo-seats` | `SeatList` | `<ol>` |
| L6 | Dé | `.ludo-die` | `Die` | `<p>` (valeur écrite) |
| L7 | Main | `.ludo-hand` | `Hand` | `<ul>` de boutons |
| L8 | Barre d'actions | `.ludo-actions` | `ActionBar` | `role="group"` |
| L9 | Choix de la cible | `.ludo-targets` | `TargetPicker` | `<form>` + groupe de choix |
| L10 | Liste des coups | `.ludo-moves` | `MoveList` | `<ul>` de boutons |
| L11 | Journal de partie | `.ludo-log` | `EventLog` | `<ol>` (sans région live) |
| L12 | Bandeau jour / nuit | `.ludo-cycle` | — | `<p>` |
| L13 | Discussion | `.ludo-chat` | `Chat` | panneau + `<ol>` + formulaire |
| L14 | Commandes du rejeu | `.ludo-replay` | `ReplayControls` | `role="group"` + `<input type="range">` |
| L15 | Classement | `.ludo-ranking` | — | `<table>` (compose G13) |

## 3. Composants génériques (`nyx-`)

### G1 — Bouton `.nyx-button`
- **Usage** : toute action. Un lien qui mène à une autre page reste un `<a>`, stylé avec les mêmes classes si besoin.
- **Variantes** : `--primary` (une seule par zone), `--secondary`, `--ghost`, `--danger` (action destructrice), tailles `--sm` / `--lg`, `--icon` (icône seule, avec `aria-label` obligatoire), `--block` (pleine largeur, utilisé par la liste des coups).
- **États** : survol, pressé, focus, `:disabled`, chargement (`.is-loading` + `aria-busy`, largeur conservée), bascule (`aria-pressed`, ex. « Prêt »).
- **Clavier** : Entrée et Espace (natif).
- **Tokens** : `primary`, `on-primary`, `danger`, `control-height-*`, `radius-md`, `duration-fast`.

### G2 — Champ de formulaire `.nyx-field`
- **Usage** : e-mail, mot de passe, pseudo, code de partie, message de discussion.
- **Éléments** : `__label` (toujours visible), `__input`, `__help`, `__error`, `__counter` (ex. « 12 / 280 »).
- **Variantes** : `--inline` (bouton accolé, ex. code de partie + « Rejoindre »), `--check` (case à cocher et son libellé).
- **États** : focus, `aria-invalid="true"` avec message d'erreur relié par `aria-describedby`, `:disabled`, lecture seule.
- **Règles** : type d'entrée adapté (`email`, `password`) ; `autocomplete` renseigné ; erreur affichée sous le champ après la sortie du champ, pas à chaque frappe ; à l'envoi d'un formulaire invalide, le focus va au premier champ en erreur. Le compteur n'est annoncé qu'à 20 caractères de la limite.
- **Clavier** : natif.

### G3 — Groupe de choix `.nyx-choice`
- **Usage** : choisir une valeur parmi quelques-unes : valeur du *Dé Pipé* (1 à 6), motif d'un signalement, thème (clair, sombre, système), avatar, partie publique ou privée.
- **Variantes** : `--list` (une option par ligne), `--segmented` (boutons côte à côte, 2 à 6 options courtes), `--visual` (images, ex. avatars, avec un nom écrit).
- **États** : option cochée (fond `primary-soft` **et** coche), focus, désactivée.
- **Élément** : `<fieldset>` + `<legend>` + boutons radio natifs (l'aspect segmenté est seulement visuel).
- **Clavier** : Tab entre dans le groupe ; les flèches changent l'option (natif).

### G4 — Tuile `.nyx-tile`
- **Usage** : conteneur encadré : une partie dans le salon, une carte de la main (via L7), un bloc du profil.
- **Variantes** : `--interactive` (toute la tuile est un `<button>` ou un `<a>`), `--selected`, `--muted`.
- **États** : survol et focus si interactive, `aria-pressed` ou `aria-selected` selon le parent.
- **Règle** : une tuile interactive ne contient **pas** d'autre élément interactif (un bouton dans un bouton est invalide).

### G5 — Fenêtre modale `.nyx-modal` · `Modal`
- **Usage** : confirmation d'une action grave (abandonner la partie, supprimer son compte), signalement d'un message, règles du jeu.
- **Variantes** : `--sm` (confirmation), `--lg` (règles).
- **Élément** : `<dialog>` ouvert par `showModal()`, `aria-labelledby` vers son titre.
- **Clavier** : Échap ferme ; le focus reste dans la fenêtre (comportement natif de `<dialog>`) ; à l'ouverture, le focus va au premier champ, ou au bouton **le moins dangereux** pour une confirmation ; à la fermeture, il revient au bouton qui l'a ouverte.
- **Règle** : une partie en cours **continue** derrière la fenêtre (le minuteur tourne). Les fenêtres sont donc évitées pendant son propre tour, sauf pour l'abandon.

### G6 — Notification `.nyx-toast` · `Toaster`
- **Usage** : retour bref d'une action réussie (« Message signalé »), erreur réseau récupérable.
- **Variantes** : `--success`, `--info`, `--warning`, `--danger` (couleur **et** icône **et** titre).
- **Comportement** : au plus 3 empilées ; disparition après 5 s pour `success` et `info`, avec une pause tant que la souris ou le focus est dessus ; les erreurs **restent** jusqu'à fermeture (critère 2.2.1). Bouton « Fermer » sur chacune.
- **Annonce** : le texte passe par `announcer.say()` (poli ; assertif pour `danger`). Le conteneur visuel n'est pas une région live.
- **Clavier** : la notification ne prend jamais le focus ; son bouton « Fermer » est atteignable par Tab.

### G7 — Bandeau `.nyx-banner`
- **Usage** : information durable liée à toute la page : « Connexion perdue, nouvelle tentative… » (synchronisation hors ligne), résumé des erreurs d'un formulaire, partie terminée pendant l'absence.
- **Variantes** : `--info`, `--warning`, `--danger`, `--success`.
- **Élément** : `role="status"` (ou `role="alert"` pour `danger`), placé en haut de la zone concernée. Pas d'animation d'entrée si `prefers-reduced-motion`.
- **Règle** : un bandeau qui reflète un état (hors ligne) disparaît quand l'état cesse, sans bouton de fermeture.

### G8 — Pastille `.nyx-badge`
- **Usage** : petite information à côté d'un nom : « Hôte », « Prêt », « Absent », « Maudit », nombre de messages non lus.
- **Variantes** : `--neutral`, `--success`, `--warning`, `--danger`, `--info`, `--count` (nombre).
- **Règle** : texte toujours présent (jamais une pastille de couleur seule). Pour un nombre, le texte accessible est complet (« 3 messages non lus »).

### G9 — Avatar `.nyx-avatar`
- **Usage** : image du joueur dans le salon, la salle d'attente, le profil, la discussion.
- **Variantes** : `--sm` (1.5rem), `--md` (2.5rem), `--lg` (4rem).
- **États** : `.is-offline` (image atténuée **et** pastille « Absent » à côté).
- **Règle** : quand le nom est écrit à côté, l'image a `alt=""` (pas de double lecture).

### G10 — Onglets `.nyx-tabs` · `Tabs`
- **Usage** : page de profil (Historique, Statistiques) ; sur mobile, l'écran de partie (Partie, Discussion, Journal). Connexion et inscription ne sont **pas** des onglets : ce sont deux routes (`/connexion`, `/inscription`, nyx-js § 12), reliées par un lien.
- **Élément** : motif « tabs » du guide WAI-ARIA : `role="tablist"`, `role="tab"` avec `aria-selected` et `aria-controls`, `role="tabpanel"`.
- **Clavier** : Tab entre dans la liste sur l'onglet actif ; flèches gauche et droite pour changer d'onglet, avec activation immédiate ; Début et Fin ; Tab suivant va dans le panneau.
- **Règle** : sur l'écran de partie mobile, l'onglet « Discussion » affiche le nombre de messages non lus (G8).

### G11 — Liste `.nyx-list`
- **Usage** : parties ouvertes du salon, invitations à une revanche, joueurs en ligne, historique de parties.
- **Variantes** : `--divided` (séparateurs), `--interactive` (chaque élément contient un lien ou un bouton principal).
- **États** : `aria-current="true"` sur l'élément courant.
- **Élément** : `<ul>` ou `<ol>` ; un état vide affiche une phrase et une action (« Aucune partie ouverte. Créer une partie »).

### G12 — Compte à rebours `.nyx-countdown` · `Countdown`
- **Usage** : minuteur de 30 s de chaque décision (E4). Une salle d'attente expire après 30 min sans événement (machines à états, P6), sans compte à rebours affiché.
- **Affichage** : un anneau qui se vide **et** le nombre de secondes en chiffres tabulaires.
- **Variantes** : `--warning` sous 10 s (couleur `warning`, icône), `--ring` / `--bar` (forme).
- **Élément** : `role="timer"`, avec un nom (« Temps restant pour jouer »). Pas de région live : le compte n'est pas lu chaque seconde.
- **Annonce** : une seule fois à 10 s (polie), puis à 5 s (assertive) quand le joueur est concerné.
- **Comportement** : la référence est l'**échéance du serveur** (`deadline`), pas un décompte local ; le composant se recale quand l'onglet redevient visible. Le minuteur est nettoyé au démontage (nyx-js § 6).

### G13 — Tableau `.nyx-table`
- **Usage** : classement général, statistiques du profil, classement de fin de partie (via L15).
- **Variantes** : `--compact`, `--striped`.
- **États** : en-tête triable (bouton dans `<th>`, `aria-sort`) ; ligne courante (« vous ») avec `aria-current` **et** la mention « (vous) ».
- **Élément** : `<table>` avec `<caption>` et `<th scope>`. Sur mobile, défilement horizontal du seul tableau (`overflow-x`) dans une zone nommée et atteignable au clavier.

### G14 — Panneau repliable `.nyx-panel` · `Disclosure`
- **Usage** : panneaux latéraux de l'écran de partie sur ordinateur (discussion, journal), aide sur les règles.
- **Variantes** : `--collapsible`, `--side` (colonne latérale).
- **Élément** : titre qui contient un `<button aria-expanded aria-controls>` ; contenu masqué par `hidden`.
- **Clavier** : Entrée et Espace sur le bouton (natif).

## 4. Composants du jeu (`ludo-`)

### L1 — Plateau `.ludo-board` · `Board`
- **Usage** : écran de partie (E4) et rejeu (E7).
- **Structure** : grille de 15 × 15 ; seules les **cases jouables** sont des `gridcell` atteignables (circuit 00-51, chemins de finition, emplacements des bases, zone de victoire). Les autres sont décoratives (`role="presentation"`).
- **Variantes** : `--night` (palette nuit), `--replay` (lecture seule), `--targeting` (choix d'une cible en cours : les cases non ciblables sont atténuées **et** marquées « non ciblable »).
- **Clavier** (motif « grid », *roving tabindex*, nyx-js § 8.2) : une seule case atteignable par Tab ; les flèches vont à la case jouable suivante dans la direction ; Début et Fin vont aux bords de la ligne ; Entrée ou Espace sélectionne un personnage, puis la case d'arrivée ; Échap annule la sélection. **Livré en S2-09** : le premier appui choisit et amène le focus sur la case d'arrivée, le second joue ; une touche maintenue ne valide rien.
- **Nom accessible** : « Plateau. Jour : tour de table 7 sur 40 ». Chaque case a un nom complet (L2).
- **Passifs** (S3-01) : la case survolée, sinon celle qui a le focus, affiche sous le plateau le nom et le passif de ses personnages (`.ludo-passives`) ; le même texte décrit la case (`aria-describedby`).
- **Règle** : le plateau n'est pas le seul moyen de jouer. Tout coup est aussi disponible dans la liste des coups (L10), et toute cible dans le choix de la cible (L9).

### L2 — Case `.ludo-board__cell`
- **Variantes** : `--track` (circuit), `--start` (case de départ, teintée du siège), `--safe` (étoile en or), `--home` (chemin de finition, teinté), `--base` (emplacement en base), `--goal` (zone de victoire), `--trap-candidate` (case pouvant recevoir un piège nocturne).
- **États** : `--legal` (arrivée possible : contour `primary` + flèche), `--capture` (contour `danger` + icône d'épée), `--target` (cible possible d'une carte ou d'une capacité), `aria-selected="true"` (sélection), piège posé (icône + marqueur du propriétaire), piège nocturne (chaîne pour Entrave, spirale pour Gouffre, en magenta).
- **Nom accessible**, construit du général au détail : « Case 23. Sécurisée. Chevalier rouge (R). Piège Case à Pics de Bleu (B). Arrivée possible, capture. »
- **Taille** : 1.5rem au moins ; le plateau défile s'il ne tient pas.

### L3 — Personnage `.ludo-piece`
- **Rendu** : la forme du siège (cercle, triangle, carré, losange) remplie de sa couleur, contour encre le jour, avec l'icône du personnage dedans (fer à cheval… voir charte § 5.2).
- **Variantes** : `--horse`, `--knight`, `--mage`, `--thief` (icône) ; `--rouge`, `--vert`, `--jaune`, `--bleu` (forme et couleur).
- **États** : protégé par le Mage (halo pointillé **et** icône de bouclier), sur case sécurisée, invisible aux pièges (Voleur : icône de capuche barrée la nuit), arrivé (dans la zone de victoire).
- **Accessibilité** : décoratif (`aria-hidden`) ; c'est la case qui porte le nom. Plusieurs personnages sur une case (blocage) sont dessinés côte à côte, réduits, et énumérés dans le nom de la case.

### L4 — Marqueur de siège `.ludo-seat`
- **Rendu** : la forme et la couleur du siège avec la **lettre** dedans (R, V, J, B), en 1rem à 2rem.
- **Variantes** : `--rouge`, `--vert`, `--jaune`, `--bleu` ; tailles `--sm`, `--md`.
- **Accessibilité** : SVG `aria-hidden`, suivi d'un texte (visible ou masqué visuellement) « Rouge (R) ». Il précède toujours le nom d'un joueur (charte § 3.4).

### L5 — Liste des joueurs `.ludo-seats` · `SeatList`
- **Usage** : salle d'attente (E3), écran de partie (E4), fin de partie (E5).
- **Chaque ligne** compose L4 + G9 + nom + G8 : nombre de cartes en main (jamais leur contenu), « Hôte », « Prêt », « Absent (2 tours automatiques) », « Maudit », « Passe son prochain tour », « A abandonné ».
- **États** : joueur dont c'est le tour (`aria-current="true"`, bandeau de sa couleur **et** mention « À son tour »), soi-même (« (vous) »).
- **Élément** : `<ol>` dans l'ordre de jeu (l'ordre a un sens).

### L6 — Dé `.ludo-die`
- **Rendu** : une face à points **et** la valeur en chiffre.
- **États** : en attente (face vide, « Pas encore lancé »), lancé, valeur choisie (*Dé Pipé* : icône et mention « choisi »), valeur divisée (*Lancer Maudit* : « 6 → 3 »).
- **Animation** : une courte rotation, supprimée si `prefers-reduced-motion`. La valeur s'affiche **dès la réponse du serveur** ; l'animation ne retarde rien.
- **Annonce** : faite par le journal de partie (« Rouge lance 6 »), pas par le dé.

### L7 — Main `.ludo-hand` · `Hand`
- **Usage** : les cartes du joueur, visibles par lui seul (E4). Les autres joueurs ne voient que le **nombre** (L5).
- **Chaque carte** est une `.nyx-tile--interactive` (`<button>`) : nom de la carte, paquet (soleil pour Jour, lune pour Sombre, et le mot), catégorie, effet en une phrase.
- **États** : jouable ; **non jouable** (`aria-disabled="true"`, atténuée **et** raison écrite : « Pas pendant la nuit », « Aucune cible possible », « Une carte déjà jouée ce tour ») ; sélectionnée (`aria-pressed="true"`) ; nouvelle (piochée ce tour, pastille « Nouvelle »).
- **Clavier** : Tab d'une carte à l'autre (4 au plus) ; Entrée sélectionne la carte et ouvre le choix de la cible si elle en a une.
- **Règle** : une carte non jouable **reste atteignable**, pour qu'un lecteur d'écran puisse lire la raison.
- **Livré en S3-03, avec un écart** : la carte n'est pas elle-même un bouton. Elle garde son titre et contient un bouton « Jouer » (`aria-expanded`), car un `<button>` efface les titres qu'il contient pour un lecteur d'écran. Hors de la phase Action, il n'y a pas de bouton. La pastille « Nouvelle » n'est pas livrée.

### L8 — Barre d'actions `.ludo-actions` · `ActionBar`
- **Contenu** : la phase en mots (« Phase Action : jouez au plus une carte et une capacité, puis lancez le dé »), le compte à rebours (G12) et les boutons des trois types d'actions de l'angle A : « Jouer une carte » (renvoie à la main), « Capacité… » (choix du personnage puis de la cible), « Lancer le dé » (`--primary`).
- **États** : hors de son tour, tous les boutons sont absents et la phrase dit qui joue ; capacité déjà utilisée (`aria-disabled` + raison) ; requête en cours (chargement, aucun double envoi possible).
- **Élément** : `role="group"` nommé « Actions du tour » (pas `toolbar`, pour garder la tabulation habituelle).
- **Minuteur (S3-04)** : dé et temps restant sur une même ligne, avec la place de l'icône d'avertissement réservée : les boutons ne bougent pas quand elle apparaît.

### L9 — Choix de la cible `.ludo-targets` · `TargetPicker`
- **Usage** : une carte ou une capacité qui demande une cible. Les cibles possibles sont calculées par le module de règles du client (l'aperçu), puis revérifiées par le serveur.
- **Types de cible** : soi (aucune étape), une valeur (*Dé Pipé* : G3 `--segmented` de 1 à 6), un de ses personnages en base (*Renfort*), un adversaire (*Lancer Maudit*, *Vol à la Tire*), un personnage (*Poussée de Force*, *Frappe*, *Coup de Bouclier*, *Échange Téléporté*…), une case (pièges), deux cibles successives (*Pacte d'Âme* : « Étape 1 sur 2 »).
- **Rendu** : un groupe de choix (G3 `--list`) qui énumère les cibles en toutes lettres (« Mage bleu (B), case 30, à 4 cases ») **synchronisé** avec le plateau en mode `--targeting` : choisir une case met à jour la liste, et l'inverse.
- **Validation** : bouton qui résume l'action (« Jouer Poussée de Force sur le Mage bleu (B) ») et bouton « Annuler ». Si aucune cible n'est possible, la carte n'est pas jouable (L7) et ce panneau ne s'ouvre pas.
- **Clavier** : à l'ouverture, le focus va au groupe de choix ; Échap annule et rend le focus à la carte ou au bouton d'origine.
- **Livré en S3-02** pour les capacités : [ability-picker.js](../../apps/ludo/web/src/ui/ability-picker.js) (`AbilityPicker`). Deux groupes, le personnage puis la cible. Un personnage sans cible reste atteignable et affiche la raison. Une cible unique est choisie d'office, jamais s'il y en a plusieurs.
- **Livré en S3-03** pour les cartes : [card-picker.js](../../apps/ludo/web/src/ui/card-picker.js) (`CardPicker`), ouvert dans la carte. Au-delà de 12 choix (cases d'un piège), une liste déroulante native remplace les boutons radio.

### L10 — Liste des coups `.ludo-moves` · `MoveList`
- **Usage** : phase Déplacement. Équivalent complet du plateau, prioritaire sur mobile et pour les lecteurs d'écran.
- **Chaque coup** est un `.nyx-button--block` (2.75rem de haut) : « Chevalier : case 18 → 23, capture du Mage vert (V) », « Cheval : sortir de la base → case 00 ».
- **États** : coup survolé ou focalisé (le plateau met la case d'arrivée en évidence) ; aucun coup (« Aucun déplacement possible, le tour passe », annoncé).
- **Ordre** : le même que l'action automatique (personnage le plus avancé d'abord), pour que le premier coup de la liste soit celui que le serveur jouerait à l'expiration du minuteur.

### L11 — Journal de partie `.ludo-log` · `EventLog`
- **Usage** : alternative textuelle au plateau (E4, E7). Il affiche `recentEvents` sous forme de phrases : « Rouge lance 6 », « Le Chevalier rouge (R) capture le Mage vert (V) case 23 », « La nuit tombe ».
- **Élément** : `<ol>` sous un titre « Journal », le plus récent en bas, défilement automatique seulement si l'utilisateur était déjà en bas.
- **Règle** : **pas de région live** (`role="log"` exclu). Les annonces sont faites par `announcer` à partir des mêmes événements ; une région live ici les ferait lire deux fois.

### L12 — Bandeau jour / nuit `.ludo-cycle`
- **Rendu** : icône soleil ou lune **et** texte : « Jour — tour de table 7 sur 40 », « Nuit — tour de table 1 sur 2 », « Éclipse : la nuit tombe au prochain tour de table ».
- **Variantes** : `--day`, `--night`, `--pending` (Éclipse en attente).
- **Annonce** : par `announcer`, à partir du journal (« La nuit tombe »), pas par le bandeau.

### L13 — Discussion `.ludo-chat` · `Chat`
- **Usage** : salle d'attente (E3) et partie (E4).
- **Structure** : panneau (G14 sur ordinateur, onglet G10 sur mobile) ; liste des messages (`<ol>`) : marqueur de siège, nom, heure, texte ; champ d'envoi (G2 avec compteur sur 280 caractères) ; bouton « Signaler » sur chaque message des autres (`aria-label` « Signaler le message de Lina »), qui ouvre une fenêtre (G5) avec le motif (G3).
- **États** : message masqué par la modération (« Message masqué par la modération », sans le texte) ; message signalé par soi (« Signalé », bouton retiré) ; envoi en cours ; erreur d'envoi (le texte reste dans le champ).
- **Annonce** : pas de lecture de chaque message pendant la partie. Le panneau fermé ou l'onglet inactif affiche le nombre de non-lus (G8), et `announcer` dit « 2 nouveaux messages » au plus toutes les 30 s.
- **Livré en S3-05**, avec deux écarts : le même panneau repliable sert **aussi sur mobile** (pas d'onglets), sous la main ; une région polie propre à la page porte l'annonce, en attendant la file d'annonces (S3-09). Le panneau est déplié en salle d'attente et replié au lancement.

### L14 — Commandes du rejeu `.ludo-replay` · `ReplayControls`
- **Usage** : écran de rejeu (E7), pas à pas depuis l'historique.
- **Contenu** : boutons « Début », « Précédent », « Lecture » / « Pause » (bascule, `aria-pressed`), « Suivant », « Fin » ; curseur de position (`<input type="range">`) avec `aria-valuetext` (« Coup 12 sur 87 : Rouge lance 6 ») ; texte de l'événement courant.
- **Comportement** : la lecture avance d'un événement par seconde et s'arrête à la fin ; elle se met en pause dès qu'un autre contrôle est utilisé (critère 2.2.2) ; chaque pas est annoncé par `announcer`.
- **Clavier** : boutons natifs ; flèches sur le curseur (natif).
- **Livré en S3-07**, avec trois écarts : « Lecture » devient « Pause » sans `aria-pressed` (le nom suffit, les deux ensemble se contredisent) ; pendant la lecture automatique, seul le coup où elle s'arrête est annoncé ; l'annonce passe par une région polie de la page en attendant la file d'annonces (S3-09). Sur mobile, les cinq boutons tiennent sur une ligne, icône seule, nom lu.

### L15 — Classement `.ludo-ranking`
- **Usage** : fin de partie (E5) et classement général (E6).
- **Rendu** : compose G13 ; colonnes Rang, Joueur (avec L4), Personnages arrivés, Progression ; la ligne du gagnant porte une couronne en or **et** le mot « Vainqueur » ; joueurs partis classés derniers avec la mention « A abandonné » ou « Exclu ».
- **Actions** (E5) : « Revanche » (`--primary`), « Revoir la partie » (rejeu), « Retour au salon ».
- **Livré en S3-06**, avec ces écarts à la maquette : en-têtes « Arrivés » et « Cases » pour que toutes les colonnes tiennent à 1280 ; plateau et liste des joueurs retirés à la fin, discussion et journal gardés ; dans le classement général, « Rang » se trie aussi, les boutons de page en bout de liste restent atteignables (`aria-disabled`) et, sur mobile, le numéro de page passe au-dessus des boutons.

## 5. Matrice écrans × composants

Cette matrice sert à la vérification du ticket : une maquette (S0-19) qui aurait besoin d'un composant absent d'ici doit d'abord l'ajouter à l'inventaire.

| Composant | E1 Connexion | E2 Salon | E3 Attente | E4 Partie | E5 Fin | E6 Profil | E7 Rejeu |
|---|---|---|---|---|---|---|---|
| G1 Bouton | ● | ● | ● | ● | ● | ● | ● |
| G2 Champ | ● | ● | ● | ● | | ● | |
| G3 Groupe de choix | | ● | | ● | | ● | |
| G4 Tuile | | ● | | ● | | ● | |
| G5 Modale | | | ● | ● | | ● | |
| G6 Notification | ● | ● | ● | ● | ● | ● | |
| G7 Bandeau | ● | ● | ● | ● | ● | | |
| G8 Pastille | | ● | ● | ● | ● | ● | |
| G9 Avatar | | ● | ● | ● | ● | ● | |
| G10 Onglets | | | | ● | | ● | |
| G11 Liste | | ● | | | | ● | |
| G12 Compte à rebours | | | | ● | | | |
| G13 Tableau | | | | | ● | ● | |
| G14 Panneau | | | | ● | | | ● |
| L1 Plateau | | | | ● | | | ● |
| L2 Case | | | | ● | | | ● |
| L3 Personnage | | | | ● | | | ● |
| L4 Marqueur de siège | | | ● | ● | ● | ● | ● |
| L5 Liste des joueurs | | | ● | ● | | | ● |
| L6 Dé | | | | ● | | | ● |
| L7 Main | | | | ● | | | |
| L8 Barre d'actions | | | | ● | | | |
| L9 Choix de la cible | | | | ● | | | |
| L10 Liste des coups | | | | ● | | | |
| L11 Journal | | | | ● | | | ● |
| L12 Bandeau jour / nuit | | | | ● | | | ● |
| L13 Discussion | | | ● | ● | | | |
| L14 Commandes du rejeu | | | | | | | ● |
| L15 Classement | | | | | ● | ● | |

Lecture rapide : E1 couvre les deux routes `/connexion` et `/inscription` ; E2 affiche les parties ouvertes en tuiles, les invitations à une revanche et les joueurs en ligne en listes ; E6 regroupe le profil (onglets Historique et Statistiques), le classement (dessiné à part, E6b) et la page des données personnelles (export, suppression avec confirmation dans une modale).

> Mise à jour S0-19 : les maquettes ([maquettes-basse-fidelite.md](maquettes-basse-fidelite.md) § 4) ont retiré L5 de E5 : le classement final porte déjà les joueurs, leur siège et leur statut.

## 6. Décisions prises par cet inventaire (validées le 23/12/2026)

| N° | Décision | Pourquoi |
|---|---|---|
| D1 | Le bloc `.nyx-timer` de nyx-sass devient `.nyx-countdown` | nyx-js produit déjà `.nyx-countdown` (composant `Countdown`) : un seul nom pour le style et le comportement |
| D2 | Deux blocs génériques de plus : `.nyx-choice` (groupe de choix) et `.nyx-banner` (bandeau) | Indispensables au *Dé Pipé*, au signalement, aux avatars, et au bandeau « hors ligne » de la synchronisation ; aucun bloc existant ne les couvre |
| D3 | nyx-js reçoit un dossier `src/ui/` avec 5 composants génériques : `Modal`, `Tabs`, `Toaster`, `Countdown`, `Disclosure`, réalisés avec S2-10 | Le comportement clavier et le nettoyage ne sont écrits qu'une fois, et le cahier des charges est vraiment commun à nyx-sass et nyx-js. Option écartée : les écrire dans l'application, ce qui rendrait le framework incomplet pour un autre projet |
| D4 | Aucune région live dans les composants ; tout passe par `announcer` (notifications, journal, discussion, compte à rebours) | Éviter qu'un même événement soit lu deux fois, et respecter la règle « sans rafale » |
| D5 | Les notifications d'erreur ne disparaissent pas seules | Critère 2.2.1 (temps suffisant) |
| D6 | Une carte non jouable reste atteignable et dit pourquoi | Un bouton `disabled` est sauté par Tab : la raison serait introuvable au clavier |
| D7 | Sur le plateau, les flèches sautent les cases décoratives | 225 cases dont la moitié décoratives : les parcourir une à une serait pénible. La liste des coups reste le chemin le plus court |
| D8 | La liste des coups suit l'ordre de l'action automatique | Le premier coup de la liste est celui que le serveur jouerait à l'expiration : rien de surprenant |

## 7. Suite

- **S0-19** : maquettes fil de fer des 7 écrans, construites uniquement avec ces composants (vérification par la matrice du § 5).
- **S1-14 / S2-10** : tokens puis blocs `nyx-` ; composants `src/ui/` de nyx-js (D3).
- **S2-09** : livré ; plateau (L1 à L3), dé (L6), main en lecture seule (L7), coups possibles (L10), journal (L11). Sur mobile, l'ordre est plateau, actions, main, joueurs, journal.
- **S2-10** : livré ; les 14 blocs `nyx-` et les 5 composants de `src/ui/`. Écarts : [nyx-sass.md § 12](../architecture/nyx-sass.md#12-écarts-entre-la-conception-et-le-code-des-composants-s2-10-47) et [nyx-js.md § 6.5](../architecture/nyx-js.md#65-les-composants-dinterface-srcui-s2-10-47). `Countdown` est utilisé depuis S3-04 ; `Disclosure` depuis S3-05 ; `Tabs` depuis S3-06 (profil).
- **S4-04** : audit RGAA ; chaque fiche ci-dessus sert de liste de contrôle (rôle, clavier, annonces).
