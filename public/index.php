<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\AnnulationService;
use Bungalows\ReservationService;
use Bungalows\Tarification;
use Bungalows\ValidationDemande;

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

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    $validation = ValidationDemande::controler($db, $saisie, $jour);
    $erreurs = $validation['erreurs'];
    $lignes = [];
    $detail = [];

    if ($erreurs === []) {
        $devis = Tarification::calculer($db, $saisie, $validation['bungalow'], $jour);
        $erreurs = $devis['erreurs'];
        $lignes = $devis['lignes'];
        $detail = $devis['detail'];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => ['erreurs' => $erreurs, 'lignes' => $lignes, 'detail' => $detail, 'reservable' => $erreurs === []],
        'message' => $erreurs === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
            : null,
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();

    try {
        $resultat = ReservationService::reserver(Base::ouvrir(), $saisie, $jour);
        if ($resultat['erreurs'] !== []) {
            page([
                'saisie' => $saisie,
                'jour' => $jour,
                'resultat' => ['erreurs' => $resultat['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false],
            ]);
            return;
        }

        page([
            'jour' => $jour,
            'message' => ['type' => 'ok', 'texte' => 'Réservation n°' . $resultat['id'] . ' confirmée. L’acompte a été enregistré comme versé.'],
        ]);
    } catch (Throwable $e) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'La réservation n’a pas pu être enregistrée. Réessaie après avoir vérifié la disponibilité.'],
        ]);
    }
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();

    try {
        $resultat = AnnulationService::annuler(Base::ouvrir(), (int) $id, $jour);
        if ($resultat['erreurs'] !== []) {
            page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => implode(' ', $resultat['erreurs'])]]);
            return;
        }

        $ar = fn (int $montant): string => number_format($montant, 0, ',', ' ') . ' Ar';
        page([
            'jour' => $jour,
            'message' => [
                'type' => 'ok',
                'texte' => 'Annulation enregistrée. Pénalité : ' . $ar($resultat['penalite'])
                    . ' ; remboursement : ' . $ar($resultat['remboursement'])
                    . ' ; reste dû : ' . $ar($resultat['reste_du']) . '.',
            ],
        ]);
    } catch (Throwable $e) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'L’annulation n’a pas pu être enregistrée.']]);
    }
});

Flight::start();
