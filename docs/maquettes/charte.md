# Charte graphique — Studio Nyx et Ludo: Realm of Shadows

> Ticket **S0-17** (#17), partie **A4** du sujet. Fixe l'identité visuelle avant les maquettes (S0-19 fil de fer, S1-15 haute fidélité) et l'inventaire des composants (S0-18).
> Elle **confirme** la palette provisoire de [nyx-sass.md](../architecture/nyx-sass.md) § 4.1 et ajoute ce qui est propre au jeu : couleurs et formes des sièges, thème « nuit », plateau. Les valeurs viennent de tokens : aucune couleur n'est écrite en dur dans un composant ([ADR 005](../adr/005-architecture-sass.md)).

## 1. Direction

**Le studio** défend l'équité, l'accessibilité, la sobriété et la réutilisation ([fiche studio](../conception/studio-et-jeu.md)). La charte les traduit ainsi :

| Valeur | Traduction visuelle |
|---|---|
| Accessibilité | Contrastes calculés (§ 4.5), jamais la couleur seule (§ 4.4), focus toujours visible, texte agrandissable sans casse |
| Sobriété | Style **plat** : peu d'ombres, aucun dégradé décoratif, aucune police téléchargée, icônes SVG légères |
| Équité | Le plateau montre tout ce qui est public, de façon lisible ; rien d'important n'est caché derrière un survol |
| Réutilisation | L'interface générique (`nyx-`) reste neutre ; l'identité forte (nuit, sièges, or) vient du jeu (`ludo-`) |

**Le jeu** a deux humeurs, qui alternent pendant la partie :
- **Le jour** : clair, calme et très lisible. C'est la phase où l'on apprend et planifie.
- **La nuit** (Tour Nocturne) : une encre violette profonde avec des accents **néon**. On sent que les règles ont changé, sans rien perdre en lisibilité.

**À éviter** (pièges classiques d'une interface « générique ») : dégradés violets partout, cartes à grosses ombres, arrondis maximaux, émojis à la place des icônes, néon qui clignote, texte gris pâle sur gris.

## 2. Logo du Studio Nyx

| Fichier | Usage |
|---|---|
| [logo-studio-nyx.svg](logo-studio-nyx.svg) | Logo complet (symbole et logotype « NYX ») : en-tête, page « À propos », documents |
| [logo-studio-nyx-symbole.svg](logo-studio-nyx-symbole.svg) | Symbole seul, sur fond nuit : icône d'onglet (*favicon*), avatar du studio, diapositives |

**Construction.**
- Un **croissant de lune** : Nyx est la déesse grecque de la nuit, et la nuit est le moment fort du jeu. Il est accompagné d'une **étoile à quatre branches** dorée, qui rappelle les quatre joueurs.
- Le logotype **NYX** est dessiné en traits géométriques de même épaisseur. Il ne dépend d'aucune police, ce qui évite un téléchargement.

**Couleurs.**
- Le logo complet utilise `currentColor` : il prend la couleur du texte autour de lui (encre le jour, clair en thème sombre et la nuit).
- Seule l'étoile a une couleur fixe : l'or `#E0A526`.
- Un logo est exempté des exigences de contraste (critère 1.4.3), mais il reste lisible sur les trois fonds.

**Règles d'usage.**

| Règle | Valeur |
|---|---|
| Zone de protection | Un espace libre égal à la hauteur de l'étoile (¼ de la hauteur du logo) tout autour |
| Taille minimale du logo complet | 6rem de large |
| Taille minimale du symbole | 1rem (icône d'onglet) |
| Interdit | Déformer, faire pivoter, ajouter une ombre ou un contour, recolorer l'étoile, placer le logo sur une image chargée |
| Accessibilité | `<title>` intégré (« Studio Nyx »). En HTML : `alt="Studio Nyx"` s'il est seul, `alt=""` s'il est à côté du nom écrit en texte |

## 3. Couleurs

### 3.1 Interface générique (nyx-sass) : palette confirmée

La palette et les rôles de [nyx-sass.md § 4.1](../architecture/nyx-sass.md) sont **confirmés tels quels**, pour le thème clair et le thème sombre. Rappel des choix :
- primaire **bleu-vert** (`#176A88` en clair, `#3F9AB9` en sombre), sobre et lisible ;
- neutres légèrement bleutés ;
- quatre couleurs d'état : succès, avertissement, danger, information.

Le primaire n'est volontairement pas violet : le violet est réservé à la nuit du jeu, pour que son arrivée se remarque.

### 3.2 Couleurs propres au jeu

| Token (côté jeu) | Jour | Nuit | Usage |
|---|---|---|---|
| `--ludo-color-gold` | `#8A5300` (texte) | `#F5C542` | Victoire, classement, étoile des cases sécurisées |
| `--ludo-color-night-accent` | — | `#E879F9` (magenta néon) | Annonce « La nuit tombe », cartes Sombres, pièges nocturnes |
| `--ludo-cell` | `--nyx-color-surface` | `#141833` | Case du circuit |
| `--ludo-cell-safe` | `--nyx-color-surface-sunken` + étoile | `#1C2247` + étoile | Case sécurisée : toujours marquée d'une **étoile**, pas seulement d'une teinte |
| `--ludo-seat-<siège>-zone` | 20 % de la couleur du siège sur la surface | Idem, sur `#141833` | Base, case de départ, chemin de finition (calculé avec `color-mix()`, § 4.5) |

### 3.3 Thème « nuit » (néon)

Pendant le Tour Nocturne, le jeu redéfinit les rôles de couleur de nyx-sass **sur la zone de jeu seulement** (`.ludo-game[data-ludo-cycle='night']`, mixin `theme()` de nyx-sass § 6.2). Le reste de l'interface ne change pas.

| Rôle (`--nyx-color-…`) | Nuit | Remarque |
|---|---|---|
| `bg` | `#0B0D1C` | Encre violette, plus profonde que le sombre de l'interface (`#0F1116`) : la nuit reste reconnaissable même pour un joueur déjà en thème sombre |
| `surface` / `surface-raised` / `surface-sunken` | `#141833` / `#1C2247` / `#0B0D1C` | — |
| `text` / `text-muted` / `text-inverse` | `#EEF0FF` / `#AEB4DA` / `#0B0D1C` | — |
| `border` / `border-strong` | `#2C335E` / `#7A82B8` | — |
| `primary` / `primary-hover` / `on-primary` / `primary-soft` | `#3FD5F0` / `#8BE9F8` / `#0B0D1C` / `#0E3A4A` | Cyan néon |
| `focus` | `#F0A6FF` | Magenta clair, **différent** du primaire cyan : le focus ne se confond pas avec une sélection |
| `success`, `warning`, `danger`, `info` et leurs `-soft` | Valeurs du thème sombre de nyx-sass | Revérifiées sur les fonds nuit (§ 4.5) |
| `disabled-bg` / `disabled-text` | `#1C2247` / `#7A82B8` | — |

**La nuit n'est jamais signalée par la seule couleur.** Elle s'accompagne :
- d'un bandeau « Nuit — tour de table 1 sur 2 » avec une icône de lune ;
- d'une annonce vocale (« La nuit tombe ») ;
- du symbole lune devant le nom du paquet Sombre.

Le néon ne clignote **jamais** (critère 2.3.1), et l'effet de lueur reste discret : une ombre colorée de 0.5rem au plus, retirée en mode contraste élevé.

### 3.4 Les quatre sièges : couleur, forme, lettre

La règle du jeu (§ 1) donne à chaque siège une couleur, une forme et une lettre. La charte les fixe. **Une seule** des trois suffit à reconnaître un siège.

| Siège | Ordre | Forme | Lettre | Jour (remplissage / lettre) | Nuit (remplissage / lettre) | Token |
|---|---|---|---|---|---|---|
| **Rouge** | 1 | Cercle | **R** | `#C24E00` / blanc | `#FF8A4C` / `#0B0D1C` | `--ludo-seat-rouge` |
| **Vert** | 2 | Triangle | **V** | `#009E73` / encre `#181B22` | `#3DDBA5` / `#0B0D1C` | `--ludo-seat-vert` |
| **Jaune** | 3 | Carré | **J** | `#F0E442` / encre `#181B22` | `#F2E25C` / `#0B0D1C` | `--ludo-seat-jaune` |
| **Bleu** | 4 | Losange | **B** | `#0072B2` / blanc | `#5CB3FF` / `#0B0D1C` | `--ludo-seat-bleu` |

Planche de référence : [formes-sieges.svg](formes-sieges.svg).

**Pourquoi ces teintes.** Elles viennent de la palette d'Okabe et Ito, conçue pour rester distinguable par les personnes daltoniennes (vermillon, vert bleuté, jaune, bleu). Seul le vermillon a été assombri (`#D55E00` → `#C24E00`) pour que la lettre blanche atteigne 4,5:1. Les quatre couleurs ont aussi des **luminosités différentes** : le jaune très clair, le bleu le plus sombre. Elles restent donc distinctes en niveaux de gris.

**Pourquoi ces formes.** Leurs silhouettes sont reconnaissables même en petit et sans couleur : une forme ronde, une pointue vers le haut, une carrée, une pointue sur les côtés.

**Règles d'usage.**
- Le jour, chaque pion et chaque marqueur a un **contour encre** (`#181B22`, 0.125rem). Le jaune contraste trop peu avec une case blanche (1,3:1) ; c'est le contour qui rend la forme visible (14,8:1). La nuit, les couleurs néon contrastent assez par elles-mêmes (6,6:1 au moins).
- **Marqueur de siège** (liste des joueurs, légende, base, classement) : la forme colorée, avec la lettre dedans.
- **Pion sur le plateau** : la forme colorée du siège, avec l'**icône du personnage** dedans (§ 5.2). La lettre du siège est reprise dans le nom accessible : « Chevalier rouge (R), case 23 ».
- Un nom de joueur n'est **jamais écrit dans la couleur de son siège**. Il est écrit dans la couleur du texte, précédé de son marqueur.

### 3.5 Tableau des contrastes vérifiés

**Outil.** Le script [scripts/contraste-tokens.mjs](../../scripts/contraste-tokens.mjs) applique la formule de contraste des WCAG 2.x (luminance relative). Il couvre les thèmes clair, sombre et nuit, ainsi que les sièges et leurs zones teintées, de jour comme de nuit. Il renvoie un code d'erreur en cas d'échec (CI, S1-16).

```bash
node scripts/contraste-tokens.mjs
# 149 couples vérifiés, 0 échec(s).
```

**Seuils appliqués.**
- 4,5:1 pour tout texte (critère 1.4.3), même en gros caractères, car les lettres des pions sont petites sur mobile ;
- 3:1 pour le focus, les contours de contrôles et les objets graphiques porteurs d'information (critère 1.4.11).

**Résumé.**

| Ensemble | Couples | Échecs | Couple le plus juste |
|---|---|---|---|
| Thème clair (interface) | 39 | 0 | `success` sur `success-soft` : 4,56:1 |
| Thème sombre (interface) | 39 | 0 | `primary` sur `primary-soft` : 3,54:1 (seuil 3:1) |
| Thème nuit (jeu) | 39 | 0 | `border-strong` sur `surface` : 4,73:1 (seuil 3:1) |
| Sièges, jour | 8 (lettre + bord) | 0 | lettre blanche sur Rouge : 4,79:1 |
| Sièges, nuit | 8 | 0 | bord du Rouge sur la case la moins contrastée : 6,57:1 |
| Zones teintées, jour | 8 (texte + texte secondaire) | 0 | texte secondaire sur la zone Bleu : 5,28:1 |
| Zones teintées, nuit | 8 | 0 | texte secondaire sur la zone Jaune : 5,13:1 |
| **Total** | **149** | **0** | |

Le total était de 110 avant S2-10, qui ajoute 13 couples par thème pour les composants (texte d'un bandeau, bouton survolé, élément sélectionné). Les 110 premières valeurs sont inchangées.

**Détail des sièges.**

| Siège | Lettre sur la couleur (jour) | Contour sur la case (jour) | Lettre sur la couleur (nuit) | Couleur sur la case (nuit) |
|---|---|---|---|---|
| Rouge | 4,79:1 | 14,83:1 | 8,26:1 | 6,57:1 |
| Vert | 5,04:1 | 14,83:1 | 10,91:1 | 8,67:1 |
| Jaune | 13,03:1 | 14,83:1 | 14,52:1 | 11,55:1 |
| Bleu | 5,19:1 | 14,83:1 | 8,59:1 | 6,83:1 |

**Zones teintées des sièges** (20 % de la couleur du siège mélangée au fond, sur `bg` et sur `surface`) : le texte principal y reste entre 12,15:1 et 15,31:1 le jour, et entre 9,20:1 et 10,89:1 la nuit. Le texte secondaire reste entre 5,13:1 et 6,65:1. Le texte peut donc être posé directement sur ces zones.

**Contre-vérification avec WebAIM** (outil cité par le ticket), par son interface publique, le 22/12/2026 :

| Couple | Script | WebAIM |
|---|---|---|
| Blanc sur Rouge `#C24E00` | 4,79 | 4,79 (AA réussi) |
| Encre `#181B22` sur Vert `#009E73` | 5,04 | 5,03 (AA réussi) |
| Succès `#1E7B3C` sur `#DDF3E4` | 4,56 | 4,55 (AA réussi) |
| Texte secondaire nuit `#AEB4DA` sur `#1C2247` | 7,55 | 7,55 (AAA réussi) |

Les écarts de 0,01 viennent de l'arrondi : WebAIM tronque, le script arrondit. Tous les couples restent au-dessus du seuil.

## 4. Typographie

| Usage | Pile de polices | Pourquoi |
|---|---|---|
| Texte et interface | `system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif` | Police du système : déjà installée, très lisible, aucun téléchargement |
| Titres du jeu (accueil, fin de partie, noms des cartes) | `'Iowan Old Style', 'Palatino Linotype', Palatino, 'URW Palladio L', P052, Georgia, serif` | Une **serif à l'ancienne**, déjà présente sur macOS, Windows et la plupart des Linux : le ton fantastique, sans police à télécharger |
| Minuteur, numéros de case, scores | Pile du texte, avec `font-variant-numeric: tabular-nums` | Chiffres de largeur fixe : le compte à rebours ne « danse » pas |

La pile des titres est passée à nyx-sass par configuration (`$font-family-heading`) : le framework reste neutre.

**Échelle** : celle de nyx-sass (rapport 1,25, base 1rem, de `xs` 0.75rem à `3xl` 2.441rem).

**Tailles minimales.**

| Contenu | Minimum |
|---|---|
| Texte courant, champs de formulaire | 1rem (évite aussi le zoom automatique des champs sur iOS) |
| Texte secondaire, aide, journal de partie | 0.875rem |
| Compteurs non essentiels (nombre de cartes à côté d'une icône déjà libellée) | 0.75rem |
| Lettre dans un pion ou un marqueur | 0.75rem, en gras |

**Règles.**
- Interlignes : 1.5 pour le texte, 1.2 pour les titres.
- Longueur de ligne : 42rem au plus.
- Jamais de texte dans une image.
- Capitales réservées aux sigles. Les titres en capitales sont plus difficiles à lire et sont épelés par certains lecteurs d'écran.

## 5. Iconographie

### 5.1 Style

| Règle | Valeur |
|---|---|
| Format | SVG en ligne, `fill="none"`, `stroke="currentColor"` : l'icône prend la couleur du texte et suit les thèmes |
| Grille | 24 × 24, marge intérieure de 2 |
| Trait | 2, extrémités et angles arrondis |
| Tailles | `--nyx-icon-size-sm` 1rem, `-md` 1.25rem, `-lg` 1.5rem |
| Sources | Icônes génériques de l'interface (fermer, menu, envoyer, réglages, drapeau de signalement…) reprises du jeu libre **Lucide** (licence ISC), copiées en SVG avec leur licence dans `apps/ludo/web/assets/icons/LICENSE`. Aucune bibliothèque JavaScript n'est chargée. Icônes propres au jeu (personnages, pièges, cartes, formes des sièges) **dessinées maison** dans le même style |
| Accessibilité | Une icône est toujours accompagnée d'un **texte visible**, ou d'un `aria-label` sur son bouton. Une icône décorative porte `aria-hidden="true"`. Jamais d'émoji comme icône |

### 5.2 Icônes du jeu (dessinées en S1-15)

Dessinées dans le sprite [apps/ludo/web/assets/icons/icons.svg](../../apps/ludo/web/assets/icons/icons.svg) (symboles `cheval`, `chevalier`, `mage`, `voleur`, `soleil`, `lune`, `case-sure`, `fosse`, `pics`, `entrave`, `gouffre`), aux côtés de 23 icônes Lucide. Rendu : [maquettes haute fidélité](maquettes-haute-fidelite.md).


| Élément | Motif | Remarque |
|---|---|---|
| Cheval | Tête de cheval de profil | Dans le pion, sur la forme du siège |
| Chevalier | Bouclier | Rappelle *Armure Lourde* et *Coup de Bouclier* |
| Mage | Étoile à cinq branches | Distincte de l'étoile à quatre branches du studio et de l'étoile des cases sécurisées (à six branches) |
| Voleur | Capuche | Rappelle *Vol à la Tire* |
| Paquet Jour / paquet Sombre | Soleil / lune | Le nom du paquet est toujours écrit à côté |
| Piège posé (*Fosse Piégée*, *Case à Pics*) | Fosse / pics, avec le marqueur du siège propriétaire | Visible par tous (règles § 5) |
| Pièges nocturnes (Entrave, Gouffre) | Chaîne / spirale, en magenta néon | Libellés au survol **et** au focus, et dans le nom accessible de la case |
| Case sécurisée | Étoile à six branches, en or | — |
| Dé | Faces à points | La valeur est aussi écrite en chiffre (« 6 ») |
| Minuteur | Anneau qui se vide, plus le nombre de secondes | L'anneau seul ne suffit pas |

## 6. Plateau et interactions

| Élément | Rendu | Jamais la couleur seule : complément |
|---|---|---|
| Coup légal (aperçu) | Contour épais `primary`, de 0.1875rem | Une **flèche** vers la case d'arrivée et la case numérotée ; liste textuelle des coups (« Chevalier : case 18 → 23, capture ») |
| Pion sélectionné | Anneau `focus` décalé | `aria-pressed="true"` et la mention « sélectionné » dans la liste |
| Capture possible | Contour `danger` | Icône d'épée sur la case et mot « capture » dans la liste |
| Joueur dont c'est le tour | Bandeau de la couleur de son siège | Son marqueur (forme et lettre), « À Rouge de jouer », annonce vocale |
| Temps presque écoulé (moins de 10 s) | Minuteur en `warning` | Le nombre de secondes reste affiché ; une annonce unique à 10 s |
| Joueur absent | Marqueur grisé | Libellé « absent » et le compteur de tours automatiques |

**Tailles sur mobile.**
- Le plateau compte 15 × 15 cases. Sur un écran de 20rem (320 px) de large, une case mesure environ 1.25rem, en dessous des 24 px du critère 2.5.8 (niveau AA).
- La règle est donc : **cases d'au moins 1.5rem**, avec un plateau défilable et zoomable, et surtout la **liste des coups légaux en boutons pleine largeur** (2.75rem de haut).
- Le critère 2.5.8 admet une cible plus petite quand une commande équivalente de taille suffisante existe : c'est le rôle de cette liste.

**Agrandissement.** L'interface reste utilisable avec le texte agrandi à 200 % (critère 1.4.4) et sur 20rem de large sans défilement horizontal, hors plateau (critère 1.4.10). Le plateau est un contenu en deux dimensions, exempté de cette exigence.

## 7. Mouvement

| Animation | Durée (token) | Avec `prefers-reduced-motion: reduce` |
|---|---|---|
| Pion qui avance, case par case | `duration-fast` par case, 2 s au plus au total | Placement direct sur la case d'arrivée |
| La nuit tombe / le jour se lève | Fondu `duration-slow` | Changement immédiat ; bandeau et annonce inchangés |
| Ouverture d'une modale ou d'un toast | `duration-base` | Fondu très court, sans déplacement |
| Survol, pression | `duration-fast` | Inchangé (changement de couleur seulement) |

Une animation ne bloque **jamais** une action : on peut jouer pendant qu'un pion adverse se déplace. Rien ne clignote plus de 3 fois par seconde (critère 2.3.1).

## 8. Ajustements d'accessibilité retenus

1. **Sièges** : couleur + forme + lettre ; palette pour daltoniens ; contour obligatoire le jour.
2. **Nuit** : bandeau, icône et annonce, en plus de la couleur ; aucun clignotement.
3. **Focus** : `#12556D` en clair, `#6FB5CE` en sombre, `#F0A6FF` la nuit. Il est toujours différent de la couleur de sélection, avec une épaisseur de 0.1875rem et un contraste d'au moins 3:1 sur tous les fonds.
4. **Aperçu des coups** : forme (contour, flèche) et liste textuelle, jamais une teinte seule.
5. **Mobile** : liste de coups en boutons de 2.75rem, équivalente aux cases du plateau (critère 2.5.8).
6. **Mode contraste élevé** (`forced-colors`) : les ombres et lueurs néon sont retirées, les pions gardent un contour système, et les formes restent la référence.
7. **Polices** : aucune police téléchargée ; tailles minimales du § 4.
8. **À vérifier à l'audit (S4-04)** : simulation des trois daltonismes principaux (outils du navigateur) et lecture du plateau avec NVDA.

## 9. Suite

- **S0-18** : inventaire des composants (variantes, états, rôles ARIA), qui utilise ces tokens.
- **S0-19 / S1-15** : maquettes fil de fer puis haute fidélité (6 écrans, mobile et ordinateur), qui appliquent cette charte.
- **S1-14** : écriture des tokens dans nyx-sass ; **S1-15** : tokens du jeu (`--ludo-*`) écrits dans `apps/ludo/web/styles/_tokens.scss`, avec une règle pour le thème sombre (sièges et or en valeurs de nuit, à valider) ; **S2-10** : composants (livré).
- Tout changement de couleur passe par le script de contrastes avant d'être accepté.
