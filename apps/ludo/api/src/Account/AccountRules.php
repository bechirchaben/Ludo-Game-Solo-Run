<?php

declare(strict_types=1);

namespace Ludo\Account;

/**
 * Règles de validation partagées par l'inscription (S2-02) et le profil (S2-03), d'après le
 * registre RGPD § 5. Écrites une fois : les deux formulaires ne peuvent pas diverger.
 *
 * Sans `required` : l'inscription l'ajoute (champ obligatoire), la modification du profil non
 * (un champ absent ne change pas).
 */
final class AccountRules
{
    /** 3 à 20 caractères parmi A-Z, a-z, 0-9, « _ » et « - » ; « supprime-… » est réservé aux comptes anonymisés. */
    public const NICKNAME = ['string', 'min_length:3', 'max_length:20', 'pattern:/^(?!supprime-)[A-Za-z0-9_-]+$/'];

    /** Message affiché sous le champ quand le pseudonyme appartient déjà à un autre compte. */
    public const NICKNAME_TAKEN = 'Ce pseudonyme est déjà pris.';

    private function __construct()
    {
    }
}
