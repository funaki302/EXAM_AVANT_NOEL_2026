<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Reservation
{
    /**
     * @param array<string, mixed> $demande
     * @return array{
     *   erreurs?: array<int, string>,
     *   id?: int,
     *   devis?: array<string, mixed>
     * }
     */
    public static function reserver(PDO $db, array $demande, string $jour): array
    {
        // Verrou d'écriture pris DÈS LE DÉBUT (ne pas utiliser beginTransaction())
        $db->exec('BEGIN IMMEDIATE');

        try {
            // 1. On refait TOUS les contrôles (R1, R2, R3, R4, R7...)
            $refus = Controle::demande($db, $demande, $jour);
            if ($refus !== []) {
                $db->exec('ROLLBACK');
                return ['erreurs' => $refus];
            }

            // 2. Récupération du bungalow en base (ne jamais faire confiance aux champs cachés)
            $idBungalow = (int) ($demande['id_bungalow'] ?? 0);
            $stmtB = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
            $stmtB->execute([':id' => $idBungalow]);
            $bungalow = $stmtB->fetch(PDO::FETCH_ASSOC);

            if ($bungalow === false) {
                $db->exec('ROLLBACK');
                return ['erreurs' => ['Bungalow inexistant.']];
            }

            // 3. Recalcul complet du devis (R5 à R12)
            $devis = Devis::calculer($db, $demande, $bungalow, $jour);

            // 4. Insertion de la réservation (verse = acompte, statut = 'CONFIRMEE')
            $sql = <<<'SQL'
                INSERT INTO reservation (
                    id_bungalow, nom_client, email, arrivee, depart,
                    adultes, enfants, statut, net, taxe, verse, cree_le
                ) VALUES (
                    :id_bungalow, :nom_client, :email, :arrivee, :depart,
                    :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le
                )
                SQL;

            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':id_bungalow' => $idBungalow,
                ':nom_client'  => trim((string) ($demande['nom_client'] ?? '')),
                ':email'       => strtolower(trim((string) ($demande['email'] ?? ''))),
                ':arrivee'     => (string) $demande['arrivee'],
                ':depart'      => (string) $demande['depart'],
                ':adultes'     => (int) $demande['adultes'],
                ':enfants'     => (int) ($demande['enfants'] ?? 0),
                ':net'         => (int) $devis['net'],
                ':taxe'        => (int) $devis['taxe'],
                ':verse'       => (int) $devis['acompte'],
                ':cree_le'     => $jour,
            ]);

            $idReservation = (int) $db->lastInsertId();

            $db->exec('COMMIT');

            return [
                'id'    => $idReservation,
                'devis' => $devis,
            ];
        } catch (\Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }
    }
}