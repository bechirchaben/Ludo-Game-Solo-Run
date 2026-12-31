# Changelog — nyx-sass

Toutes les évolutions notables de ce framework sont consignées ici.
Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versionnement : [SemVer](https://semver.org/lang/fr/).
Tags Git : `sass-vX.Y.Z`.

## [Non publié]

### Corrigé
- **Pastille** (S3-05, #55) : garde la police du texte quand elle est placée dans un titre.

## [0.2.0] - 2026-12-29

Fin du sprint 2 (S2-13, #50). Tag Git : `sass-v0.2.0`.

### Ajouté
- **14 composants BEM** (S2-10, #47), en classes seulement, réglables par des propriétés `--nyx-<bloc>-*` : bouton, champ, groupe de choix, tuile, fenêtre, notification (et sa pile), bandeau, pastille, avatar, onglets, liste, compte à rebours, tableau (et sa zone de défilement), panneau.
- Tests : 32 contrôles de compilation ; rendu réel vérifié par la page `ui.html` de nyx-js.

### Modifié
- Une application qui remplace `$space` doit garder les pas 1 à 5 et 8, utilisés par les composants ; sinon la compilation échoue avec un message clair.

## [0.1.0] - 2026-12-27

Première version publiée, fin du sprint 1 (S1-16, #37). Tag Git : `sass-v0.1.0`.

### Ajouté
- Structure initiale du dossier.
- Réglages (S1-14, #35) : préfixe et taille de référence configurables, palette brute privée, thèmes clair et sombre (24 rôles), ombres par thème, typographie, espacements, rayons, bordures, durées, courbes, plans, dimensions et points de rupture, tous en `rem` et surchargeables par `with (…)`.
- 7 fonctions (`rem`, `space`, `color`, `font-size`, `radius`, `z`, `duration`) qui renvoient `var(--nyx-…)` et refusent une clé inconnue.
- 9 mixins : `breakpoint`, `focus-ring`, `visually-hidden`, `motion-safe`, `motion-reduce`, `theme`, `touch-target`, `truncate`, `forced-colors`.
- Feuille complète (`src/nyx.scss`) en couches ITCSS : propriétés `--nyx-*`, thème par `data-nyx-theme` puis `prefers-color-scheme`, contraste élevé, couleurs forcées, mouvement réduit, reset, éléments, objets (pile, grappe, conteneur, grille responsive) et 94 classes utilitaires générées par boucles.
- API seule, sans CSS (`src/_index.scss`).
- Tests de compilation (`tests/run-tests.sh`, 26 contrôles) et page de test des préférences dans le navigateur (`tests/browser/themes.html`).

### Corrigé
- Thème local (S1-15, #36) : une zone `[data-nyx-theme]` redéclare la couleur du texte et le fond. Avant, le texte gardait la couleur déjà calculée sur `body`. Contrôle SASS-NAV-07 ajouté à la page de test.
