# ADR 005 — Architecture SASS

| | |
|---|---|
| **Statut** | Accepté (palette provisoire, confirmée par la charte S0-17) |
| **Date** | 22/12/2026 |
| **Tickets** | S0-14 (conception), S1-14 (tokens, mixins, fonctions, thèmes), S2-10 (composants) |
| **Exigences** | A2 (ADR « SASS »), B5 (tokens en maps → propriétés CSS, mixins, fonctions, utilitaires, thèmes), B6 (contrastes) |
| **Détail** | [nyx-sass.md](../architecture/nyx-sass.md) |

## Contexte

nyx-sass est un design system générique, écrit en SCSS sans aucune bibliothèque. Il doit permettre :
- un **thème clair et un thème sombre**, ainsi qu'un **thème local** (le jeu assombrit sa zone pendant la nuit) ;
- le respect des préférences du système (`prefers-color-scheme`, `prefers-reduced-motion`) ;
- des **longueurs en `rem` uniquement**, pour que l'interface grandisse avec la taille du texte (RGAA 10.4) ;
- un nommage qui ne viole pas la règle d'or (aucun mot du jeu dans `frameworks/`).

Trois choix sont liés :
1. où vivent les valeurs des tokens ;
2. comment ranger les fichiers ;
3. comment nommer les classes.

## Options étudiées

### 1. Où vivent les valeurs

| | A. Maps SASS émises en propriétés CSS `--nyx-*` (choisie) | B. Variables SASS seulement | C. Propriétés CSS écrites à la main |
|---|---|---|---|
| Changer de thème | Sans recompiler : on redéfinit les propriétés | Une feuille par thème, à recharger | Sans recompiler |
| Thème local (une zone de la page) | Oui | Non | Oui |
| Contrôle à la compilation (clé inconnue) | Oui, par les fonctions `nyx.color()`… | Oui | Non |
| Utilitaires générés par boucle | Oui (`@each` sur les maps) | Oui | Non |
| Conforme à l'exigence B5 (« maps → propriétés CSS ») | Oui | Non | Non |

### 2. Rangement des fichiers

- **ITCSS (choisie)** : couches de la plus générale à la plus ciblée (settings → tools → generic → elements → objects → components → utilities). La spécificité croît avec l'ordre ; on n'a jamais besoin de surenchérir.
- **Un fichier par page** : simple au début, mais les styles se dupliquent et entrent en conflit.
- **Utilitaires d'abord** (façon Tailwind, écrits à la main) : peu de CSS spécifique, mais un HTML très chargé, et un framework tiers interdit à imiter de près.

### 3. Nommage

- **BEM préfixé (choisi)** : `.nyx-button__icon--primary`. Spécificité constante, origine lisible (`nyx-` pour le framework, `ludo-` pour le jeu).
- **Sélecteurs imbriqués par contexte** (`.sidebar .button`) : la spécificité monte, et l'ordre devient fragile.

## Décision

- Tokens en **maps SASS `!default`**, configurables par `@use 'nyx' with (...)`. Ils sont émis par `@each` en **propriétés `--nyx-*`**. Une palette privée est complétée par des **rôles sémantiques** (`text`, `surface`, `danger`…).
- Fonctions **toujours avec espace de noms** (`nyx.color()`, `nyx.space()`, `nyx.rem()`). Elles renvoient `var(--nyx-…)` et refusent une clé inconnue par `@error`.
- Thème choisi selon cet ordre : **`data-nyx-theme`**, puis `prefers-color-scheme`, puis le clair. Le mixin `theme()` est réutilisable sur une zone.
- **ITCSS**, **BEM préfixé**, états stylés par attribut ARIA.
- Modules `@use` / `@forward` uniquement, compilation avec `--fatal-deprecation=1.80.0`.
- **Longueurs en `rem` uniquement** : `nyx.rem()` refuse une valeur en `px`, et un `grep` de la CI le vérifie.
- **Aucune police téléchargée** chez un tiers (RGPD, sobriété).

## Conséquences

- ✅ Le joueur change de thème instantanément ; le jeu applique son thème « nuit » sans que le framework connaisse ce mot.
- ✅ Les contrastes sont calculés par script (`scripts/contraste-tokens.mjs` : 52 couples, 0 échec), relançable à chaque changement de palette.
- ⚠️ Les noms courants `card`, `keyboard`, `dashboard` violent la règle d'or. Le composant « carte » s'appelle `.nyx-tile`.
- ⚠️ Les propriétés personnalisées ne marchent pas dans les conditions `@media`. Les points de rupture restent donc des variables SASS.
- ⚠️ Les valeurs de couleur restent provisoires jusqu'à la charte (S0-17). Les noms des tokens, eux, sont figés.
  - *Mise à jour du 22/12/2026* : la [charte](../maquettes/charte.md) confirme les valeurs sans changement et étend le script (thème nuit du jeu, sièges, zones teintées : 110 couples, 0 échec).
  - *Mise à jour du 29/12/2026* (S2-10) : les composants ajoutent 13 couples par thème : 149 couples, 0 échec.
