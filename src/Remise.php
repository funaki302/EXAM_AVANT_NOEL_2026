<?php

declare(strict_types=1);

namespace Bungalows;

final class Remise
{
    /**
     * @return array{type: ?string, pourcentage: int}
     */
    public static function choisir(int $nbNuits, int $sejoursTermines, bool $uneNuitHaute): array
    {
        $dureePct = 0;
        if ($nbNuits >= 14) {
            $dureePct = 15;
        } elseif ($nbNuits >= 7) {
            $dureePct = 10;
        }

        $fidelitePct = 0;
        if (!$uneNuitHaute) {
            if ($sejoursTermines >= 5) {
                $fidelitePct = 8;
            } elseif ($sejoursTermines >= 2) {
                $fidelitePct = 5;
            }
        }

        if ($dureePct === 0 && $fidelitePct === 0) {
            return ['type' => null, 'pourcentage' => 0];
        }

        // En cas d'égalité, la remise de longue durée est retenue (R10).
        if ($dureePct >= $fidelitePct) {
            return ['type' => 'longue durée', 'pourcentage' => $dureePct];
        }

        return ['type' => 'fidélité', 'pourcentage' => $fidelitePct];
    }

    public static function montant(int $sousTotal, int $pourcentage): int
    {
        if ($pourcentage <= 0 || $sousTotal <= 0) {
            return 0;
        }

        return Argent::arrondi($sousTotal, $pourcentage, 100);
    }
}