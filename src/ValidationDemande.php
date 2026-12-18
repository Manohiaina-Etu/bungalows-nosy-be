<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Règles de validation du niveau 1. */
final class ValidationDemande
{
    /** @return array{erreurs: list<string>, bungalow: array|null} */
    public static function controler(PDO $db, array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        // Une date invalide est le seul refus affiché pour cette demande.
        if ($dateArrivee === null || $dateDepart === null) {
            return ['erreurs' => ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'], 'bungalow' => null];
        }

        $erreurs = [];
        if ($arrivee < $jour) {
            $erreurs[] = 'La date d’arrivée ne peut pas être dans le passé.';
        }
        if ($depart <= $arrivee) {
            $erreurs[] = 'La date de départ doit être après la date d’arrivée.';
        }

        $bungalowRequete = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $bungalowRequete->execute(['id' => (int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $bungalowRequete->fetch() ?: null;
        if ($bungalow === null) {
            $erreurs[] = 'Le bungalow demandé n’existe pas.';
        }

        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);
        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit compter au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }
        if ($depart > $arrivee && Dates::ecartJours($arrivee, $depart) > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }
        if ($bungalow !== null && $adultes >= 0 && $enfants >= 0) {
            $places = $adultes + intdiv($enfants + 1, 2);
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = 'La capacité du bungalow est dépassée (' . $places . ' places nécessaires pour ' . $bungalow['capacite'] . ').';
            }
        }

        // Disponibilité seulement après les contrôles de cohérence du séjour.
        if ($erreurs === [] && !Disponibilite::estLibre(
            $db,
            (int) $bungalow['id'],
            $arrivee,
            $depart
        )) {
            $erreurs[] = 'Le bungalow n’est pas disponible pour ces dates.';
        }

        return ['erreurs' => $erreurs, 'bungalow' => $bungalow];
    }
}
