<?php

declare(strict_types=1);

namespace Nyx\Testing;

/**
 * Classe de base des tests. Le lanceur crée **une instance par méthode** `test…` :
 * aucun état ne passe d'un test à l'autre.
 *
 * Une méthode de test peut porter l'identifiant de son cas dans le cahier de tests :
 * `/** @case PHP-KER-01 *\/`. Le lanceur l'affiche, ce qui relie le test à l'exigence.
 *
 * @pattern Template Method (setUp et tearDown à redéfinir si besoin)
 */
abstract class TestCase
{
    use Assertions;

    /** Appelée avant chaque méthode de test. */
    public function setUp(): void
    {
    }

    /** Appelée après chaque méthode de test, même en cas d'échec. */
    public function tearDown(): void
    {
    }

    /**
     * Ignore le test quand un service qu'il exige manque (base PostgreSQL hors du conteneur).
     * Le lanceur l'affiche « IGNORÉ » avec la raison : ce n'est ni une réussite, ni un échec.
     */
    protected function markSkipped(string $reason): never
    {
        throw new SkippedTest($reason);
    }
}
