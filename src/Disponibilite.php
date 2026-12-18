<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Vérifie en une requête si les nuits demandées sont libres. */
final class Disponibilite
{
    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservation = null
    ): bool {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM (
                SELECT id
                FROM reservation
                WHERE id_bungalow = :id_reservation
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart_reservation
                  AND depart > :arrivee_reservation
                  AND (:ignorer_absent = 1 OR id <> :ignorer_id)
                UNION ALL
                SELECT id
                FROM fermeture
                WHERE id_bungalow = :id_fermeture
                  AND debut < :depart_fermeture
                  AND fin > :arrivee_fermeture
            ) AS conflits
            SQL;

        $requete = $db->prepare($sql);
        $requete->execute([
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'ignorer_absent' => $ignorerReservation === null ? 1 : 0,
            'ignorer_id' => $ignorerReservation ?? 0,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ]);

        return (int) $requete->fetchColumn() === 0;
    }
}
