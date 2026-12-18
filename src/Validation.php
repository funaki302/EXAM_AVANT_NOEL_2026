<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Validation d'une demande de séjour (R1, R3, R4) et du numéro de bungalow.
 * Ne touche pas à la base : le bungalow est fourni (null s'il n'existe pas).
 */
final class Validation
{
    public const NUITS_MAX = 30;

    /**
     * Renvoie la liste des refus (textes), vide si la demande est valide.
     * $demande : id_bungalow, arrivee, depart, adultes, enfants. $jour : date du jour (AAAA-MM-JJ).
     */
    public static function verifier(array $demande, ?array $bungalow, string $jour): array
    {
        // Bungalow inexistant : rien d'autre n'a de sens (pas de capacité à comparer).
        if ($bungalow === null) {
            return ['Bungalow inconnu (n° ' . $demande['id_bungalow'] . ').'];
        }

        // R1 : des dates invalides, seul ce refus s'affiche.
        $refusDates = self::verifierDates($demande['arrivee'], $demande['depart'], $jour);
        if ($refusDates !== []) {
            return $refusDates;
        }

        // R4 et R3 : ces refus s'additionnent.
        $refus = [];
        $nuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
        if ($nuits > self::NUITS_MAX) {
            $refus[] = "Séjour trop long : $nuits nuits (" . self::NUITS_MAX . ' au plus).';
        }
        if ($demande['adultes'] < 1) {
            $refus[] = 'Il faut au moins un adulte.';
        }
        if ($demande['enfants'] < 0) {
            $refus[] = "Nombre d'enfants invalide.";
        } else {
            $places = self::places($demande['adultes'], $demande['enfants']);
            if ($places > (int) $bungalow['capacite']) {
                $refus[] = "Capacité dépassée : $places places pour {$bungalow['capacite']} dans {$bungalow['nom']}.";
            }
        }
        return $refus;
    }

    /** R3 : adultes + enfants / 2 arrondi à l'entier supérieur (deux enfants occupent une place). */
    public static function places(int $adultes, int $enfants): int
    {
        return $adultes + intdiv($enfants + 1, 2);
    }

    /** R1 : vraies dates, arrivée pas dans le passé, départ strictement après l'arrivée. */
    private static function verifierDates(string $arrivee, string $depart, string $jour): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Date invalide : utilisez de vraies dates au format AAAA-MM-JJ.'];
        }
        $refus = [];
        if ($arrivee < $jour) {
            $refus[] = "Arrivée dans le passé ($arrivee, nous sommes le $jour).";
        }
        if ($depart <= $arrivee) {
            $refus[] = "Le départ doit être strictement après l'arrivée.";
        }
        return $refus;
    }
}
