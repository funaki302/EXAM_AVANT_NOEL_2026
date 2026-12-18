<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Client
{
    public static function sejoursTermines(PDO $db, string $email, string $jour): int
    {
        $emailNormalise = strtolower(trim($email));

        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM reservation
            WHERE LOWER(TRIM(email)) = :email
              AND statut = 'CONFIRMEE'
              AND depart <= :jour
            SQL;

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':email' => $emailNormalise,
            ':jour'  => $jour,
        ]);

        return (int) $stmt->fetchColumn();
    }
}