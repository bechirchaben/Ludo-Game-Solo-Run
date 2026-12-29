# Maquettes haute fidélité (S1-15)

> Ticket S1-15 (#36), exigence A4. Elles reprennent les 8 écrans des [maquettes basse fidélité](maquettes-basse-fidelite.md) avec la [charte](charte.md) : couleurs, thème nuit, sièges couleur + forme + lettre, icônes.
> Critères du ticket : 12 maquettes exportées au moins, écran de partie en thème nuit, contrastes revérifiés sur les maquettes.

## 1. Ce qui est livré

**18 captures PNG** dans [haute-fidelite/](haute-fidelite/) : les 8 écrans de la basse fidélité, plus la partie de nuit, chacun sur ordinateur (1 280 px de large) et sur mobile (360 px, densité 2).

| Écran | Ordinateur | Mobile | Ce que montre la maquette |
|---|---|---|---|
| E1 Connexion | [E1-connexion-ordinateur.png](haute-fidelite/E1-connexion-ordinateur.png) | [E1-connexion-mobile.png](haute-fidelite/E1-connexion-mobile.png) | Erreur d'identifiants, focus visible sur le champ, toast « Session expirée » ; sur ordinateur, présentation du jeu et petit plateau décoratif |
| E2 Salon | [E2-salon-ordinateur.png](haute-fidelite/E2-salon-ordinateur.png) | [E2-salon-mobile.png](haute-fidelite/E2-salon-mobile.png) | Bandeau « Connexion perdue », création publique/privée, code, invitation, parties ouvertes triées, joueurs en ligne |
| E3 Salle d'attente | [E3-salle-attente-ordinateur.png](haute-fidelite/E3-salle-attente-ordinateur.png) | [E3-salle-attente-mobile.png](haute-fidelite/E3-salle-attente-mobile.png) | Sièges et états « Prêt », place libre, « Lancer » désactivé avec sa raison, discussion avec message masqué et signalement, confirmation de sortie |
| E4 Partie, jour | [E4-partie-jour-ordinateur.png](haute-fidelite/E4-partie-jour-ordinateur.png) | [E4-partie-jour-mobile.png](haute-fidelite/E4-partie-jour-mobile.png) | Phase Déplacement après un 5 : coups légaux en contour et en flèche (18 → 23 avec capture, 40 → 45), liste des coups en boutons, minuteur à 8 s, piège posé |
| E4 Partie, nuit | [E4-partie-nuit-ordinateur.png](haute-fidelite/E4-partie-nuit-ordinateur.png) | [E4-partie-nuit-mobile.png](haute-fidelite/E4-partie-nuit-mobile.png) | Thème nuit sur la zone de jeu, phase Action, pièges nocturnes (Entrave sur 11 et 37, Gouffre sur 17 et 50), carte Sombre *Frappe de l'Ombre* |
| E5 Fin de partie | [E5-fin-de-partie-ordinateur.png](haute-fidelite/E5-fin-de-partie-ordinateur.png) | [E5-fin-de-partie-mobile.png](haute-fidelite/E5-fin-de-partie-mobile.png) | Vainqueur, classement final (ligne « vous » marquée), revanche et son état « Accepter » |
| E6 Profil | [E6-profil-ordinateur.png](haute-fidelite/E6-profil-ordinateur.png) | [E6-profil-mobile.png](haute-fidelite/E6-profil-mobile.png) | Pseudonyme, avatars, historique avec « Revoir », statistiques, page des données personnelles et sa confirmation |
| E6b Classement | [E6b-classement-ordinateur.png](haute-fidelite/E6b-classement-ordinateur.png) | [E6b-classement-mobile.png](haute-fidelite/E6b-classement-mobile.png) | Tableau trié (« Victoires » décroissant), pagination, ligne « vous » ; sur mobile, tableau défilant dans une région nommée |
| E7 Rejeu | [E7-rejeu-ordinateur.png](haute-fidelite/E7-rejeu-ordinateur.png) | [E7-rejeu-mobile.png](haute-fidelite/E7-rejeu-mobile.png) | Coup 12 sur 87, dernier coup en contour et en flèche, curseur et boutons de lecture, journal synchronisé |

**Sources** dans [haute-fidelite/source/](haute-fidelite/source/) :
- `maquette.html` : page vide ; un écran par adresse (`maquette.html?ecran=E4&cycle=nuit`) ;
- `maquettes.js` : construit l'écran avec l'API du DOM (aucun `innerHTML`), à partir des données de la basse fidélité ;
- `maquettes.scss` : prototypes des composants de l'[inventaire](composants.md), écrits avec nyx-sass et les tokens du jeu.

**Ressources du jeu** créées pour l'occasion, qui serviront à l'application :
- [apps/ludo/web/styles/_tokens.scss](../../apps/ludo/web/styles/_tokens.scss) : tokens `--ludo-*` (sièges le jour et la nuit, contour encre, or, accent nocturne, cases) et thème nuit de la zone de jeu ;
- [apps/ludo/web/assets/icons/icons.svg](../../apps/ludo/web/assets/icons/icons.svg) : sprite de 34 icônes, dont 23 de Lucide 1.96 (licence ISC, texte dans `LICENSE`) et 11 dessinées maison (charte § 5.2).

## 2. Régénérer

```sh
node scripts/maquettes-haute-fidelite.mjs            # compile, audite et capture les 18 PNG
node scripts/maquettes-haute-fidelite.mjs E4         # un seul écran
node scripts/maquettes-haute-fidelite.mjs --sans-capture   # audit seul
```

Depuis S2-09, les maquettes chargent seulement le **socle** des styles du jeu (`apps/ludo/web/styles/_socle.scss` : nyx-sass configuré et tokens). Les styles des vrais écrans, qui portent les mêmes noms de classes, ne les modifient donc pas.

Le script :
1. compile `maquettes.scss` avec l'image du service `sass` (`ludo-sass:dev`, sans réseau) ; la feuille obtenue n'est pas versionnée ;
2. sert le dépôt avec la politique de sécurité de nginx (aucun style ni script en ligne) ;
3. pilote Chrome sans interface par le protocole DevTools (chemin de Chrome : variable `CHROME`) ;
4. pour chaque écran et chaque support : thème clair, puis thème sombre, mesure de la hauteur, audit, capture (thème clair seulement) ;
5. sort avec le code 1 au premier problème.

## 3. Audit dans la page

| Contrôle | Seuil |
|---|---|
| Texte contre son fond effectif (fonds semi-transparents composés jusqu'à la racine, `rgb()` et `color(srgb …)` de `color-mix`) | 4,5:1 ; 3:1 pour le grand texte (24 px, ou 18,66 px en gras) |
| Icônes (`stroke="currentColor"`) | 3:1 (critère 1.4.11) |
| Commandes désactivées | Exemptées (critère 1.4.3) |
| Débordement horizontal : un élément dépasse la largeur demandée hors d'une zone défilante | Aucun |
| Erreurs de page, ressources absentes (404), violations de la politique de sécurité | Aucune |

**Résultat** : 18 captures, 36 passages (clair et sombre), entre 22 et 132 éléments contrôlés par passage, **0 échec**. Le script des tokens (`node scripts/contraste-tokens.mjs`) reste à 110 couples, 0 échec.

**Ce que l'audit a trouvé en cours de route** (corrigé avant la livraison) :
- l'or du jour (`#8A5300`) restait affiché en thème sombre : 2,7:1 sur les cases. Le thème sombre prend désormais les valeurs de nuit des sièges et de l'or (décision HF4) ;
- un débordement de 12 px dans l'en-tête mobile, et de toute une colonne sur le profil mobile (grille d'avatars en `1fr`) ;
- un débordement de la colonne centrale de la partie sur ordinateur (la colonne `auto` prenait la largeur de la légende).

**Contre-épreuve** : un or clair remis le jour fait échouer E5 (2 échecs) ; la grille d'avatars remise en `repeat(3, 1fr)` fait échouer E6 mobile (18 éléments débordent). Un troisième défaut, retirer le `minmax` de la grille du profil, ne change rien : il est équivalent, la grille d'avatars étant la vraie cause.

**Limites** : le contraste des formes de sièges sur les cases repose sur la charte (contour encre le jour, néons la nuit) et n'est pas mesuré ici ; les simulations de daltonisme et la lecture au lecteur d'écran restent prévues à l'audit S4-04.

## 4. Décisions prises par ces maquettes (à valider)

| N° | Décision | Pourquoi |
|---|---|---|
| HF1 | Maquettes **en HTML** (nyx-sass et tokens du jeu) **exportées en PNG** par un script, plutôt que dessinées dans Figma | Mêmes tokens que le code : les contrastes mesurés sont ceux de l'application ; reproductibles et comparables dans Git (prolonge M6) |
| HF2 | **18 PNG** : les 8 écrans de la basse fidélité et la partie de nuit, sur les deux supports | Le ticket demande 12 maquettes (6 écrans) au moins ; E6b et E7 répondent à deux exigences du sujet (M1) |
| HF3 | Partie de jour montrée **en phase Déplacement** (coups légaux visibles), partie de nuit **en phase Action** (cartes et capacité) | Les deux phases d'un tour sont dessinées une fois chacune |
| HF4 | **Thème sombre** (système ou choix) : sièges et or prennent leurs **valeurs de nuit**, sans contour encre | Les valeurs de jour échouent sur fond sombre (or à 2,7:1) ; les néons de nuit sont conçus pour ces fonds. Règle déduite, absente de la charte |
| HF5 | Tokens du jeu écrits dès maintenant dans `apps/ludo/web/styles/_tokens.scss` (prévu en S2-10) | Les maquettes en avaient besoin ; S2-10 n'aura plus qu'à les compléter |
| HF6 | Les prototypes de composants (`maquettes.scss`) portent déjà les **noms définitifs** (`nyx-`, `ludo-`) mais restent dans `docs/` | Ils fixent le rendu ; les vrais composants seront réécrits proprement en S2-10 (nyx-sass) et S2-11 (jeu) |
| HF7 | **Icônes SVG partout** (aucun émoji), et pas de méta-chaînes « A · B » : chaque information a son propre libellé ou badge | Charte § 5.1 ; lecture plus nette au lecteur d'écran |
| HF8 | Numéros des cases affichés **seulement sur les cases vides** du plateau | Sur une case occupée, le numéro gênerait le pion ; la liste des coups et le nom accessible de la case donnent toujours le numéro |
| HF9 | En-tête mobile sur **deux lignes** (marque, puis navigation et déconnexion), dans l'ordre du DOM | Trois liens et la déconnexion tiennent sur 360 px sans réordonnancement (M5) |
| HF10 | Boutons de rejeu sur mobile : **icône seule**, libellé masqué visuellement mais lu ; libellé visible à partir de 64rem | Cinq boutons sur une ligne ; le nom accessible reste le libellé |
| HF11 | La partie occupe un conteneur de **90rem** au lieu de 72rem | À 72rem, la colonne des actions ne faisait que 17rem et les cartes débordaient |

## 5. Écarts avec la basse fidélité

- **Couleur de la zone de jeu la nuit** : toute la zone de jeu passe en thème nuit ; l'en-tête reste dans le thème de l'application.
- **Cases de départ et couloirs d'arrivée** teintés plus franchement (35 %) que les bases (20 %).
- **Piège posé** : icône de fosse ou de pics, plus le petit marqueur du siège propriétaire dans le coin de la case.

## 6. Correction apportée à nyx-sass

En construisant la partie de nuit, une zone `[data-nyx-theme]` gardait la couleur de texte déjà calculée sur `body`. nyx-sass redéclare maintenant le texte et le fond sur la zone ; un contrôle de la page de test (SASS-NAV-07) le vérifie ([nyx-sass.md § 11](../architecture/nyx-sass.md#11-écarts-entre-la-conception-et-le-code-s1-14-35)). Le même piège existait pour `--ludo-cell` : une propriété qui en lit une autre est calculée là où elle est déclarée ; elle est donc redéclarée sur chaque zone où les couleurs changent.

## 7. Suite

- **S2-10** : livré, composants de nyx-sass à partir des prototypes (§ 1) ; les maquettes gardent leurs propres prototypes, pour rester la référence visuelle d'origine ; **S2-11** : composants du jeu et écrans de l'application.
- **S4-01, S4-04** : cahier de tests manuels d'accessibilité et audit RGAA, sur l'application et non plus sur les maquettes.
