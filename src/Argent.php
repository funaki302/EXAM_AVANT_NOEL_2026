<?php
declare(strict_types=1);

namespace Bungalows;

/** Calculs d'argent en entiers (ariary) : aucun nombre à virgule. */
final class Argent
{
    /**
     * valeur × pourcentage / diviseur, arrondi à l'entier le plus proche (0,5 vers le haut).
     * Exemples : arrondi(180000, 12000, 10000) = 216000 ; arrondi(456000, 30, 100) = 136800.
     */
    public static function arrondi(int $valeur, int $pourcentage, int $diviseur): int
    {
        return intdiv($valeur * $pourcentage + intdiv($diviseur, 2), $diviseur);
    }
}
