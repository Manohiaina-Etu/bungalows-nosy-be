# Vérification manuelle — Niveau 3 : réservation et annulation

Ce guide vérifie `POST /reserver`, `POST /annuler/@id` et la démonstration de concurrence.

## Préparation

Lancer le serveur depuis la racine du projet :

```bash
composer install
php -S localhost:8000 -t public
```

Ouvrir <http://localhost:8000>. Les cas utilisant des réservations de démonstration supposent une base initiale. Pour repartir de zéro, arrêter le serveur puis supprimer `data/bungalows.sqlite` ; cette action efface les réservations créées pendant les essais et la base sera réinitialisée au prochain accès.

## A. Créer et refuser une réservation

Régler la date du jour à `2026-12-18`.

1. Demander Vanille du `2027-02-10` au `2027-02-13`, deux adultes, client inconnu.
2. Cliquer sur **Calculer le devis**, puis **Réserver et verser l’acompte**.
3. Résultat attendu : message de réservation confirmée, statut `CONFIRMEE`, net enregistré à 576 000 Ar, taxe à 12 000 Ar et acompte/versé à 173 000 Ar.
4. Refaire exactement la même demande. Résultat attendu : refus car le bungalow est désormais occupé ; aucune seconde ligne confirmée n’est ajoutée.

## B. Annulation hors haute saison

Les essais suivants utilisent la réservation de démonstration de Rakoto : Ylang du 10 au 14 janvier 2027, net 456 000 Ar et acompte versé 137 000 Ar. Chaque essai de calcul doit partir d’une réservation encore confirmée ; après une annulation, la même période peut être réservée à nouveau.

| Date du jour / annulation | Jours avant l’arrivée | Pénalité attendue | Remboursement | Reste dû |
|---|---:|---:|---:|---:|
| 2026-12-27 | 14 | 0 Ar | 137 000 Ar | 0 Ar |
| 2027-01-03 | 7 | 136 800 Ar (30 %) | 200 Ar | 0 Ar |
| 2027-01-05 | 5 | 319 200 Ar (70 %) | 0 Ar | 182 200 Ar |

Après l’annulation, la ligne doit rester dans la liste avec le statut `ANNULEE`, la pénalité et le remboursement. La période doit être libérée pour une nouvelle réservation.

## C. Annulation en haute saison

Avec une date du jour simulée au `2026-12-18`, réserver Vanille du `2027-08-10` au `2027-08-15`, deux adultes, client inconnu. Résultat attendu à la réservation : net 1 458 000 Ar, taxe 20 000 Ar et acompte versé 438 000 Ar.

Annuler ensuite à chaque date ci-dessous. Recréer la réservation entre les cas, puisque chaque annulation est définitive.

| Date d’annulation | Jours avant l’arrivée | Pénalité attendue | Remboursement | Reste dû |
|---|---:|---:|---:|---:|
| 2027-07-13 | 28 | 0 Ar | 438 000 Ar | 0 Ar |
| 2027-07-28 | 13 | 1 020 600 Ar (70 %) | 0 Ar | 582 600 Ar |
| 2027-08-06 | 4 | 1 020 600 Ar (70 %) | 0 Ar | 582 600 Ar |
| 2027-08-07 | 3 | 1 458 000 Ar (100 %) | 0 Ar | 1 020 000 Ar |

Ces taux sont basés sur la haute saison de la **nuit d’arrivée**.

## D. Refus d’annulation

Vérifier ces cas avec des réservations en état adapté :

- Un identifiant inexistant (par exemple `999999`) est refusé.
- Après une annulation réussie, annuler à nouveau le même identifiant est refusé.
- Une date d’annulation égale au départ, ou postérieure au départ, est refusée.
- Une arrivée déjà dépassée mais un départ encore futur est annulable ; elle entraîne une pénalité de 100 %.

## E. Script de concurrence

Depuis la racine du projet, lancer :

```bash
php concurrence.php
```

Le script crée une base temporaire indépendante, utilise deux connexions SQLite et la supprime en fin de démonstration. Résultats attendus :

- Sans transaction, les deux connexions voient la même période libre et deux insertions produisent deux réservations qui se chevauchent.
- Avec `BEGIN IMMEDIATE`, la seconde connexion ne peut pas prendre le verrou pendant que la première le détient. Une fois la première validée, `ReservationService` refuse la seconde demande et il ne reste qu’une réservation pour cette période.

## Résultats des essais

| Groupe | Réussi ? | Remarque / écart constaté |
|---|---|---|
| A — Réservation et doublon | | |
| B — Annulation hors haute saison | | |
| C — Annulation haute saison | | |
| D — Refus d’annulation | | |
| E — Concurrence | | |
