<?php
declare(strict_types=1);

namespace Bungalows;

/** Prix des nuits (R5, R6) et séjour minimal (R7). Montants entiers, en ariary. */
final class Tarif
{
    public const WEEKEND = 120;   // vendredi et samedi : +20 %
    public const SEMAINE = 100;

    /** R6 : prix d'une nuit = base × saison% × week-end% / 10 000, arrondi à l'ariary le plus proche. */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        return Argent::arrondi($prixBase, Saison::coefficient($nuit) * self::weekend($nuit), 10000);
    }

    /** Détail nuit par nuit, au format de la vue : [[nuit, prix], ...]. */
    public static function detail(int $prixBase, string $arrivee, string $depart): array
    {
        $detail = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $detail[] = [$nuit, self::prixNuit($prixBase, $nuit)];
        }
        return $detail;
    }

    /**
     * R7 : nombre minimal de nuits. 5 si une nuit tombe du 24 décembre au 1er janvier (inclus),
     * sinon 3 si une nuit est de haute saison, sinon 1. La plus forte exigence s'applique.
     */
    public static function sejourMinimal(array $nuits): int
    {
        $minimum = 1;
        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5);
            if ($md >= '12-24' || $md === '01-01') {
                return 5; // on ne peut pas exiger plus : inutile de continuer
            }
            if (Saison::estHaute($nuit)) {
                $minimum = 3; // pas de return : une nuit de Noël peut encore venir plus loin
            }
        }
        return $minimum;
    }

    /** 120 pour les nuits du vendredi et du samedi, 100 sinon. */
    private static function weekend(string $nuit): int
    {
        $jour = (int) Dates::lire($nuit)->format('N'); // 1 = lundi … 7 = dimanche
        return ($jour === 5 || $jour === 6) ? self::WEEKEND : self::SEMAINE;
    }
}
