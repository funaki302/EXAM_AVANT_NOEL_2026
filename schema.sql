<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public static function conflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorer = null
    ): int {
        $sql = <<<'SQL'
            SELECT
              (
                SELECT COUNT(*)
                FROM reservation
                WHERE id_bungalow = :b1
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :dep1
                  AND depart > :arr1
                  AND (:ign1 IS NULL OR id <> :ign2)
              ) + (
                SELECT COUNT(*)
                FROM fermeture
                WHERE id_bungalow = :b2
                  AND debut < :dep2
                  AND fin > :arr2
              ) AS nb_conflits
            SQL;

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':b1'   => $idBungalow,
            ':dep1' => $depart,
            ':arr1' => $arrivee,
            ':ign1' => $ignorer,
            ':ign2' => $ignorer,
            ':b2'   => $idBungalow,
            ':dep2' => $depart,
            ':arr2' => $arrivee,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorer = null
    ): bool {
        return self::conflits($db, $idBungalow, $arrivee, $depart, $ignorer) === 0;
    }
}