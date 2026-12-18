<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Calcul des prix et des montants du devis, en ariary entiers. */
final class Tarification
{
    /** Coefficient saisonnier en pourcentage pour une nuit donnée. */
    public static function coefficientSaison(string $nuit): int
    {
        $moisJour = substr($nuit, 5, 5);

        if (($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05') {
            return 150;
        }

        if (($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')) {
            return 120;
        }

        return 100;
    }

    public static function estHauteSaison(string $nuit): bool
    {
        return self::coefficientSaison($nuit) === 150;
    }

    /**
     * @return array{erreurs: list<string>, lignes: list<array{string, int|string}>, detail: list<array{string, int}>}
     */
    public static function calculer(PDO $db, array $demande, array $bungalow, string $jour): array
    {
        $arrivee = (string) $demande['arrivee'];
        $depart = (string) $demande['depart'];
        $nuits = Dates::nuits($arrivee, $depart);

        $minimum = self::nuitsMinimum($nuits);
        if (count($nuits) < $minimum) {
            return [
                'erreurs' => ['Ce séjour doit durer au moins ' . $minimum . ' nuit' . ($minimum > 1 ? 's' : '') . '.'],
                'lignes' => [],
                'detail' => [],
            ];
        }

        $detail = [];
        $sousTotal = 0;
        $hauteSaisonDansSejour = false;
        foreach ($nuits as $nuit) {
            $coefficientSaison = self::coefficientSaison($nuit);
            $coefficientWeekend = in_array((int) Dates::lire($nuit)->format('N'), [5, 6], true) ? 120 : 100;
            $prix = intdiv(
                (int) $bungalow['prix_base'] * $coefficientSaison * $coefficientWeekend + 5000,
                10000
            );
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
            $hauteSaisonDansSejour = $hauteSaisonDansSejour || $coefficientSaison === 150;
        }

        $nombreNuits = count($nuits);
        $longueDureePct = $nombreNuits >= 14 ? 15 : ($nombreNuits >= 7 ? 10 : 0);
        $sejoursTermines = self::compterSejoursTermines($db, (string) $demande['email'], $jour);
        $fidelitePct = $sejoursTermines >= 5 ? 8 : ($sejoursTermines >= 2 ? 5 : 0);
        if ($hauteSaisonDansSejour) {
            $fidelitePct = 0;
        }

        // En cas d'égalité, la remise de longue durée gagne.
        if ($longueDureePct >= $fidelitePct && $longueDureePct > 0) {
            $typeRemise = 'longue durée';
            $pourcentageRemise = $longueDureePct;
        } elseif ($fidelitePct > 0) {
            $typeRemise = 'fidélité';
            $pourcentageRemise = $fidelitePct;
        } else {
            $typeRemise = null;
            $pourcentageRemise = 0;
        }

        $remise = intdiv($sousTotal * $pourcentageRemise + 50, 100);
        $net = $sousTotal - $remise;
        $taxe = 2000 * (int) $demande['adultes'] * min(7, $nombreNuits);
        $total = $net + $taxe;

        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        if ($joursAvantArrivee < 7) {
            $acompte = $net;
        } else {
            // 30 % du net, arrondis au millier supérieur, plafonnés au net.
            $acompte = min($net, intdiv($net * 3 + 9999, 10000) * 1000);
        }

        $lignes = [
            ['Nombre de nuits', $nombreNuits . ' nuit' . ($nombreNuits > 1 ? 's' : '')],
            ['Sous-total des nuits', $sousTotal],
            [
                $typeRemise === null ? 'Remise' : 'Remise — ' . $typeRemise . ' (' . $pourcentageRemise . ' %)',
                $typeRemise === null ? 'Aucune' : -$remise,
            ],
            ['Net après remise', $net],
            ['Taxe de séjour (à payer sur place)', $taxe],
            ['Total', $total],
            ['Acompte à verser en ligne', $acompte],
        ];

        return ['erreurs' => [], 'lignes' => $lignes, 'detail' => $detail];
    }

    /** @param list<string> $nuits */
    private static function nuitsMinimum(array $nuits): int
    {
        $noelNouvelAn = false;
        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5, 5);
            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                $noelNouvelAn = true;
            }
            $hauteSaison = $hauteSaison || self::estHauteSaison($nuit);
        }

        if ($noelNouvelAn) {
            return 5;
        }
        return $hauteSaison ? 3 : 1;
    }

    private static function compterSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $requete = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND LOWER(TRIM(email)) = :email"
        );
        $requete->execute([
            'jour' => $jour,
            'email' => strtolower(trim($email)),
        ]);
        return (int) $requete->fetchColumn();
    }
}
