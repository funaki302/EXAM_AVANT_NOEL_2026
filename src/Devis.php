<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Devis
{
    /**
     * @param array{
     *   arrivee: string,
     *   depart: string,
     *   adultes: int,
     *   enfants?: int,
     *   email?: string
     * } $demande
     * @param array{
     *   id: int,
     *   nom: string,
     *   capacite: int,
     *   prix_base: int
     * } $bungalow
     * @return array{
     *   lignes: array<int, array{0: string, 1: string}>,
     *   detail: array<int, array{nuit: string, prix: int}>,
     *   reservable: bool,
     *   sous_total: int,
     *   remise: int,
     *   net: int,
     *   taxe: int,
     *   total: int,
     *   acompte: int
     * }
     */
    public static function calculer(PDO $db, array$demande, array $bungalow, string$jour): array
    {
        $arrivee = (string)$demande['arrivee'];
        $depart  = (string)$demande['depart'];
        $adultes = (int)$demande['adultes'];
        $enfants = (int) ($demande['enfants'] ?? 0);
        $email   = (string) ($demande['email'] ?? '');

        // 1. Nuits, détail et sous-total
        $detail = Tarif::detail((int)$bungalow['prix_base'], $arrivee, $depart);
        $nbNuits = count($detail);

        $sousTotal = 0;
        $uneNuitHaute = false;
        foreach ($detail as$ligne) {
            $nuit = (string) ($ligne['nuit'] ?? $ligne[0] ?? '');$prix = (int) ($ligne['prix'] ?? $ligne[1] ?? 0);
            $sousTotal +=$prix;

            if ($nuit !== '' && Saison::estHaute($nuit)) {$uneNuitHaute = true;
            }
        }

        // 2. Remise (sans cumul, fidélité exclue si au moins une nuit haute)
        $sejoursTermines = $email !== '' ? Client::sejoursTermines($db, $email,$jour) : 0;
        $choixRemise = Remise::choisir($nbNuits,$sejoursTermines, $uneNuitHaute);$remise = Remise::montant($sousTotal, (int)$choixRemise['pourcentage']);

        // 3. Net
        $net = $sousTotal -$remise;

        // 4. Taxe de séjour (R11) : 2 000 Ar * adultes * min(nbNuits, 7)
        $nuitsTaxables = min($nbNuits, 7);$taxe = 2000 * $adultes * $nuitsTaxables;

        // 5. Total
        $total = $net +$taxe;

        // 6. Acompte (R12) : net entier si < 7 jours, sinon 30 % arrondi au millier supérieur
        $joursAvant = Dates::ecartJours($jour,$arrivee);
        if ($joursAvant < 7) {
            $acompte =$net;
        } else {
            $acompte = intdiv($net * 30 + 99999, 100000) * 1000;
            if ($acompte >$net) {
                $acompte =$net;
            }
        }

        $libelleRemise =$choixRemise['type'] === null
            ? 'Aucune'
            : sprintf('%s (%d %%)', $choixRemise['type'],$choixRemise['pourcentage']);

        $lignes = [
            ['Bungalow', (string) $bungalow['nom']],
            ['Nombre de nuits', (string) $nbNuits],
            ['Sous-total', self::formaterAr($sousTotal)],
            ['Remise', $libelleRemise . ' : ' . self::formaterAr($remise)],
            ['Net (hors taxe)', self::formaterAr($net)],
            ['Taxe de séjour (sur place)', self::formaterAr($taxe)],
            ['Total', self::formaterAr($total)],
            ['Acompte à verser', self::formaterAr($acompte)],
        ];

        return [
            'lignes'     => $lignes,
            'detail'     => $detail,
            'reservable' => true,
            'sous_total' => $sousTotal,
            'remise'     => $remise,
            'net'        => $net,
            'taxe'       => $taxe,
            'total'      => $total,
            'acompte'    => $acompte,
        ];
    }

    private static function formaterAr(int $montant): string
    {
        return number_format($montant, 0, ',', ' ') . ' Ar';
    }
}