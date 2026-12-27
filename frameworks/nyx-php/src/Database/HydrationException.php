<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Une ligne ne correspond pas à la classe demandée (colonne absente, type différent, type
 * non pris en charge). C'est une erreur du code, pas des données de l'utilisateur : elle
 * donne une 500 journalisée. Le message nomme la classe, le paramètre et la colonne, mais
 * jamais la valeur reçue, qui peut être personnelle.
 */
final class HydrationException extends \LogicException
{
}
