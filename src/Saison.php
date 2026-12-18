<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * R5 : saison d'une nuit (désignée par la date du soir), bornes incluses.
 * Les comparaisons se font sur le texte « MM-JJ », qui se compare comme une date dans l'année.
 */
final class Saison
{
    public const HAUTE = 150;
    public const MOYENNE = 120;
    public const BASSE = 100;

    /** Coefficient de la nuit, en pourcentage : 150, 120 ou 100. */
    public static function coefficient(string $nuit): int
    {
        $md = substr($nuit, 5); // « 2027-07-15 » donne « 07-15 »

        // Haute : 15 juillet au 15 septembre, et 15 décembre au 5 janvier (à cheval sur deux années).
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return self::HAUTE;
        }
        // Moyenne : 1er mai au 14 juillet, et 16 septembre au 30 novembre.
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return self::MOYENNE;
        }
        // Basse : le reste (6 janvier au 30 avril, 1er au 14 décembre).
        return self::BASSE;
    }

    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }
}
