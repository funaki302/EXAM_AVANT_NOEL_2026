<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Reservation;

$racine = __DIR__;
$schemaPath = $racine . '/schema.sql';
$seedPath = $racine . '/seed.sql';
$dbPath = $racine . '/data/concurrence.sqlite';

function recréerBase(string $dbPath, string $schemaPath, string $seedPath): PDO
{
    $dir = dirname($dbPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    foreach ([$dbPath, $dbPath . '-wal', $dbPath . '-shm', $dbPath . '-journal'] as $fichier) {
        if (file_exists($fichier)) {
            unlink($fichier);
        }
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 1,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec((string) file_get_contents($schemaPath));
    $pdo->exec((string) file_get_contents($seedPath));

    return $pdo;
}

function ouvrirConnexion(string $dbPath): PDO
{
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 1,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    return $pdo;
}

$arrivee = '2027-08-10';
$depart = '2027-08-15';
$jour = '2026-12-18';
$idBungalow = 2; // Vanille

echo "=== (a) Sans verrou : vérification puis insertion ===\n";
recréerBase($dbPath, $schemaPath, $seedPath);

$c1 = ouvrirConnexion($dbPath);
$c2 = ouvrirConnexion($dbPath);

$libre1 = Disponibilite::estLibre($c1, $idBungalow, $arrivee, $depart);
$libre2 = Disponibilite::estLibre($c2, $idBungalow, $arrivee, $depart);
echo 'C1 libre=' . ($libre1 ? 'oui' : 'non') . ', C2 libre=' . ($libre2 ? 'oui' : 'non') . "\n";

$sqlInsert = <<<'SQL'
    INSERT INTO reservation (
        id_bungalow, nom_client, email, arrivee, depart,
        adultes, enfants, statut, net, taxe, verse, cree_le
    ) VALUES (
        :id_bungalow, :nom_client, :email, :arrivee, :depart,
        :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le
    )
    SQL;

$params1 = [
    ':id_bungalow' => $idBungalow,
    ':nom_client' => 'Client 1',
    ':email' => 'c1@exemple.mg',
    ':arrivee' => $arrivee,
    ':depart' => $depart,
    ':adultes' => 2,
    ':enfants' => 0,
    ':net' => 1458000,
    ':taxe' => 20000,
    ':verse' => 438000,
    ':cree_le' => $jour,
];
$params2 = [
    ':id_bungalow' => $idBungalow,
    ':nom_client' => 'Client 2',
    ':email' => 'c2@exemple.mg',
    ':arrivee' => $arrivee,
    ':depart' => $depart,
    ':adultes' => 2,
    ':enfants' => 0,
    ':net' => 1458000,
    ':taxe' => 20000,
    ':verse' => 438000,
    ':cree_le' => $jour,
];

$c1->prepare($sqlInsert)->execute($params1);
$c2->prepare($sqlInsert)->execute($params2);

$nbSansVerrou = (int) $c1->query(
    "SELECT COUNT(*) FROM reservation WHERE id_bungalow = 2 AND statut = 'CONFIRMEE' AND arrivee = '2027-08-10' AND depart = '2027-08-15'"
)->fetchColumn();
echo "Résultat (a) : {$nbSansVerrou} réservations sur la même période : double réservation\n\n";

unset($c1, $c2);

echo "=== (b) Avec Reservation::reserver (BEGIN IMMEDIATE) ===\n";
recréerBase($dbPath, $schemaPath, $seedPath);

$c1 = ouvrirConnexion($dbPath);
$c2 = ouvrirConnexion($dbPath);

// C1 prend le verrou d'écriture immédiatement et laisse la transaction ouverte
$c1->exec('BEGIN IMMEDIATE');
echo "C1 : BEGIN IMMEDIATE actif (verrou pris)\n";

$demandeC2 = [
    'id_bungalow' => $idBungalow,
    'nom_client' => 'Client 2',
    'email' => 'c2@exemple.mg',
    'arrivee' => $arrivee,
    'depart' => $depart,
    'adultes' => 2,
    'enfants' => 0,
];

echo "C2 : tentative Reservation::reserver pendant le verrou de C1...\n";
try {
    $resBloquee = Reservation::reserver($c2, $demandeC2, $jour);
    echo 'C2 : inattendu -> ' . json_encode($resBloquee, JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    echo 'C2 : bloquée comme attendu (' . $e->getMessage() . ")\n";
}

// C1 insère sa réservation et valide
$c1->prepare($sqlInsert)->execute($params1);
$c1->exec('COMMIT');
echo "C1 : réservation insérée et COMMIT effectué\n";

// C2 réessaie maintenant que le verrou est libéré
$resApres = Reservation::reserver($c2, $demandeC2, $jour);
echo 'C2 après COMMIT : ' . json_encode($resApres, JSON_UNESCAPED_UNICODE) . "\n";

$nbAvecVerrou = (int) $c2->query(
    "SELECT COUNT(*) FROM reservation WHERE id_bungalow = 2 AND statut = 'CONFIRMEE' AND arrivee = '2027-08-10' AND depart = '2027-08-15'"
)->fetchColumn();
echo "Résultat (b) : {$nbAvecVerrou} réservation confirmée sur la période\n";