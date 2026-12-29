# Mini-application de démonstration

Une liste de tâches écrite avec **nyx-js** et **nyx-sass** seulement. Elle prouve que les frameworks servent à autre chose qu'au jeu.

| Exigence | Où |
|---|---|
| Composants | [components.js](src/components.js), [pages.js](src/pages.js) ; `Modal` et `Toaster` viennent de nyx-js |
| Store | [tasks.js](src/tasks.js) : un reducer pur, sauvegardé dans le navigateur |
| Routeur | `/`, `/?filtre=a-faire`, `/taches/:id`, page introuvable ([main.js](src/main.js)) |
| type_checker | `static props` de [components.js](src/components.js) |
| Moins de 300 lignes | contrôlé par STAT-07 (`node scripts/controles-statiques.mjs`), tests non compris |

## Lancer

Depuis la racine du dépôt, avec Node 22. Docker ne sert qu'à compiler la feuille, une fois :

```bash
docker compose run --rm --entrypoint sass sass --no-source-map --style=compressed apps/todo-demo/styles/main.scss apps/todo-demo/dist/app.css
node scripts/demo.mjs
```

Puis ouvrir http://localhost:8090. Le jeu, son API et sa base ne tournent pas.

## Vérifier

```bash
node --test "apps/todo-demo/tests/**/*.test.js"
node scripts/demo.mjs --verifier
```

La seconde commande joue un parcours complet dans Chrome (variable `CHROME` si besoin).
