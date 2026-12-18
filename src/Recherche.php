<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Bonus A : première date d'arrivée libre pour un nombre de nuits consécutives. */
final class Recherche
{
    public const HORIZON_JOURS = 365;

    /**
     * Cherche, de $debut à $debut + 365 jours, la première arrivée pour laquelle
     * les $nbNuits nuits sont libres (réservations confirmées et fermetures, comme R2).
     * Renvoie ['erreurs' => [...]] si la demande est invalide, sinon ['arrivee' => date ou null] (null = aucune).
     */
    public static function prochaineArrivee(PDO $db, int $idBungalow, int $nbNuits, string $debut, string $jour): array
    {
        $erreurs = [];
        if (Controle::bungalow($db, $idBungalow) === null) {
            $erreurs[] = "Bungalow inconnu (n° $idBungalow).";
        }
        if ($nbNuits < 1 || $nbNuits > Validation::NUITS_MAX) {
            $erreurs[] = 'Nombre de nuits entre 1 et ' . Validation::NUITS_MAX . '.';
        }
        if (Dates::lire($debut) === null) {
            $erreurs[] = 'Date de début invalide.';
        } elseif ($debut < $jour) {
            $erreurs[] = "La date de début est dans le passé (nous sommes le $jour).";
        }
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs];
        }

        $fin = Dates::ajouter($debut, self::HORIZON_JOURS);
        for ($arrivee = $debut; $arrivee <= $fin; $arrivee = Dates::ajouter($arrivee, 1)) {
            if (Disponibilite::estLibre($db, $idBungalow, $arrivee, Dates::ajouter($arrivee, $nbNuits))) {
                return ['arrivee' => $arrivee];
            }
        }
        return ['arrivee' => null];
    }
}
