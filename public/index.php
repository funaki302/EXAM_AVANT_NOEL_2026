<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\Controle;
use Bungalows\Dates;
use Bungalows\Devis;
use Bungalows\Recherche;
use Bungalows\Reservation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();
    $refus = Controle::demande($db, $saisie, $jour);
    if ($refus !== []) {
        page(['saisie' => $saisie, 'resultat' => ['erreurs' => $refus, 'reservable' => false]]);
        return;
    }
    $devis = Devis::calculer($db, $saisie, Controle::bungalow($db, $saisie['id_bungalow']), $jour);
    page(['saisie' => $saisie, 'resultat' => $devis]);
});

Flight::route('POST /recherche', function () {
    $d = Flight::request()->data;
    $r = Recherche::prochaineArrivee(Base::ouvrir(), (int) $d->r_bungalow, (int) $d->r_nuits, (string) $d->r_debut, jourDuFormulaire());
    $texte = isset($r['erreurs']) ? implode(' ', $r['erreurs'])
        : ($r['arrivee'] === null ? "Aucune arrivée libre pour {$d->r_nuits} nuits dans l'année qui suit le {$d->r_debut}."
        : "Prochaine arrivée libre pour {$d->r_nuits} nuits : {$r['arrivee']} (départ le " . Dates::ajouter($r['arrivee'], (int) $d->r_nuits) . ').');
    page(['message' => ['type' => isset($r['erreurs']) ? 'erreur' : 'ok', 'texte' => $texte]]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $r = Annulation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
    if (isset($r['erreurs'])) {
        page(['message' => ['type' => 'erreur', 'texte' => implode(' ', $r['erreurs'])]]);
        return;
    }
    $ar = fn (int $n) => number_format($n, 0, ',', ' ') . ' Ar';
    page(['message' => ['type' => 'ok', 'texte' => "Réservation n° {$r['id']} annulée ({$r['jours']} jours avant l'arrivée) : "
        . "pénalité {$r['pourcentage']} % = {$ar($r['penalite'])}, remboursement {$ar($r['remboursement'])}, reste dû {$ar($r['reste_du'])}."]]);

});


Flight::route('POST /reserver', function () {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();

    $r = Reservation::reserver($db, $saisie, $jour);

    if (!empty($r['erreurs'])) {
        page([
            'resultat' => [
                'erreurs'    => $r['erreurs'],
                'lignes'     => [],
                'detail'     => [],
                'reservable' => false,
            ],
            'message' => [
                'type'  => 'erreur',
                'texte' => 'La réservation n\'a pas pu être enregistrée.',
            ],
            'saisie' => $saisie,
        ]);
        return;
    }

    $acompteFormate = number_format((int) $r['devis']['acompte'], 0, ',', ' ') . ' Ar';

    page([
        // Réservation enregistrée : plus de bouton « Réserver » (un second clic donnerait « occupé »).
        'resultat' => ['reservable' => false] + $r['devis'],
        'message'  => [
            'type'  => 'ok',
            'texte' => sprintf(
                'Réservation n° %d enregistrée, acompte versé : %s.',
                $r['id'],
                $acompteFormate
            ),
        ],
        'saisie' => $saisie,
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
