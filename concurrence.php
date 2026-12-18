<?php
declare(strict_types=1);

use Bungalows\Disponibilite;
use Bungalows\ReservationService;

require __DIR__ . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Lance ce script depuis le terminal : php concurrence.php\n");
    exit(1);
}

$fichier = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
if ($fichier === false) {
    fwrite(STDERR, "Impossible de créer la base SQLite temporaire.\n");
    exit(1);
}

$ouvrir = static function (string $chemin): PDO {
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 150');
    return $db;
};

$db1 = null;
$db2 = null;
$exitCode = 0;
try {
    $db1 = $ouvrir($fichier);
    $db2 = $ouvrir($fichier);
    $racine = __DIR__;
    $db1->exec(file_get_contents($racine . '/schema.sql'));
    $db1->exec(file_get_contents($racine . '/seed.sql'));

    $demande = [
        'id_bungalow' => 1,
        'nom_client' => 'Client démonstration',
        'email' => 'concurrence@example.mg',
        'arrivee' => '2028-04-03',
        'depart' => '2028-04-04',
        'adultes' => 2,
        'enfants' => 0,
    ];
    $jour = '2028-01-01';

    echo "Démonstration de concurrence avec deux connexions SQLite\n\n";
    echo "(a) Sans verrou\n";
    $libre1 = Disponibilite::estLibre($db1, 1, $demande['arrivee'], $demande['depart']);
    $libre2 = Disponibilite::estLibre($db2, 1, $demande['arrivee'], $demande['depart']);
    echo 'Connexion 1 voit le bungalow libre : ' . ($libre1 ? 'oui' : 'non') . "\n";
    echo 'Connexion 2 voit le bungalow libre : ' . ($libre2 ? 'oui' : 'non') . "\n";
    if ($libre1 && $libre2) {
        foreach ([[$db1, 'Client A', 'client-a@example.mg'], [$db2, 'Client B', 'client-b@example.mg']] as [$connexion, $nom, $email]) {
            $commande = $connexion->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES (1, :nom, :email, :arrivee, :depart, 2, 0,
                         'CONFIRMEE', 120000, 4000, 36000, :jour)"
            );
            $commande->execute([
                'nom' => $nom,
                'email' => $email,
                'arrivee' => $demande['arrivee'],
                'depart' => $demande['depart'],
                'jour' => $jour,
            ]);
        }
    }
    $compter = $db1->prepare(
        "SELECT COUNT(*) FROM reservation
         WHERE id_bungalow = 1 AND statut = 'CONFIRMEE'
           AND arrivee < :depart AND depart > :arrivee"
    );
    $compter->execute(['depart' => $demande['depart'], 'arrivee' => $demande['arrivee']]);
    $sansVerrou = (int) $compter->fetchColumn();
    echo "Réservations confirmées qui se chevauchent après les deux insertions : {$sansVerrou}\n";

    $db1->exec('DELETE FROM reservation WHERE email IN (\'client-a@example.mg\', \'client-b@example.mg\')');

    echo "\n(b) Avec BEGIN IMMEDIATE et ReservationService\n";
    $db1->exec('BEGIN IMMEDIATE');
    $verrouPris = true;
    echo "Connexion 1 a pris le verrou d'écriture.\n";
    try {
        $db2->exec('BEGIN IMMEDIATE');
        $db2->exec('ROLLBACK');
        echo "ERREUR : la connexion 2 a obtenu le verrou simultanément.\n";
    } catch (PDOException $e) {
        echo "Connexion 2 ne peut pas écrire tant que le verrou est détenu (" . $e->getMessage() . ").\n";
    }

    $premiere = $db1->prepare(
        "INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
             statut, net, taxe, verse, cree_le)
         VALUES (1, 'Premier client', 'premier@example.mg', :arrivee, :depart, 2, 0,
                 'CONFIRMEE', 120000, 4000, 36000, :jour)"
    );
    $premiere->execute([
        'arrivee' => $demande['arrivee'],
        'depart' => $demande['depart'],
        'jour' => $jour,
    ]);
    $db1->exec('COMMIT');
    $verrouPris = false;
    echo "Connexion 1 a inséré la réservation et validé sa transaction.\n";

    $seconde = ReservationService::reserver($db2, $demande, $jour);
    echo 'ReservationService refuse la seconde demande : '
        . ($seconde['erreurs'] !== [] ? implode(' ', $seconde['erreurs']) : 'NON — ERREUR') . "\n";
    $compter->execute(['depart' => $demande['depart'], 'arrivee' => $demande['arrivee']]);
    echo 'Nombre final de réservations confirmées qui se chevauchent : '
        . (int) $compter->fetchColumn() . "\n";
} catch (Throwable $e) {
    if (isset($verrouPris) && $verrouPris && $db1 instanceof PDO) {
        try {
            $db1->exec('ROLLBACK');
        } catch (Throwable) {
            // Ignore un rollback devenu inutile pendant le nettoyage.
        }
    }
    fwrite(STDERR, 'Échec de la démonstration : ' . $e->getMessage() . "\n");
    $exitCode = 1;
} finally {
    $db1 = null;
    $db2 = null;
    @unlink($fichier);
    @unlink($fichier . '-journal');
    @unlink($fichier . '-wal');
    @unlink($fichier . '-shm');
}

if ($exitCode !== 0) {
    exit($exitCode);
}
