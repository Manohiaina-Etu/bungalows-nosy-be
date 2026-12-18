# Vérification manuelle — Niveau 2 : calcul des devis

Ce guide vérifie le séjour minimal (R7) et le calcul du devis (R5 à R12) via le formulaire `POST /devis`.

## Préparation

1. Démarrer l’application depuis la racine du projet :

   ```bash
   composer install
   php -S localhost:8000 -t public
   ```

2. Ouvrir <http://localhost:8000>.
3. Utiliser une base issue des données de démonstration initiales. Les essais supposent qu’aucune réservation supplémentaire ne bloque les dates indiquées. Réinitialiser la base, arrêter le serveur puis supprimer `data/bungalows.sqlite` ; cela efface les réservations ajoutées et recrée les données initiales au prochain accès.
4. Pour tous les essais sauf G, régler la **date du jour (simulation)** à `2026-12-18`.
5. Pour chaque cas, saisir les données, cliquer **Calculer le devis**, puis comparer le récapitulatif et le détail des nuits avec les résultats attendus. Les clients inconnus peuvent utiliser `inconnu@example.mg`.

Le bouton de réservation n’est pas encore actif au niveau 2 : ces essais portent sur le devis seulement.

## A. Prix par nuit, saison et week-end

| Cas | Bungalow | Séjour | Résultat attendu |
|---|---|---|---|
| A1 | Vanille | 2027-02-04 → 2027-02-05 | 1 nuit basse saison, jeudi : 180 000 Ar |
| A2 | Vanille | 2027-02-05 → 2027-02-06 | 1 nuit basse saison, vendredi : 216 000 Ar |
| A3 | Vanille | 2027-07-16 → 2027-07-17 | 1 nuit haute saison, vendredi : 324 000 Ar |

Le détail nuit par nuit permet de vérifier chaque prix. Le cas A3 combine le coefficient haute saison de 150 % et le coefficient week-end de 120 %.

## B. Séjour minimal

Pour ces cas, choisir Vanille et le client inconnu.

| Cas | Séjour | Résultat attendu |
|---|---|---|
| B1 | 2027-12-24 → 2027-12-27 | Refus : au moins 5 nuits, car une nuit tombe dans la période du 24 décembre au 1er janvier inclus. |
| B2 | 2027-07-14 → 2027-07-16 | Refus : au moins 3 nuits, car la nuit du 15 juillet est de haute saison. |
| B3 | 2027-12-20 → 2027-12-23 | Devis accepté : ces 3 nuits sont en haute saison, le minimum est donc de 3 nuits ; elles ne tombent pas dans la période Noël/Nouvel An qui exigerait 5 nuits. |

## C. Remise longue durée et fidélité

Deux adultes, sauf indication contraire. Les réservations de démonstration fournissent cinq séjours terminés à Faly et deux à Rakoto à la date du 18 décembre 2026.

| Cas | Bungalow, séjour, client | Résultat attendu |
|---|---|---|
| C1 | Vanille, 2027-02-04 → 2027-02-07, inconnu | 3 nuits ; sous-total 612 000 Ar ; aucune remise ; net 612 000 Ar ; taxe 12 000 Ar ; acompte 184 000 Ar. |
| C2 | Vanille, 2027-02-08 → 2027-02-15, inconnu | 7 nuits ; sous-total 1 332 000 Ar ; longue durée 10 % (133 200 Ar) ; net 1 198 800 Ar ; taxe 28 000 Ar ; acompte 360 000 Ar. |
| C3 | Même demande que C2, `faly@exemple.mg` | Même résultat que C2 : la remise longue durée de 10 % est supérieure à la fidélité de 8 %. Les remises ne se cumulent pas. |
| C4 | Vanille, 2027-02-08 → 2027-02-13, `faly@exemple.mg`, 3 adultes + 1 enfant | 5 nuits ; sous-total 936 000 Ar ; fidélité 8 % (74 880 Ar) ; net 861 120 Ar ; taxe 30 000 Ar ; acompte 259 000 Ar. |
| C5 | Même séjour que C4, `rakoto@exemple.mg`, 2 adultes | Sous-total 936 000 Ar ; fidélité 5 % (46 800 Ar) ; net 889 200 Ar ; taxe 20 000 Ar ; acompte 267 000 Ar. |
| C6 | Vanille, 2027-07-13 → 2027-07-18, `faly@exemple.mg` | 5 nuits ; sous-total 1 350 000 Ar ; aucune remise car le séjour comprend des nuits de haute saison ; net 1 350 000 Ar ; taxe 20 000 Ar ; acompte 405 000 Ar. |

Pour contrôler la normalisation de l’adresse, refaire C4 avec l’adresse entourée d’espaces et/ou en majuscules, par exemple `  FALY@EXEMPLE.MG  `. Le résultat de fidélité doit rester le même.

## D. Taxe plafonnée aux sept premières nuits

Choisir Baobab, du `2027-03-01` au `2027-03-15`, deux adultes et un client inconnu.

Résultat attendu : 14 nuits, sous-total 3 700 000 Ar, remise longue durée de 15 % (555 000 Ar), net 3 145 000 Ar, taxe 28 000 Ar, acompte 944 000 Ar. La taxe correspond uniquement à `2 adultes × 7 nuits × 2 000 Ar`.

## E. Acompte exigé à moins de sept jours

Choisir Baobab, du `2027-03-01` au `2027-03-11`, deux adultes, client inconnu, et régler la date simulée au `2027-02-26`.

Résultat attendu : 10 nuits, sous-total 2 600 000 Ar, remise longue durée 10 % (260 000 Ar), net 2 340 000 Ar, taxe 28 000 Ar et acompte égal au net, soit 2 340 000 Ar, car l’arrivée est dans moins de sept jours.

## F. Séjour à cheval sur deux années

Choisir Vanille, du `2027-12-28` au `2028-01-03`, deux adultes et deux enfants, client inconnu. Revenir à la date simulée du `2026-12-18`.

Résultat attendu : 6 nuits, sous-total 1 728 000 Ar, aucune remise, net 1 728 000 Ar, taxe 24 000 Ar et acompte 519 000 Ar. Les nuits de vendredi et samedi sont majorées en plus de la haute saison.

## Contrôle final

- Le récapitulatif affiche le nombre de nuits, le sous-total, la remise, le net, la taxe, le total et l’acompte.
- La taxe est indiquée comme payable sur place ; elle n’est pas déduite de l’acompte.
- Le détail nuit par nuit affiche chaque nuit de l’arrivée incluse au départ exclu, sans ligne pour la date de départ.
- Les calculs correspondent aux montants attendus au ariary près, sans décimales.

## Résultats des essais

| Groupe | Réussi ? |
|---|---|
| A — Prix par nuit | OK |
| B — Séjour minimal | OK |
| C — Remises | OK |
| D — Taxe | OK |
| E — Acompte proche de l’arrivée | OK |
| F — Passage au Nouvel An | OK |
