<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

/** Crée une réservation en revalidant la demande sous verrou d'écriture. */
final class ReservationService
{
    /**
     * @return array{erreurs: list<string>, id: int|null, devis: array|null}
     */
    public static function reserver(PDO $db, array $demande, string $jour): array
    {
        $transactionOuverte = false;
        try {
            // SQLite prend son verrou d'écriture avant tout contrôle de disponibilité.
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            $validation = ValidationDemande::controler($db, $demande, $jour);
            if ($validation['erreurs'] !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $validation['erreurs'], 'id' => null, 'devis' => null];
            }

            $devis = Tarification::calculer($db, $demande, $validation['bungalow'], $jour);
            if ($devis['erreurs'] !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $devis['erreurs'], 'id' => null, 'devis' => null];
            }

            $montants = self::montants($devis['lignes']);
            $requete = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $requete->execute([
                'id_bungalow' => (int) $demande['id_bungalow'],
                'nom_client' => $demande['nom_client'],
                'email' => trim((string) $demande['email']),
                'arrivee' => $demande['arrivee'],
                'depart' => $demande['depart'],
                'adultes' => (int) $demande['adultes'],
                'enfants' => (int) $demande['enfants'],
                'net' => $montants['net'],
                'taxe' => $montants['taxe'],
                'verse' => $montants['acompte'],
                'cree_le' => $jour,
            ]);
            $id = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            $transactionOuverte = false;

            return ['erreurs' => [], 'id' => $id, 'devis' => $devis];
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

    /** Extrait les montants calculés du récapitulatif du devis. */
    private static function montants(array $lignes): array
    {
        $index = [
            'Net après remise' => 'net',
            'Taxe de séjour (à payer sur place)' => 'taxe',
            'Acompte à verser en ligne' => 'acompte',
        ];
        $montants = [];
        foreach ($lignes as [$libelle, $valeur]) {
            if (isset($index[$libelle]) && is_int($valeur)) {
                $montants[$index[$libelle]] = $valeur;
            }
        }
        return $montants;
    }
}
