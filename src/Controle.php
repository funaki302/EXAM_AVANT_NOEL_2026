<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Enchaîne tous les contrôles d'une demande, dans l'ordre de l'énoncé (section 2.4).
 * Sert à la route POST /devis et à la réservation (POST /reserver).
 */
final class Controle
{
    /** Renvoie la liste des refus (textes), vide si la demande est acceptable. */
    public static function demande(PDO $db, array $demande, string $jour): array
    {
        // 1. Validation (R1, R3, R4) : si la demande n'est pas valide, on s'arrête là.
        $refus = Validation::verifier($demande, self::bungalow($db, $demande['id_bungalow']), $jour);
        if ($refus !== []) {
            return $refus;
        }

        // 2. Demande valide : séjour minimal (R7, niveau 2) et disponibilité (R2).
        //    Ces deux refus peuvent s'afficher ensemble.
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $minimum = Tarif::sejourMinimal($nuits);
        if (count($nuits) < $minimum) {
            $refus[] = "Séjour minimal : $minimum nuits pour ces dates (demande : " . count($nuits) . ').';
        }
        if (!Disponibilite::estLibre($db, $demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
            $refus[] = 'Bungalow occupé sur cette période (réservation ou fermeture).';
        }
        return $refus;
    }

    /** Le bungalow demandé, ou null s'il n'existe pas. */
    public static function bungalow(PDO $db, int $id): ?array
    {
        $requete = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne === false ? null : $ligne;
    }
}
