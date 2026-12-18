<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Annulation d'une réservation (R13, R14) : suppression logique, jamais de DELETE.
 * La date d'annulation (date du jour) est un paramètre.
 */
final class Annulation
{
    /**
     * R13 et R14 : pourcentage de pénalité (0, 30, 70 ou 100) selon les jours entre l'annulation et l'arrivée.
     * Si la nuit d'arrivée est de haute saison, les seuils sont doublés. Seule la nuit d'arrivée compte.
     */
    public static function bareme(string $arrivee, string $jourAnnulation): int
    {
        $jours = Dates::ecartJours($jourAnnulation, $arrivee); // négatif si l'arrivée est dépassée
        $k = Saison::estHaute($arrivee) ? 2 : 1;

        if ($jours >= 14 * $k) {
            return 0;
        }
        if ($jours >= 7 * $k) {
            return 30;
        }
        if ($jours >= 2 * $k) {
            return 70;
        }
        return 100;
    }

    /**
     * Annule la réservation $id à la date $jour.
     * Renvoie ['erreurs' => [...]] en cas de refus, sinon le détail du calcul.
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return ['erreurs' => ["Date d'annulation invalide."]];
        }

        $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->execute(['id' => $id]);
        $reservation = $requete->fetch();

        // Refus prévus par l'énoncé (section 2.4).
        if ($reservation === false) {
            return ['erreurs' => ["Réservation n° $id inconnue."]];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['erreurs' => ["La réservation n° $id est déjà annulée."]];
        }
        if ($jour >= $reservation['depart']) {
            return ['erreurs' => ["La réservation n° $id ne peut plus être annulée : séjour terminé (départ le {$reservation['depart']})."]];
        }

        $net = (int) $reservation['net'];
        $verse = (int) $reservation['verse'];
        $pourcentage = self::bareme($reservation['arrivee'], $jour);
        $penalite = Argent::arrondi($net, $pourcentage, 100);
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        // Suppression logique : la ligne reste, avec la pénalité, le remboursement et la date.
        // « AND statut = 'CONFIRMEE' » évite d'annuler deux fois si deux demandes se croisent.
        $maj = $db->prepare(
            "UPDATE reservation
                SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
              WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $maj->execute(['penalite' => $penalite, 'remboursement' => $remboursement, 'jour' => $jour, 'id' => $id]);
        if ($maj->rowCount() !== 1) {
            return ['erreurs' => ["La réservation n° $id est déjà annulée."]];
        }

        return [
            'id' => $id,
            'jours' => Dates::ecartJours($jour, $reservation['arrivee']),
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }
}
