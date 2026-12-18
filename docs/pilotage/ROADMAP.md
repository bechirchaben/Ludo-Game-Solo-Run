# Roadmap

> Vue calendrier interactive : vue « Roadmap » du tableau GitHub Projects. Ce diagramme en est la version versionnée.

```mermaid
gantt
    title Ludo: Realm of Shadows — feuille de route (solo)
    dateFormat YYYY-MM-DD
    axisFormat %d/%m
    excludes 2026-12-25, 2027-01-01

    section Jalons
    J1 studio, jeu, angle A          :milestone, j1, 2026-12-19, 0d
    J2 specs, données, API           :milestone, j2, 2026-12-21, 0d
    J3 dossier de conception Go/No-Go:milestone, j3, 2026-12-23, 0d
    v0.1.0 des frameworks            :milestone, v01, 2026-12-30, 0d
    v0.2.0                           :milestone, v02, 2027-01-06, 0d
    J4 démo intégrée + v0.3.0        :milestone, j4, 2027-01-12, 0d
    J5 gel v1.0.0                    :milestone, j5, 2027-01-17, 0d
    DÉPÔT DES RENDUS                 :crit, milestone, rendu, 2027-01-19, 0d
    SOUTENANCE                       :crit, milestone, sout, 2027-01-26, 0d

    section S0 Conception
    Règles v1, studio, parcours, états :s0a, 2026-12-18, 2d
    User stories, risques              :s0b, 2026-12-19, 2d
    MCD/MLD, RGPD, concurrence, OpenAPI:s0c, 2026-12-20, 2d
    Architecture 3 frameworks + ADR    :s0d, 2026-12-21, 2d
    Charte, composants, maquettes BF   :s0e, 2026-12-22, 2d

    section S1 Frameworks
    Docker                             :s1a, 2026-12-24, 1d
    nyx-php                            :s1b, 2026-12-24, 6d
    nyx-js                             :s1c, 2026-12-26, 5d
    nyx-sass + maquettes HF            :s1d, 2026-12-27, 4d

    section S2 Tranche verticale
    BDD + seed + comptes               :s2a, 2026-12-31, 2d
    Salon + salle d'attente + synchro  :s2b, 2027-01-02, 2d
    Moteur de règles + actions         :s2c, 2027-01-02, 3d
    Écran de partie + composants       :s2d, 2027-01-04, 3d
    Webhooks + mini-app                :s2e, 2027-01-05, 2d

    section S3 Jeu complet
    Personnages, cartes, minuteur      :s3a, 2027-01-07, 3d
    Chat, fin, rejeu, nuit             :s3b, 2027-01-08, 3d
    n8n + IA + RGPD + SQL              :s3c, 2027-01-09, 3d
    Démo J4                            :s3d, 2027-01-12, 1d

    section S4 Rendus
    Tests, recette, sécurité, RGAA     :s4a, 2027-01-13, 3d
    Docs frameworks + utilisateur      :s4b, 2027-01-14, 3d
    Dossier, rapport, support, vidéo   :s4c, 2027-01-16, 3d

    section S5 Soutenance
    Révisions + répétitions            :s5a, 2027-01-20, 6d
```

## Points de contrôle

| Date | Contrôle | Si raté |
|---|---|---|
| 23/12 | Dossier de conception complet (J3) | Réduire les maquettes BF à 3 écrans × 2 supports, compléter en S1 |
| 30/12 | Les 3 frameworks passent leurs tests | Reporter le guide de style et les maquettes HF |
| 06/01 | Partie classique jouable à 3 navigateurs | Couper le Tour Nocturne (Could) |
| 12/01 | Démo J4 complète | Couper les capacités actives restantes (Should), garder les passifs |
| 17/01 | v1.0.0 et documents rédigés | 18/01 et la matinée du 19/01 servent de tampon |
