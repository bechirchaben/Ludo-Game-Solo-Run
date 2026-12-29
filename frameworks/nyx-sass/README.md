# nyx-sass

Framework SASS (Dart Sass) : design system générique du Studio Nyx. Aucun mot du jeu : la feuille de l'application le configure.

**Version 0.2.0** (tag `sass-v0.2.0`, fin du sprint 2), voir le [CHANGELOG](CHANGELOG.md).

**Contenu** : tokens en maps SASS exposés en propriétés personnalisées `--nyx-*`, 7 fonctions, 9 mixins, thèmes clair et sombre, préférences d'accessibilité du système (`prefers-color-scheme`, `prefers-contrast`, `forced-colors`, `prefers-reduced-motion`), reset, objets de mise en page dont une grille responsive, classes utilitaires générées par boucles. Toutes les dimensions en `rem`.
**Nouveau en 0.2.0** : 14 composants BEM préfixés `nyx-` (S2-10), voir [src/components/](src/components/).
**Prévu** : guide de style (S4-05).

## Utilisation

```scss
// Feuille de l'application : la feuille complète, configurée une seule fois
@use '../../../../frameworks/nyx-sass/src/nyx' with (
  $font-family-heading: (Georgia, serif),
);

.exemple {
  padding: nyx.space(4);                 // var(--nyx-space-4)
  color: nyx.color(text-muted);          // var(--nyx-color-text-muted)
  @include nyx.focus-ring;
  @include nyx.breakpoint(md) { display: grid; }
}
```

Une autre feuille qui ne veut que les outils, sans produire de CSS : `@use '…/frameworks/nyx-sass/src' as nyx;`.

Thème choisi par l'utilisateur : `<html data-nyx-theme="dark">` (ou `light`) ; sans attribut, le réglage du système s'applique. Le même attribut sur une zone lui donne son propre thème.

## Commandes

| Action | Commande |
|---|---|
| Tests de compilation (écrivent aussi `dist/nyx.css`) | `docker compose run --rm --entrypoint sh sass frameworks/nyx-sass/tests/run-tests.sh [filtre]` |
| Page de test des préférences | servir le dépôt en HTTP, ouvrir `frameworks/nyx-sass/tests/browser/themes.html` |
| Contrastes des tokens | `node scripts/contraste-tokens.mjs` |

Architecture (couches, nommage, tokens, règle « rem uniquement », écarts) : [docs/architecture/nyx-sass.md](../../docs/architecture/nyx-sass.md)

Documentation : [docs/](docs/) · Évolutions : [CHANGELOG.md](CHANGELOG.md)
