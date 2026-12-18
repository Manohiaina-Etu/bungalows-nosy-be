# Vérification manuelle — Niveau 1

Ce guide couvre les contrôles actuellement implémentés dans `POST /devis` : dates, capacité, durée maximale et disponibilité des bungalows.

## 1. Préparer l’application

Depuis la racine du projet :

```bash
composer install
php -S localhost:8000 -t public
```

Ouvrir ensuite <http://localhost:8000>. La base SQLite est créée automatiquement au premier accès.

Pour refaire les essais avec les données de démonstration d’origine, arrêter le serveur puis supprimer `data/bungalows.sqlite`. Le fichier sera recréé au prochain accès. Cette opération efface les réservations ajoutées pendant les essais.

Dans les essais ci-dessous, mettre la **date du jour (simulation)** à `2026-12-18`.

## 2. Contrôles de dates et de capacité

Pour chaque ligne, saisir les valeurs dans le formulaire et cliquer **Calculer le devis**.

| Cas | Bungalow | Arrivée → départ | Adultes / enfants | Résultat attendu |
|---|---|---|---:|---|
| 1 | Vanille | 2027-02-10 → 2027-02-13 | 2 / 4 | Demande acceptable : 4 places nécessaires pour 4 |
| 2 | Ylang | 2027-02-10 → 2027-02-13 | 2 / 1 | Refus de capacité : 3 places nécessaires pour 2 |
| 3 | Vanille | 2027-02-10 → 2027-02-13 | 2 / 5 | Refus de capacité : 5 places nécessaires pour 4 |
| 4 | Vanille | 2027-02-10 → 2027-02-13 | 0 / 1 | Refus : au moins un adulte |
| 5 | Vanille | 2027-02-10 → 2027-03-13 | 2 / 0 | Refus : séjour de plus de 30 nuits |
| 6 | Vanille | 2027-02-10 → 2027-02-10 | 2 / 0 | Refus : départ doit être après l’arrivée |
| 7 | Ylang | 2026-12-10 → 2026-12-12 | 2 / 0 | Refus : arrivée dans le passé |
| 8 | Ylang | 2027-02-10 → 2027-02-13 | 2 / 0 | Demande acceptable |

Les cas 2, 3, 4 et 5 peuvent être combinés pour vérifier que les refus de capacité, d’adulte et de durée s’affichent ensemble lorsque plusieurs s’appliquent.

## 3. Chevauchements avec les réservations existantes

Ces essais supposent une base de démonstration fraîche. Ylang est réservé du 10 au 14 janvier 2027 par Rakoto, puis du 14 au 16 janvier par Rasoa. Une période est considérée comme arrivée incluse et départ exclu.

| Cas | Bungalow | Arrivée → départ | Résultat attendu |
|---|---|---|---|
| 9 | Ylang | 2027-01-14 → 2027-01-16 | Refus : occupé par Rasoa |
| 10 | Ylang | 2027-01-13 → 2027-01-15 | Refus : une nuit en commun |
| 11 | Ylang | 2027-01-12 → 2027-01-16 | Refus : chevauchement |
| 12 | Ylang | 2027-01-16 → 2027-01-18 | Demande acceptable : arrivée le jour du départ précédent |

## 4. Chevauchements avec la fermeture

Vanille est fermé du 1er mars inclus au 8 mars exclu 2027.

| Cas | Bungalow | Arrivée → départ | Résultat attendu |
|---|---|---|---|
| 13 | Vanille | 2027-03-02 → 2027-03-04 | Refus : période fermée |
| 14 | Vanille | 2027-02-27 → 2027-03-01 | Demande acceptable : départ au début de la fermeture |
| 15 | Vanille | 2027-03-08 → 2027-03-10 | Demande acceptable : arrivée à la réouverture |

## 5. Date impossible

Le navigateur empêche généralement de saisir le 30 février dans un champ `type="date"`. Pour vérifier que le serveur rejette aussi cette valeur, lancer le serveur puis exécuter cette commande dans PowerShell :

```powershell
curl.exe -s -X POST http://localhost:8000/devis `
  -d "id_bungalow=2" `
  -d "nom_client=Test" `
  -d "email=test@example.mg" `
  -d "arrivee=2027-02-30" `
  -d "depart=2027-03-04" `
  -d "adultes=2" `
  -d "enfants=0" `
  -d "jour=2026-12-18"
```

Résultat attendu : la page affiche uniquement le refus indiquant que les dates doivent être de vraies dates au format `AAAA-MM-JJ`.

## 6. Consigner les résultats

| Cas | Réussi ? | Remarque |
|---|---|---|
| 1–8 | OK | |
| 9–12 | OK | |
| 13–15 | OK | |
| Date impossible | OK | |
