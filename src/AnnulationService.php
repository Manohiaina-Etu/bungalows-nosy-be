<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

/** Annule logiquement une réservation et calcule les montants à régulariser. */
final class AnnulationService
{
    /**
     * @return array{erreurs: list<string>, penalite: int|null, remboursement: int|null, reste_du: int|null}
     */
    public static function annuler(PDO $db, int $id, string $dateAnnulation): array
    {
        if (Dates::lire($dateAnnulation) === null) {
            return self::refus('La date d’annulation doit être une vraie date au format AAAA-MM-JJ.');
        }

        $transactionOuverte = false;
        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
            $requete->execute(['id' => $id]);
            $reservation = $requete->fetch();
            if ($reservation === false) {
                return self::refuserDansTransaction($db, $transactionOuverte, 'Réservation inconnue.');
            }
            if ($reservation['statut'] === 'ANNULEE') {
                return self::refuserDansTransaction($db, $transactionOuverte, 'Cette réservation est déjà annulée.');
            }
            if ($dateAnnulation >= $reservation['depart']) {
                return self::refuserDansTransaction($db, $transactionOuverte, 'Un séjour ne peut pas être annulé le jour du départ ou après.');
            }

            $joursAvant = Dates::ecartJours($dateAnnulation, (string) $reservation['arrivee']);
            $hauteSaison = Tarification::estHauteSaison((string) $reservation['arrivee']);
            $pourcentage = self::pourcentagePenalite($joursAvant, $hauteSaison);
            $penalite = intdiv((int) $reservation['net'] * $pourcentage + 50, 100);
            $remboursement = max(0, (int) $reservation['verse'] - $penalite);
            $resteDu = max(0, $penalite - (int) $reservation['verse']);

            $maj = $db->prepare(
                "UPDATE reservation
                 SET statut = 'ANNULEE', penalite = :penalite,
                     remboursement = :remboursement, annulee_le = :annulee_le
                 WHERE id = :id AND statut = 'CONFIRMEE'"
            );
            $maj->execute([
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'annulee_le' => $dateAnnulation,
                'id' => $id,
            ]);
            if ($maj->rowCount() !== 1) {
                return self::refuserDansTransaction($db, $transactionOuverte, 'La réservation a déjà été annulée.');
            }

            $db->exec('COMMIT');
            $transactionOuverte = false;
            return [
                'erreurs' => [],
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'reste_du' => $resteDu,
            ];
        } catch (Throwable $e) {
            if ($transactionOuverte) {
                try {
                    $db->exec('ROLLBACK');
                } catch (Throwable) {
                    // Préserve l'exception d'origine si le rollback échoue aussi.
                }
            }
            throw $e;
        }
    }

    private static function pourcentagePenalite(int $joursAvant, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            if ($joursAvant >= 28) return 0;
            if ($joursAvant >= 14) return 30;
            if ($joursAvant >= 4) return 70;
            return 100;
        }

        if ($joursAvant >= 14) return 0;
        if ($joursAvant >= 7) return 30;
        if ($joursAvant >= 2) return 70;
        return 100;
    }

    private static function refuserDansTransaction(PDO $db, bool &$transactionOuverte, string $message): array
    {
        $db->exec('ROLLBACK');
        $transactionOuverte = false;
        return self::refus($message);
    }

    private static function refus(string $message): array
    {
        return ['erreurs' => [$message], 'penalite' => null, 'remboursement' => null, 'reste_du' => null];
    }
}
