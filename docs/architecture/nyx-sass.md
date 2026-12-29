# Architecture de nyx-sass

> Ticket **S0-14** (#14), partie **A2** du sujet. Décrit le framework SASS maison **avant** son écriture (Sprint 1 : S1-14 ; Sprint 2 : S2-10). Tout écart à l'implémentation sera reporté ici, dans la même PR que le code.
> Les **valeurs** de couleur ont été **confirmées telles quelles** par la [charte graphique](../maquettes/charte.md) (S0-17, 22/12/2026). Les **noms** des tokens sont figés par ce document ; la charte fixe les valeurs et ajoute les tokens propres au jeu (`--ludo-*`).

## 1. Rôle et limites

nyx-sass est le design system générique du Studio Nyx, écrit en **SCSS** et compilé par **Dart Sass**.

**Contraintes.**
- Aucune bibliothèque CSS (ni Bootstrap, ni Tailwind, ni reset tiers) : tout est écrit à la main.
- Modules Sass modernes uniquement : `@use` et `@forward`. `@import` et les fonctions globales (`map-get`, `darken`…) sont dépréciés depuis Dart Sass 1.80 et seront supprimés en 3.0. On écrit `map.get`, `math.div`, `color.adjust`.
- **Toutes les longueurs en `rem`** (§ 5).
- **Règle d'or** : aucun mot du jeu dans `frameworks/nyx-sass` (§ 8).

| Il fournit | Il ne contient pas |
|---|---|
| Tokens (couleurs, typographie, espacements, rayons, bordures, ombres, durées, z-index, points de rupture) en maps SASS, exposés en propriétés personnalisées `--nyx-*` | Aucun style du jeu (plateau, pions, cartes à jouer, thème « nuit ») : ils sont dans `apps/ludo/web/styles` |
| Fonctions (`rem()`, `space()`, `color()`…) et mixins (`breakpoint`, `focus-ring`…) | Aucune couleur de siège (rouge, bleu…) : ce sont des tokens du jeu (`--ludo-seat-*`) |
| Base (reset léger, éléments HTML), objets de mise en page (pile, grille, conteneur) | Aucun JavaScript : le comportement vient de nyx-js |
| ≥ 12 composants BEM `nyx-`, utilitaires `nyx-u-` générés par boucles | Pas de police téléchargée (§ 4.2) |
| Thèmes clair / sombre, `prefers-reduced-motion`, `forced-colors` | — |

## 2. Organisation des fichiers (ITCSS)

Les fichiers suivent l'ordre **ITCSS** (« triangle inversé ») : du plus général et du moins spécifique au plus ciblé. Chaque couche ne dépend que des couches au-dessus d'elle. On évite ainsi les guerres de spécificité : une règle écrite plus bas gagne parce qu'elle vient plus tard, pas parce qu'elle a un sélecteur plus lourd.

```
frameworks/nyx-sass/
├── src/
│   ├── _index.scss            API publique pour `@use 'nyx'` : réexporte settings + tools (aucun CSS produit)
│   ├── nyx.scss               feuille complète : produit tout le CSS, dans l'ordre des couches
│   ├── settings/              1. valeurs, aucun CSS produit
│   │   ├── _config.scss          préfixe ('nyx'), taille de référence (16), options
│   │   ├── _palette.scss         couleurs brutes (n0…n950, p50…p800…), privées
│   │   ├── _tokens.scss          tokens sémantiques : thèmes, espacements, typo, rayons…
│   │   └── _index.scss
│   ├── tools/                 2. fonctions et mixins, aucun CSS produit
│   │   ├── _functions.scss       rem(), space(), color(), font-size(), radius(), z(), duration()
│   │   ├── _mixins.scss          breakpoint, focus-ring, visually-hidden, motion…, theme…
│   │   └── _index.scss
│   ├── generic/               3. CSS global sans classe
│   │   ├── _custom-properties.scss  :root { --nyx-… } + thèmes (§ 6)
│   │   ├── _reset.scss              box-sizing, marges à zéro, médias fluides
│   │   └── _motion.scss             coupe animations et transitions si reduced-motion
│   ├── elements/              4. balises HTML nues : body, h1…h6, a, button, input, :focus-visible
│   ├── objects/               5. mise en page sans habillage : .nyx-o-stack, .nyx-o-cluster, .nyx-o-grid, .nyx-o-container
│   ├── components/            6. composants BEM : _button.scss, _field.scss… (§ 7)
│   └── utilities/             7. classes à usage unique, générées par @each : .nyx-u-mt-4, .nyx-u-visually-hidden…
├── docs/                      guide de style (S4-05)
├── tests/                     fichiers de test de compilation (§ 9)
├── CHANGELOG.md
└── README.md
```

**Deux points d'entrée, deux usages.**

| Fichier | `@use` donne | Produit du CSS ? | Pour qui |
|---|---|---|---|
| `src/_index.scss` | variables, fonctions, mixins sous l'espace de noms `nyx.` | Non | les feuilles du jeu, qui veulent `nyx.space(4)` |
| `src/nyx.scss` | rien d'utilisable | Oui, toute la feuille | la compilation (`nyx.css`) |

Ainsi, une feuille du jeu peut faire `@use 'nyx'` autant de fois qu'elle veut sans dupliquer une seule ligne de CSS.

**Configuration depuis l'application.** Les maps de tokens sont déclarées avec `!default`. L'application peut donc les surcharger **une fois**, au premier chargement :

```scss
// apps/ludo/web/styles/_socle.scss (chargé par main.scss et par les maquettes)
@use '../../../../frameworks/nyx-sass/src/nyx' with (
  $prefix: 'nyx',
  $font-family-heading: ('Georgia', serif)
);
@use 'tokens';      // tokens du jeu : --ludo-seat-*, thème nuit
```

Cette configuration se propage à tout ce que la feuille produit, y compris les propriétés `--nyx-*` (vérifié sur un prototype compilé avec Dart Sass 2.3.0).

## 3. Nommage

### 3.1 Classes CSS : BEM préfixé

| Sorte | Forme | Exemple |
|---|---|---|
| Bloc (composant) | `.nyx-<bloc>` | `.nyx-button` |
| Élément | `.nyx-<bloc>__<élément>` | `.nyx-button__icon` |
| Modificateur | `.nyx-<bloc>--<variante>` | `.nyx-button--primary`, `.nyx-button--sm` |
| Objet (mise en page) | `.nyx-o-<objet>` | `.nyx-o-stack`, `.nyx-o-grid` |
| Utilitaire | `.nyx-u-<propriété>-<valeur>` | `.nyx-u-mt-4`, `.nyx-u-text-muted` |
| État | attribut ARIA ou `.is-<état>` | `[aria-invalid='true']`, `[aria-pressed='true']`, `.is-loading` |
| Côté jeu | `.ludo-<bloc>__<élément>--<modif>` | `.ludo-board__cell--safe` |

**Règles.**
- Les noms sont en **anglais**, en minuscules et avec des tirets (`kebab-case`).
- Jamais d'élément d'élément : `.nyx-tabs__tab__label` devient `.nyx-tabs__label`.
- Un état qui a un équivalent ARIA est stylé **par l'attribut ARIA**, pas par une classe. Le style suit alors l'état réellement annoncé aux lecteurs d'écran, et on ne peut pas oublier l'un des deux.
- Le CSS ne cible **jamais** une balise ou un identifiant dans un composant : uniquement des classes (spécificité constante de 0-1-0, 0-2-0 avec un état).

### 3.2 Propriétés personnalisées CSS

Forme : `--nyx-<groupe>-<nom>`. Exemples : `--nyx-color-primary`, `--nyx-space-4`, `--nyx-font-size-lg`, `--nyx-radius-md`, `--nyx-duration-base`.

Un composant peut exposer ses propres réglages sous la forme `--nyx-<bloc>-<propriété>` (par exemple `--nyx-button-bg`). Le jeu peut alors les ajuster localement sans réécrire le composant.

### 3.3 Noms SASS

- Variables : `$kebab-case` (`$font-size`, `$themes`).
- Membres privés : préfixe `-` (`$-palette`, `@function -emit()`), invisibles hors du module grâce à `@use`.
- Fonctions et mixins : toujours appelés **avec leur espace de noms** (`nyx.color(text)`), jamais `@use … as *`. On lit tout de suite d'où vient une fonction, et `nyx.color()` ne se confond pas avec la fonction CSS native `color()`.

## 4. Tokens

Les tokens existent sur **deux niveaux**.

1. **Palette** (`settings/_palette.scss`) : les couleurs brutes, nommées par teinte et par luminosité (`n900` = neutre très sombre). Elles sont **privées** : aucun composant ne les utilise directement.
2. **Tokens sémantiques** (`settings/_tokens.scss`) : nommés par **rôle** (`text`, `surface`, `danger`). Chaque thème associe un rôle à une couleur de la palette. Les composants n'utilisent que ces rôles.

Ce découpage permet d'ajouter le thème sombre sans toucher un seul composant : seule l'association rôle → couleur change.

Chaque map de tokens est émise en propriétés personnalisées dans `:root` par une boucle `@each` (§ 6). Les fonctions (`nyx.color(text)`) renvoient `var(--nyx-color-text)`, jamais la valeur brute : c'est ce qui permet de basculer de thème **sans recompiler**.

### 4.1 Couleurs (confirmées par la charte S0-17)

**Palette.**

| Famille | Valeurs |
|---|---|
| Neutres | n0 `#FFFFFF`, n50 `#F6F7F9`, n100 `#ECEEF2`, n200 `#D9DDE4`, n300 `#BCC2CD`, n400 `#8D95A3`, n500 `#687080`, n600 `#4E5563`, n700 `#3A404B`, n800 `#262A33`, n900 `#181B22`, n950 `#0F1116` |
| Primaire (bleu-vert) | p50 `#E8F4F8`, p300 `#6FB5CE`, p400 `#3F9AB9`, p600 `#176A88`, p700 `#12556D`, p800 `#0D3F51` |
| Succès | s100 `#DDF3E4`, s400 `#5CC27F`, s600 `#1E7B3C`, s900 `#12301D` |
| Avertissement | w100 `#FFF1D6`, w400 `#F0B44C`, w700 `#8A5300`, w900 `#3A2A0B` |
| Danger | d100 `#FBE3E1`, d400 `#F07B70`, d600 `#B42318`, d900 `#3D1715` |
| Information | i100 `#E1ECFB`, i400 `#7AA9EE`, i600 `#1F5FB8`, i900 `#14284A` |

Le primaire est volontairement **sobre** (bleu-vert), pas violet : l'identité forte (ombres, nuit) est portée par le jeu, pas par le framework générique.

**Tokens sémantiques** — propriété `--nyx-color-<nom>`.

| Nom | Rôle | Clair | Sombre |
|---|---|---|---|
| `bg` | fond de page | n50 | n950 |
| `surface` | fond d'un panneau, d'un champ | n0 | n900 |
| `surface-raised` | modale, menu, toast (au-dessus) | n0 | n800 |
| `surface-sunken` | zone en creux (piste, code) | n100 | n950 |
| `text` | texte principal | n900 | n50 |
| `text-muted` | texte secondaire, aide | n600 | n300 |
| `text-inverse` | texte sur fond `text` (infobulle) | n0 | n950 |
| `border` | séparateurs décoratifs | n200 | n700 |
| `border-strong` | contour des champs et contrôles | n500 | n400 |
| `primary` | action principale, lien | p600 | p400 |
| `primary-hover` | survol de l'action principale | p700 | p300 |
| `on-primary` | texte sur `primary` | n0 | n950 |
| `primary-soft` | fond léger (sélection, onglet actif) | p50 | p800 |
| `focus` | anneau de focus | p700 | p300 |
| `success` / `success-soft` | succès : texte, icône / fond | s600 / s100 | s400 / s900 |
| `warning` / `warning-soft` | avertissement | w700 / w100 | w400 / w900 |
| `danger` / `danger-soft` | erreur, action destructrice | d600 / d100 | d400 / d900 |
| `info` / `info-soft` | information | i600 / i100 | i400 / i900 |
| `disabled-bg` / `disabled-text` | contrôle désactivé | n100 / n500 | n800 / n400 |

**Contrastes vérifiés.** Le script [scripts/contraste-tokens.mjs](../../scripts/contraste-tokens.mjs) calcule le rapport de contraste WCAG 2.2 de **26 couples** dans chaque thème (texte sur chaque fond, `on-primary` sur `primary`, couleurs d'état sur leur fond `-soft`, focus et `border-strong` sur les fonds). Exigences : 4,5:1 pour le texte (critère 1.4.3), 3:1 pour le focus et les contours de contrôles (critère 1.4.11). Résultat : **0 échec sur 52** ; le couple le plus juste est `success` sur `success-soft` en clair (4,56:1).

```bash
node scripts/contraste-tokens.mjs
```

La charte (S0-17) a étendu le script au thème nuit du jeu, aux sièges et à leurs zones teintées : **110 couples, 0 échec**, puis **149** avec les couples des composants (S2-10) (détail dans [charte.md § 3.5](../maquettes/charte.md)). Si une valeur change, on le relance avant de valider.

`disabled-text` n'a pas d'exigence de contraste (un contrôle désactivé en est exempté par le critère 1.4.3), mais on garde ≥ 3:1 pour qu'il reste lisible : 4,29:1 en clair, 4,76:1 en sombre.

### 4.2 Typographie

| Token | Propriété | Valeur |
|---|---|---|
| `font-family-base` | `--nyx-font-family-base` | `system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif` |
| `font-family-heading` | `--nyx-font-family-heading` | identique à `base` (surchargeable par l'application) |
| `font-family-mono` | `--nyx-font-family-mono` | `ui-monospace, 'Cascadia Code', Consolas, 'Liberation Mono', monospace` |

**Pas de police téléchargée** (Google Fonts ou autre). Trois raisons :
- RGPD : le navigateur enverrait l'adresse IP du joueur à un tiers à chaque visite ;
- sobriété : aucun fichier à charger, important en 3G lente (exigence B4) ;
- pas de texte invisible ni de saut de mise en page pendant le chargement.

La charte (S0-17) pourra ajouter une police de titre **hébergée par nous** (fichier `woff2` servi par nginx).

**Échelle des tailles** — rapport 1,25 (« tierce majeure »), base 1rem. Propriété `--nyx-font-size-<nom>`.

| Nom | rem | ≈ px | Usage |
|---|---|---|---|
| `xs` | 0.75 | 12 | mentions, compteurs |
| `sm` | 0.875 | 14 | texte d'aide, badges |
| `base` | 1 | 16 | texte courant |
| `lg` | 1.25 | 20 | titre de niveau 3 |
| `xl` | 1.5625 | 25 | titre de niveau 2 |
| `2xl` | 1.953 | 31 | titre de niveau 1 |
| `3xl` | 2.441 | 39 | titre d'écran (accueil, fin de partie) |

| Groupe | Valeurs |
|---|---|
| Graisses `--nyx-font-weight-*` | `regular` 400, `medium` 500, `bold` 700 |
| Interlignes `--nyx-line-height-*` | `tight` 1.2 (titres), `base` 1.5 (texte), `loose` 1.7 (texte long) |
| Longueur de ligne `--nyx-measure` | 42rem (≈ 70 caractères) |

Les interlignes sont **sans unité** : ils se calculent alors par rapport à la taille de chaque élément.

### 4.3 Espacements

Échelle sur un pas de 0,25rem (4px). Propriété `--nyx-space-<n>`, fonction `nyx.space(<n>)`.

| Nom | 0 | 1 | 2 | 3 | 4 | 5 | 6 | 8 | 10 | 12 | 16 |
|---|---|---|---|---|---|---|---|---|---|---|---|
| rem | 0 | 0.25 | 0.5 | 0.75 | 1 | 1.25 | 1.5 | 2 | 2.5 | 3 | 4 |

Le nom vaut « nombre de pas de 4px » : `space-4` = 16px = 1rem. On ne crée pas d'autre valeur : si un écart ne tombe pas sur l'échelle, c'est la maquette qu'on corrige.

Une application peut remplacer `$space`, mais doit garder les pas **1 à 5 et 8**, que les composants utilisent. Sinon la compilation s'arrête avec un message qui nomme le pas manquant.

### 4.4 Formes, profondeur, mouvement

| Groupe | Propriété | Valeurs |
|---|---|---|
| Rayons | `--nyx-radius-*` | `none` 0, `sm` 0.25rem, `md` 0.5rem, `lg` 0.75rem, `full` 999rem (pastille, avatar) |
| Bordures | `--nyx-border-width-*` | `thin` 0.0625rem (1px), `thick` 0.125rem (2px), `focus` 0.1875rem (3px) |
| Ombres | `--nyx-shadow-*` | `sm` (relief léger), `md` (menu, toast), `lg` (modale) — couleur tirée de `n950` avec transparence, adoucie en thème sombre |
| Durées | `--nyx-duration-*` | `fast` 120ms (survol), `base` 200ms (ouverture), `slow` 320ms (déplacement) |
| Courbes | `--nyx-easing-*` | `standard` `cubic-bezier(0.2, 0, 0, 1)`, `enter` `cubic-bezier(0, 0, 0, 1)`, `exit` `cubic-bezier(0.3, 0, 1, 1)` |
| Plans | `--nyx-z-*` | `base` 0, `raised` 100, `dropdown` 200, `sticky` 300, `modal` 400, `toast` 500 |

`999rem` pour `full` donne un arrondi complet quelle que soit la taille de l'élément, sans passer par `%` (qui déformerait un rectangle en ellipse).

### 4.5 Dimensions et points de rupture

| Groupe | Propriété | Valeurs |
|---|---|---|
| Hauteur des contrôles | `--nyx-control-height-*` | `sm` 2rem, `md` 2.75rem, `lg` 3rem |
| Icônes | `--nyx-icon-size-*` | `sm` 1rem, `md` 1.25rem, `lg` 1.5rem |
| Zone tactile minimale | `--nyx-touch-target` | 2.75rem (44px, critère 2.5.5 visé au niveau AAA ; 2.5.8 AA exige 24px) |
| Conteneur | `--nyx-container-max` | 72rem |
| Points de rupture (SASS seulement) | `$breakpoints` | `sm` 36rem, `md` 48rem, `lg` 64rem, `xl` 80rem |

Les points de rupture restent des **variables SASS** et ne sont pas émis en propriétés CSS : une propriété personnalisée ne peut pas être lue dans une condition `@media`.

Ils sont en `rem` : si le joueur agrandit la taille du texte de son navigateur, la mise en page bascule plus tôt vers sa version étroite, ce qui est le comportement souhaité.

### 4.6 Récapitulatif

| Groupe | Nombre de tokens | Map SASS |
|---|---|---|
| Couleurs sémantiques (× 2 thèmes) | 24 | `$themes` |
| Familles de police | 3 | `$font-family` |
| Tailles de police | 7 | `$font-size` |
| Graisses, interlignes, mesure | 7 | `$font-weight`, `$line-height`, `$measure` |
| Espacements | 11 | `$space` |
| Rayons, bordures, ombres | 11 | `$radius`, `$border-width`, `$shadow` |
| Durées, courbes | 6 | `$duration`, `$easing` |
| Plans (z-index) | 6 | `$z` |
| Contrôles, icônes, zone tactile, conteneur | 8 | `$control-height`, `$icon-size`… |
| Points de rupture | 4 | `$breakpoints` (non émis) |
| **Total** | **87** | |

## 5. Règle « rem uniquement »

**Règle.** Toute **longueur** (taille de police, marge, remplissage, écart, largeur, hauteur, rayon, épaisseur de bordure, décalage d'ombre, point de rupture) s'écrit en `rem`. 1rem = 16px par défaut. Aucune valeur en `px` n'est écrite, nulle part.

**Pourquoi.**
- Si le joueur règle une taille de texte plus grande dans son navigateur, **toute** l'interface grandit avec elle (critère RGAA 10.4 / WCAG 1.4.4 : texte agrandi à 200 % sans perte).
- Une seule unité : pas de mélange `px` / `em` / `rem` à relire.
- `rem` plutôt que `em` : la valeur ne dépend que de la racine, pas de l'imbrication. Un composant a la même taille partout.

**Ce qui reste autorisé**, parce que ce ne sont pas des longueurs absolues :

| Unité | Usage autorisé |
|---|---|
| `%` | proportion d'un parent (largeur fluide, position d'un indicateur de progression) |
| `fr` | colonnes d'une grille CSS |
| `vw`, `vh`, `dvh` | taille relative à l'écran (hauteur pleine page) |
| sans unité | `line-height`, `flex-grow`, `opacity`, `z-index` |
| `ms`, `s` | durées |
| `deg`, `turn` | rotations |
| `0` | zéro s'écrit sans unité |

**Conversion.** Pour traduire une valeur de maquette, on utilise la fonction `nyx.rem()`, qui prend un **nombre de pixels sans unité** :

```scss
.ludo-hand { min-height: nyx.rem(120); }   // → 7.5rem
.ludo-hand { min-height: nyx.rem(120px); } // erreur de compilation : « rem() attend un nombre sans unité »
```

Refuser `120px` en entrée est voulu : le mot `px` n'apparaît ainsi jamais dans le code source, et la vérification automatique reste simple.

**Vérifications automatiques** (ajoutées à la CI en S1-16).

```bash
# 1. Aucune valeur px dans les sources (framework et jeu)
grep -rnE '[0-9.]+px' frameworks/nyx-sass/src apps/ludo/web/styles      # doit être vide
# 2. Aucune valeur px dans le CSS produit
grep -nE '[0-9.]+px' apps/ludo/web/assets/css/*.css                     # doit être vide
```

La seconde vérification attrape aussi une valeur en `px` qui viendrait d'une surcharge passée par `with (...)`.

**Point de vigilance : `rem` dans les media queries.** Dans une condition `@media`, `1rem` vaut toujours la taille de police **du navigateur** (16px par défaut), jamais celle de `:root`. C'est le comportement voulu : on ne modifie donc jamais `font-size` sur `html` (pas de `62.5%`), sinon les composants et les points de rupture n'auraient plus la même base.

## 6. Thèmes

### 6.1 Clair et sombre

**Principe.** Les couleurs ne sont **jamais** écrites en dur dans un composant. Un composant écrit `color: nyx.color(text)`, ce qui produit `color: var(--nyx-color-text)`. Changer de thème revient à redéfinir les propriétés `--nyx-color-*` : aucun sélecteur de composant ne change.

**Trois cas à couvrir.**

| Cas | Ce qui s'applique |
|---|---|
| Le joueur n'a rien choisi, système en clair | thème clair |
| Le joueur n'a rien choisi, système en sombre | thème sombre (`prefers-color-scheme: dark`) |
| Le joueur a choisi dans les préférences | son choix, quel que soit le système (`data-nyx-theme`) |

**CSS produit** (extrait de `generic/_custom-properties.scss` compilé) :

```css
:root {
  color-scheme: light;
  --nyx-color-bg: #F6F7F9;
  --nyx-color-text: #181B22;
  /* … tous les tokens communs (espacements, typo…) et les couleurs claires */
}

@media (prefers-color-scheme: dark) {
  :root:not([data-nyx-theme='light']) {
    color-scheme: dark;
    --nyx-color-bg: #0F1116;
    --nyx-color-text: #F6F7F9;
    /* … couleurs sombres */
  }
}

[data-nyx-theme='dark'] {
  color-scheme: dark;
  /* … couleurs sombres (mêmes valeurs) */
}
```

**Code SASS qui le produit** — une seule boucle, réutilisée trois fois par le mixin `theme()` :

```scss
@use 'sass:map';
@use '../settings/tokens';

@mixin theme($name) {
  color-scheme: $name;
  @each $role, $value in map.get(tokens.$themes, $name) {
    --#{tokens.$prefix}-color-#{$role}: #{$value};
  }
}

:root { @include theme(light); /* + tokens communs */ }

@media (prefers-color-scheme: dark) {
  :root:not([data-nyx-theme='light']) { @include theme(dark); }
}

[data-nyx-theme='dark'] { @include theme(dark); }
```

**Points importants.**
- `:not([data-nyx-theme='light'])` : un joueur qui a **forcé** le clair ne bascule pas en sombre quand son système passe en sombre le soir.
- `color-scheme` indique au navigateur de dessiner ses propres éléments (barres de défilement, cases à cocher natives, calendrier) dans le bon thème.
- Le choix du joueur est posé par nyx-js sur `<html data-nyx-theme="dark">` et conservé dans `localStorage`. Un petit script en ligne dans `<head>` le relit **avant** le premier affichage, pour éviter un éclair de thème clair au chargement.
- Le ticket S1-14 parlait d'un attribut `data-theme` : on le préfixe en `data-nyx-theme` pour ne pas entrer en conflit avec un attribut du jeu ou d'un outil tiers.

### 6.2 Thèmes locaux

Le mixin `theme()` peut aussi s'appliquer à une **partie** de la page. C'est ce qu'utilise le jeu pour la phase « Tour Nocturne », **sans que le framework connaisse ce mot** :

```scss
// apps/ludo/web/styles/_night.scss — côté jeu
@use 'nyx';

.ludo-game[data-ludo-cycle='night'] {
  @include nyx.theme(dark);                    // part du thème sombre (couleurs d'état, ombres)
  --nyx-color-bg: #{map.get($night, 'q0')};     // puis redéfinit les rôles avec la palette nuit
  --nyx-color-surface: #{map.get($night, 'q1')};
  --nyx-color-primary: #{map.get($night, 'c4')}; // cyan néon
  --nyx-color-focus: #{map.get($night, 'm4')};   // magenta clair, distinct du primaire
  // … liste complète des rôles : charte.md § 3.3
}
```

Les tokens propres au jeu (`--ludo-seat-rouge`, `--ludo-seat-vert`, `--ludo-seat-jaune`, `--ludo-seat-bleu`, la map `$night`, l'or) sont déclarés dans `apps/ludo/web/styles/_tokens.scss`. Chaque couleur de siège est **toujours** accompagnée d'une forme et d'une lettre (règle « jamais la couleur seule »), fixées par la [charte](../maquettes/charte.md) § 3.4. Le framework ne connaît aucun de ces noms : il ne fait que lire les `--nyx-color-*` redéfinis.

### 6.3 Préférences d'accessibilité du système

| Préférence | Réponse |
|---|---|
| `prefers-reduced-motion: reduce` | `generic/_motion.scss` ramène toutes les animations et transitions à une durée quasi nulle (0.01ms, pour que les événements `transitionend` se déclenchent quand même). Les mixins `motion-safe` / `motion-reduce` permettent à un composant de prévoir une alternative (fondu au lieu d'un déplacement). |
| `prefers-color-scheme` | § 6.1 |
| `forced-colors: active` (contraste élevé de Windows) | Les ombres disparaissent : les composants qui en dépendent reçoivent une vraie bordure (`border: … solid transparent`, que le système rend visible). Le focus utilise `outline`, qui est conservé. Aucune information n'est portée par une couleur de fond seule. |
| `prefers-contrast: more` | Les bordures décoratives (`border`) prennent la valeur de `border-strong`. |

## 7. Fonctions et mixins

### 7.1 Fonctions (7, l'exigence B5 en demande ≥ 3)

| Fonction | Entrée | Sortie | Erreur de compilation si… |
|---|---|---|---|
| `nyx.rem($px)` | nombre sans unité | `math.div($px, 16) * 1rem` | une unité est fournie, ou pas un nombre |
| `nyx.space($step)` | clé de `$space` | `var(--nyx-space-<step>)` | clé inconnue |
| `nyx.color($role)` | rôle de `$themes` | `var(--nyx-color-<role>)` | rôle inconnu |
| `nyx.font-size($name)` | clé de `$font-size` | `var(--nyx-font-size-<name>)` | clé inconnue |
| `nyx.radius($name)` | clé de `$radius` | `var(--nyx-radius-<name>)` | clé inconnue |
| `nyx.z($layer)` | clé de `$z` | `var(--nyx-z-<layer>)` | clé inconnue |
| `nyx.duration($name)` | clé de `$duration` | `var(--nyx-duration-<name>)` | clé inconnue |

Les fonctions **refusent** une clé inconnue par un `@error` clair, plutôt que de produire un `var(--nyx-space-7)` qui n'existe pas et qui échouerait sans bruit dans le navigateur :

```scss
@function space($step) {
  @if not map.has-key(tokens.$space, $step) {
    @error 'Espacement inconnu : #{$step}. Valeurs possibles : #{map.keys(tokens.$space)}';
  }
  @return var(--#{tokens.$prefix}-space-#{$step});
}
```

### 7.2 Mixins (9, l'exigence B5 en demande ≥ 5 dont les points de rupture)

| Mixin | Rôle | Exemple |
|---|---|---|
| `breakpoint($from, $to: null)` | media query « à partir de » (mobile d'abord), avec borne haute optionnelle | `@include nyx.breakpoint(md) { … }` |
| `focus-ring($offset: 0.125rem)` | anneau de focus visible : `outline` de 3px (`border-width-focus`) en `nyx.color(focus)`, sur `:focus-visible` seulement | `@include nyx.focus-ring;` |
| `visually-hidden` | masque visuellement mais garde pour les lecteurs d'écran (régions `aria-live`, libellés) | `.nyx-u-visually-hidden` |
| `motion-safe` | n'applique le contenu que si le joueur n'a **pas** demandé moins d'animations | déplacement d'un pion |
| `motion-reduce` | alternative quand le joueur a demandé moins d'animations | fondu à la place |
| `theme($name)` | émet les couleurs d'un thème en propriétés personnalisées (§ 6) | thème global ou local |
| `touch-target` | garantit une zone cliquable ≥ 2.75rem sans grossir le visuel (pseudo-élément) | petit bouton icône |
| `truncate($lines: 1)` | coupe le texte trop long avec « … » (une ou plusieurs lignes) | pseudo dans une liste |
| `forced-colors` | contenu appliqué en mode contraste élevé | bordure de secours |

`breakpoint()` calcule la borne haute avec 0.02rem de moins (`max-width: 47.98rem`) pour qu'aucune largeur ne tombe dans deux plages à la fois :

```scss
@mixin breakpoint($from, $to: null) {
  $min: map.get(tokens.$breakpoints, $from);
  @if $to {
    @media (min-width: $min) and (max-width: map.get(tokens.$breakpoints, $to) - 0.02rem) { @content; }
  } @else {
    @media (min-width: $min) { @content; }
  }
}
```

### 7.3 Utilitaires générés par boucles

Les classes utilitaires ne sont **pas écrites à la main** : elles sont produites par `@each` à partir des mêmes maps que les tokens. Ajouter une valeur à `$space` crée automatiquement les classes correspondantes.

```scss
@each $step, $_ in tokens.$space {
  .nyx-u-mt-#{$step} { margin-block-start: nyx.space($step) !important; }
  .nyx-u-gap-#{$step} { gap: nyx.space($step) !important; }
}
@each $role in (text, text-muted, primary, success, warning, danger, info) {
  .nyx-u-text-#{$role} { color: nyx.color($role) !important; }
}
```

`!important` n'est accepté **que** dans la couche `utilities` : une classe utilitaire doit toujours gagner, c'est sa seule raison d'être. On utilise les propriétés **logiques** (`margin-block-start` au lieu de `margin-top`), prêtes pour une langue qui s'écrit de droite à gauche.

Familles prévues : marges et remplissages (`m`, `mt`, `mb`, `p`, `px`, `py`), `gap`, couleurs de texte, `visually-hidden`, alignement de texte, affichage (`flex`, `grid`, `none`).

## 8. Composants et règle d'or

### 8.1 Les 14 composants (livrés en S2-10)

L'inventaire détaillé (variantes, états, rôle ARIA, clavier, écrans) est dans [composants.md](../maquettes/composants.md) (S0-18). Il a renommé `.nyx-timer` en `.nyx-countdown` (même nom que le composant `Countdown` de nyx-js) et ajouté deux blocs (13 et 14). La liste des **blocs** :

| # | Bloc | Variantes principales | État stylé par |
|---|---|---|---|
| 1 | `.nyx-button` | `--primary`, `--secondary`, `--ghost`, `--danger`, `--sm`, `--lg`, `--icon` | `:disabled`, `[aria-pressed]`, `.is-loading` |
| 2 | `.nyx-field` (libellé, champ, aide, erreur) | `--inline` | `[aria-invalid='true']` |
| 3 | `.nyx-tile` (conteneur encadré) | `--interactive`, `--selected` | `[aria-selected]` |
| 4 | `.nyx-modal` | `--sm`, `--lg` | `[open]` (élément `<dialog>`) |
| 5 | `.nyx-toast` | `--success`, `--warning`, `--danger`, `--info` | — |
| 6 | `.nyx-badge` | mêmes tons que `toast`, `--neutral` | — |
| 7 | `.nyx-avatar` | `--sm`, `--lg` | `.is-offline` |
| 8 | `.nyx-tabs` | — | `[aria-selected='true']` |
| 9 | `.nyx-list` | `--divided`, `--interactive` | `[aria-current]` |
| 10 | `.nyx-countdown` (anneau ou barre de temps restant) | `--warning` (temps presque écoulé), `--ring`, `--bar` | `[data-state]` |
| 11 | `.nyx-table` | `--compact`, `--striped` | `[aria-sort]` |
| 12 | `.nyx-panel` (zone latérale repliable) | `--collapsible`, `--side` | `[aria-expanded]` |
| 13 | `.nyx-choice` (groupe de boutons radio) | `--list`, `--segmented`, `--visual` | `:checked` |
| 14 | `.nyx-banner` (bandeau d'état de la page) | `--info`, `--warning`, `--danger`, `--success` | — |

Bonus si le temps le permet : `.nyx-spinner`, `.nyx-tooltip`, `.nyx-progress`.

Tout ce qui est **spécifique au jeu** (case du plateau, pion, carte à jouer, dé, main du joueur, liste des sièges) est un composant `ludo-` dans `apps/ludo/web/styles`, qui **compose** les blocs `nyx-` (une carte à jouer est une `.ludo-hand__item` posée sur un `.nyx-tile--interactive`).

### 8.2 Le piège de la règle d'or dans les noms CSS

La vérification de la règle d'or (`grep -riE "pawn|board|card|player|game|dice|ludo" frameworks/`) cherche des **sous-chaînes**, sans tenir compte des limites de mots. En CSS, plusieurs noms très courants la feraient échouer :

| Nom tentant | Pourquoi il échoue | Remplacement |
|---|---|---|
| `.nyx-card` | contient `card` | `.nyx-tile` |
| `.nyx-keyboard-hint` | contient `board` | `.nyx-kbd` |
| `clipboard`, `dashboard`, `scoreboard` | contiennent `board` | `copy`, `overview` |
| `.nyx-player-list` | contient `player` | `.nyx-list` |
| `discard`, `postcard`, `wildcard` | contiennent `card` | à éviter |

Les commentaires étant en français, le risque y est faible ; il porte surtout sur les **noms de classes en anglais**. La CI (S1-16) lance la vérification sur `frameworks/` à chaque PR.

## 9. Compilation et vérifications

**Compilation** — service `sass` de Docker Compose (S1-01), Dart Sass officiel :

```bash
docker compose run --rm sass
# équivaut à :
sass --no-source-map --style=compressed --fatal-deprecation=1.80.0 \
     apps/ludo/web/styles/main.scss apps/ludo/web/assets/css/app.css
```

- `--fatal-deprecation=1.80.0` transforme tout usage déprécié (dont `@import` et les fonctions globales) en **erreur** : on ne peut pas réintroduire une syntaxe obsolète par mégarde.
- En développement, `docker compose run --rm sass watch` recompile à chaque modification, avec `--source-map` pour retrouver la ligne SCSS d'origine dans les outils du navigateur, et `--poll` car les modifications faites sous Windows ou macOS ne sont pas toujours signalées au conteneur ([docker.md](docker.md)).
- Le framework se compile aussi seul (`frameworks/nyx-sass/src/nyx.scss` → `dist/nyx.css`) pour son guide de style (S4-05).

**Tests de compilation** (`frameworks/nyx-sass/tests/`, S1-14) : il n'existe pas de bibliothèque de test SASS autorisée, donc on compile de petits fichiers et on compare la sortie.

| Cas | Attendu |
|---|---|
| `nyx.rem(24)` | `1.5rem` |
| `nyx.rem(24px)` | erreur « rem() attend un nombre sans unité » |
| `nyx.space(7)`, `nyx.color(violet)` | erreur « inconnu » |
| surcharge `with ($themes: …)` | les propriétés `--nyx-color-*` émises prennent les nouvelles valeurs |
| feuille complète | aucun avertissement, aucun `px`, aucun mot interdit |

Ces cas, et vingt autres contrôles, sont livrés en S1-14 : voir le [§ 11](#11-écarts-entre-la-conception-et-le-code-s1-14-35).

**Résumé des contrôles de la CI (S1-16).**

| Contrôle | Commande |
|---|---|
| Compilation sans avertissement | `sass --fatal-deprecation=1.80.0 …` |
| Aucun `px` | les deux `grep` du § 5 |
| Règle d'or | `grep -riE "pawn|board|card|player|game|dice|ludo" frameworks/` |
| Contrastes | `node scripts/contraste-tokens.mjs` (code de sortie ≠ 0 en cas d'échec) |
| Tests de compilation | `sh frameworks/nyx-sass/tests/run-tests.sh`, dans le conteneur `sass` |
| Préférences dans un vrai navigateur | `node scripts/pages-de-test.mjs themes` (9 combinaisons) |
| Composants dans un vrai navigateur | `node scripts/pages-de-test.mjs ui` (6 combinaisons, de 320 à 1280 de large) |
| Où et quand | tâche « SASS et navigateur » de la [CI](integration-continue.md), à chaque PR (aucun `px` vérifié aussi dans `app.css`) |

## 10. Liens

- Charte graphique (valeurs définitives, couleurs des sièges, formes) : S0-17, `docs/maquettes/charte.md`
- Inventaire des composants : S0-18
- ADR « architecture SASS » (ITCSS, tokens en propriétés personnalisées, pas de bibliothèque) : S0-16, `docs/adr/005`
- [Architecture de nyx-js](nyx-js.md) : bascule du thème, annonces, focus
- Documentation Sass consultée : modules (`@use`, `@forward`, `with`), dépréciation de `@import` et des fonctions globales (Dart Sass 1.80).

## 11. Écarts entre la conception et le code (S1-14, #35)

Code : [frameworks/nyx-sass/src/](../../frameworks/nyx-sass/src/). Tests : [frameworks/nyx-sass/tests/](../../frameworks/nyx-sass/tests/).

| Conception | Code livré | Raison |
|---|---|---|
| Préfixe lu dans `tokens.$prefix` (exemples des § 6.1 et § 7.1) | `config.$prefix`, dans `settings/_config.scss` | Le préfixe et la taille de référence sont des réglages, pas des tokens : c'est le découpage de l'arborescence du § 2 |
| Mixin `theme()` : couleurs seulement | Couleurs **et ombres** du thème (`$shadows`, une map par thème) | Une ombre noire légère disparaît sur fond sombre : le thème sombre a des ombres plus marquées. Valeurs absentes de la conception, **à valider** |
| `[data-nyx-theme='dark']` seulement | Aussi `[data-nyx-theme='light']` | Une zone claire dans une page sombre (thème local) ; et le choix « clair » sur `<html>` l'emporte sans dépendre de l'ordre des règles |
| `prefers-contrast` et `forced-colors` sur `:root` | Liste de sélecteurs reprenant ceux des thèmes (`:root`, `:root:not([data-nyx-theme="light"])`, `[data-nyx-theme]`) | Sur `:root` seul, le thème sombre du système (spécificité plus forte) écrasait la bordure renforcée : la page de test l'a montré (4 combinaisons en échec sans cette liste) |
| `!important` seulement dans `utilities` | Aussi dans `generic/_motion.scss` (0.01ms) et dans le mixin `visually-hidden` | La préférence « moins d'animations » doit l'emporter sur tout composant ; un élément masqué ne doit jamais réapparaître à cause d'un style de composant. Exceptions documentées dans le code et contrôlées par les tests |
| `nyx.color()` valide « un rôle de `$themes` » | Rôles du thème **clair** | Les deux thèmes ont les mêmes rôles ; si une application en surcharge un seul, le clair fait foi |
| Couche `elements` : `button`, `input` compris | `body`, titres, liens, `code`, `:focus-visible`, `::selection` ; les champs héritent seulement de la police (reset) | L'habillage des boutons et des champs relève des composants (S2-10) : les styler ici obligerait à les défaire ensuite |
| Grille responsive | `.nyx-o-grid` en `auto-fit` (colonnes d'au moins `--nyx-grid-min`, 16rem), plus `--cols-1` à `--cols-6` et `--{sm,md,lg,xl}-cols-N` générées par `@for` | Le critère B5 « grille responsive » est couvert dès S1-14 ; `$grid-columns: 6` est un choix, **à valider** |
| Utilitaires : familles du § 7.3 | Identiques : `m`, `mt`, `mb`, `p`, `px`, `py`, `gap` × chaque pas de `$space`, couleurs de texte, alignement, affichage, `visually-hidden` (94 classes) | — |
| Palette brute « privée » | `settings/_index.scss` ne la réexporte pas | Une feuille de l'application ne peut pas écrire `palette.tone(n600)` : seuls les rôles sont publics |
| Script de contrastes : valeurs recopiées | Palette et thèmes clair et sombre **lus dans les sources SASS** ; thème nuit et sièges lus dans `_tokens.scss` du jeu depuis S2-10 | Une couleur changée dans le SASS est revérifiée sans copie à tenir à jour |

**Règles retenues** (déduites, à valider) : valeurs des ombres ; règle `[data-nyx-theme='light']` ; liste de sélecteurs pour le contraste élevé et les couleurs forcées ; `!important` du mouvement réduit ; palette non réexportée ; `color()` validé sur le thème clair ; familles d'utilitaires et colonnes 1 à 6 par point de rupture.

**Tests livrés (S1-14).** Il n'existe pas de bibliothèque de test SASS autorisée : [run-tests.sh](../../frameworks/nyx-sass/tests/run-tests.sh) compile chaque cas de `tests/cases/` dans le conteneur `sass` et lit des directives en commentaire (`// attendu:`, `// absent:`, `// une-fois:`, `// erreur:`). Un cas qui compile ne doit produire **aucun avertissement**.

```bash
docker compose run --rm --entrypoint sh sass frameworks/nyx-sass/tests/run-tests.sh [filtre]
```

| Groupe | Ce qui est prouvé |
|---|---|
| `rem`, `rem-refuse-px`, `rem-refuse-texte` | `rem(24)` = `1.5rem` ; une unité ou un texte est une erreur de compilation |
| `fonctions`, `espacement-inconnu`, `couleur-inconnue`, `taille-inconnue` | Les fonctions renvoient `var(--nyx-…)` ; une clé inconnue est refusée avec un message clair |
| `breakpoint`, `breakpoint-inconnu`, `mixins-accessibilite`, `truncate`, `theme-local`, `theme-inconnu` | Mobile d'abord, borne haute à −0.02rem ; focus au clavier seulement ; masquage accessible ; mouvement réduit ; couleurs forcées ; zone tactile ; thème local |
| `api-sans-css`, `chargement-unique` | L'API seule ne produit aucun CSS ; charger la feuille et l'API plusieurs fois ne duplique rien |
| `feuille-themes`, `feuille-grille-utilitaires` | Ordre des thèmes, préférences d'accessibilité, une media query par point de rupture, classes générées par boucles |
| `surcharge`, `surcharge-themes`, `surcharge-role-inconnu` | `with (…)` se propage au préfixe, aux espacements, aux points de rupture, aux colonnes et aux thèmes |
| Feuille complète | Aucun avertissement, aucun `px` (CSS produit et sources), aucun mot du jeu, ≥ 3 fonctions et ≥ 5 mixins, `!important` hors des exceptions refusé |

Résultat : **26 contrôles sur 26**. La feuille complète fait 17 594 octets (style étendu) ; celle du jeu, compressée, 15 308 octets.

**Page de test** ([tests/browser/themes.html](../../frameworks/nyx-sass/tests/browser/themes.html)) : sept vérifications (SASS-NAV-01 à 07) de la cascade réelle, que la compilation ne voit pas. La page déduit ce qu'elle attend de `matchMedia` ; ouverte sous 9 combinaisons de préférences émulées (sombre, choix clair ou sombre sur `<html>`, contraste élevé, couleurs forcées, mouvement réduit), elle donne **9 sur 9**. En couleurs forcées, le navigateur impose `color-scheme: light dark` : ce point n'est pas exigé dans ce mode.

Contre-épreuve : 35 défauts introduits dans les sources, l'un après l'autre.

| Défaut introduit | Détecté |
|---|---|
| Base de `rem()` fausse, unité ou texte acceptés, clé inconnue acceptée | oui |
| Valeur brute au lieu de `var()`, mauvais groupe pour `z()`, préfixe écrit en dur | oui |
| Borne haute sans −0.02rem, media query inversée, point de rupture inconnu accepté | oui |
| `:focus` au lieu de `:focus-visible`, `motion-safe` inversé, `color-scheme` absent | oui |
| Thème inconnu accepté, `line-clamp` absent, schéma système inversé, choix clair ignoré | oui |
| `[data-nyx-theme='dark']` absent, contraste élevé sans effet, ombre gardée en couleurs forcées | oui |
| Mouvement réduit ou utilitaire sans `!important`, propriété physique, famille ou couleur absente | oui |
| Colonnes 1 à 5 seulement, grille sans `min()`, API non réexportée, mouvement non chargé | oui |
| Préfixe non configurable, `space-4` faux | oui |
| Nombre de colonnes écrit en dur dans les points de rupture | **non**, puis oui |
| Toutes les colonnes dans la même media query | **non**, puis oui |
| `--nyx-touch-target` non émis | **non**, puis oui |
| Ombres émises sans `meta.inspect` | non : défaut **équivalent** (l'interpolation d'une liste sans chaîne donne le même texte) |

Trois défauts n'étaient pas détectés : des assertions ont été ajoutées (surcharge de `$grid-columns`, une media query par point de rupture, propriétés `measure`, `touch-target`, `container-max`).

Dans la page de test, deux défauts introduits dans la feuille compilée : retirer `:root:not(…)` de la liste de sélecteurs fait échouer 4 combinaisons. Retirer `:not([data-nyx-theme='light'])` de la règle sombre est équivalent dans l'ordre actuel : `[data-nyx-theme='light']`, de même spécificité et écrite après, l'emporte de toute façon. Le `:not()` est gardé comme garde-fou si l'ordre change.

**Correction en S1-15 (#36)**. Les maquettes haute fidélité ont révélé qu'une zone `[data-nyx-theme]` redéfinissait les `--nyx-color-*` sans changer la couleur du texte : celle-ci est héritée de `body`, déjà calculée. La couche `elements` redéclare donc `color` et `background-color` sur `[data-nyx-theme]`. SASS-NAV-07 lit la couleur d'un texte simple dans les zones claire et sombre de la page : en échec avant la correction, réussi après. Un cas de compilation essayé pour ce défaut a été retiré, car il réussissait même sans la correction : le sélecteur `[data-nyx-theme]` existait déjà dans une liste de sélecteurs.

**Vérifié sur un clone neuf** : le service `sass` compile la feuille du jeu au démarrage ; nginx sert `/assets/css/app.css` en `text/css`, sans `px`, avec la pile des titres de la charte et les règles de thème ; les tests SASS passent par la commande documentée ; script de vérification sans échec ; journal : 0 erreur. Projet supprimé ensuite.

## 12. Écarts entre la conception et le code des composants (S2-10, #47)

Code : [src/components/](../../frameworks/nyx-sass/src/components/), un fichier par bloc. Comportement : [nyx-js.md § 6.5](nyx-js.md#65-les-composants-dinterface-srcui-s2-10-47).

**Réglages d'un bloc.** Un bloc lit des propriétés CSS à son nom, avec une valeur par défaut. Une variante ou l'application change la propriété, pas la règle :

| Bloc | Propriétés |
|---|---|
| Bouton | `--nyx-button-bg`, `-bg-hover`, `-border`, `-text` |
| Tuile | `--nyx-tile-padding` |
| Choix | `--nyx-choice-min` (largeur minimale d'un choix) |
| Avatar | `--nyx-avatar-size`, `-bg` |
| Fenêtre | `--nyx-modal-size` |
| Tableau | `--nyx-table-cell-padding`, `-stripe` |
| Compte à rebours | `--nyx-countdown-tone`, `-ratio` (part restante, écrite par nyx-js) |
| Bandeau, notification | `--nyx-banner-tone`, `--nyx-banner-bg`, `--nyx-toast-tone` |

| Conception | Code livré | Raison |
|---|---|---|
| 14 blocs | 14 blocs, plus `.nyx-toaster` (la pile) et `.nyx-table-scroll` (zone de défilement) dans les fichiers `toast` et `table` | Ces deux conteneurs n'ont de sens qu'avec leur bloc |
| Espacements des tuiles selon l'écran (charte) | Aucune media query de largeur dans les composants ; le jeu change `--nyx-tile-padding` à partir de `lg` | Le framework ne connaît pas les écrans de l'application (**à valider**) |
| Pastille et compteur : `nyx-chip` et `nyx-count` dans les styles d'attente | Un seul bloc `.nyx-badge`, avec `--neutral` et `--count` | Ce sont les noms de l'inventaire |
| Avatar `--sm` de 1.5rem | 1.5rem (les styles d'attente avaient 1.75rem) | Retour à l'inventaire |
| Survol stylé partout | Survol dans `@media (hover: hover)` | Sur un écran tactile, le style de survol resterait après l'appui |
| Couleurs forcées non précisées | Onglet actif et bouton en chargement traités à part | Sans cela, l'onglet actif ne se distinguait pas et le bouton semblait vide |

**Vérifié.** 32 contrôles de compilation (26 avant) : les 14 blocs sont présents, aucun sélecteur de balise dans les composants, préfixe configurable. La page [ui.html](../../frameworks/nyx-js/tests/browser/ui.html) contrôle le rendu réel (JS-UI-NAV-01 à 10). La feuille complète fait 39 481 octets (style étendu), celle du jeu 56 466 octets compressée, écrans compris.
