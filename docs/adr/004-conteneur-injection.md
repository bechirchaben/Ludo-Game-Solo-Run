# ADR 004 — Conteneur d'injection de dépendances

| | |
|---|---|
| **Statut** | Accepté |
| **Date** | 22/12/2026 |
| **Tickets** | S0-12 (conception), S1-04 (réalisation) |
| **Exigences** | A2 (ADR « DI »), B1 (conteneur avec autowiring par Reflection, SOLID, interfaces) |
| **Détail** | [nyx-php.md](../architecture/nyx-php.md) § 4.3 et § 6 |

## Contexte

Les contrôleurs et services de l'application dépendent d'autres objets : dépôts, horloge, configuration, émetteur de webhooks…

Le sujet demande :
- un conteneur qui les construit **automatiquement** en lisant les constructeurs par Reflection (*autowiring*) ;
- le respect de SOLID, en particulier de l'inversion des dépendances : on dépend d'une interface, pas d'une classe.

Le principe de l'autowiring est donc imposé. Restent à choisir **la façon de résoudre** les dépendances et **ce que le conteneur accepte**.

## Options étudiées

### Option A — Résolution par Reflection à chaque requête, sans cache (choisie)

Pour construire une classe, le conteneur lit son constructeur (`ReflectionClass::getConstructor()`), résout chaque paramètre typé, récursivement, puis appelle `new`.
- ➕ Rien à générer ni à invalider : on ajoute une classe, elle est injectable.
- ➕ Code court et lisible, facile à expliquer en soutenance.
- ➖ Coût de Reflection à chaque requête. Pour une vingtaine de classes, c'est moins d'une milliseconde, et ce sera mesuré.

### Option B — Conteneur compilé

Un script génère une classe PHP contenant toutes les fabriques (comme le fait le conteneur compilé de Symfony).
- ➕ Aucun coût de Reflection en production.
- ➖ Étape de compilation à relancer, avec un cache à invalider (une source de bogues en développement).
- ➖ Beaucoup plus de code pour un gain non mesurable à notre échelle.

### Option C — Câblage manuel, sans conteneur

Une fabrique écrite à la main construit chaque objet.
- ➕ Explicite, aucune magie.
- ➖ Ne répond pas à l'exigence B1 (autowiring).
- ➖ Chaque nouvelle dépendance oblige à modifier la fabrique.

### Option D — Localisateur de services, ou accès statiques (`Db::get()`)

- ➖ Dépendances cachées, impossibles à remplacer en test.
- ➖ Contraire à CLAUDE.md (« pas de `static` hors fabriques et configuration »).

## Décision

**Option A**, avec ces règles :

| Règle | Raison |
|---|---|
| **Injection par le constructeur uniquement** (ni propriété, ni mutateur, ni attribut) | Un objet construit est complet ; ses dépendances sont lisibles dans sa signature |
| **Liaisons explicites interface → implémentation** dans un fichier de l'application (`bind`, `singleton`, `factory`, `instance`) | Le conteneur ne devine jamais une implémentation |
| **Paramètre scalaire** (chaîne, entier) sans valeur par défaut : erreur claire, avec la classe et le paramètre | On ne devine pas une valeur ; on passe par une fabrique ou par `Config` |
| **Instance unique** (`Config`, `Connection`, `Clock`) gérée par `singleton()`, jamais par un `getInstance()` statique | Remplaçable en test (`FrozenClock`, base de test) |
| **Détection des cycles** : la pile des classes en cours de construction est suivie ; un cycle lève `CircularDependencyException` avec la chaîne complète (`A → B → A`) | Diagnostic immédiat au lieu d'un dépassement de pile |

## Conséquences

- ✅ Un contrôleur est instancié avec ses dépendances sans aucune configuration (critère de S1-04).
- ✅ Les tests remplacent une implémentation en une ligne : `$container->instance(ClockInterface::class, new FrozenClock(...))`.
- ✅ Patrons visibles et nommés : Injection de dépendances, Singleton géré par le conteneur, Fabrique.
- ⚠️ Coût de Reflection non mis en cache. On le mesure (S3-15) avant toute optimisation.
- ⚠️ Pas de contrôle à la compilation : une liaison manquante n'apparaît qu'à l'exécution. Atténuation : un test parcourt toutes les routes et résout chaque contrôleur.
