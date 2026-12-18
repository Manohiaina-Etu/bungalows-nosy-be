# Journal de bord individuel

**Nom et prénom :** ANDRIANJAFIMAHALEO Manohiaina
**Numéro étudiant :** ETU1089
**Binôme avec :** Travail individuel

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12/2026, 15:20 | 1 | Validation des demandes et disponibilité : R1 à R4, requête de chevauchement, branchement de `POST /devis` | `fa2a2d6` | `php -l` réussi sur les trois fichiers PHP ; cas fonctionnels du guide `TEST-NIVEAU-1.md` OK | Implémentation assistée par Codex ; relecture des codes générés et fonctionnalités bien testé. |
| 2 | 18/12/2026, vers 16:24 | 2 | Calcul des devis : séjour minimal, saisons, week-end, remises, taxe et acompte (R5 à R12) | `e8b37d5` | `php -l` réussi sur `src/Tarification.php` et `public/index.php` ; scénarios de `TEST-NIVEAU-2.md` OK | Détail nuit par nuit et récapitulatif reliés à `POST /devis`. |
| 3 | 18/12/2026, vers 16:52 | 3 | Réservation sous `BEGIN IMMEDIATE`, annulation logique et calcul des pénalités (R13–R15), script de concurrence | À renseigner après le commit | `php -l` réussi sur `src/ReservationService.php`, `src/AnnulationService.php`, `public/index.php` et `concurrence.php` ; scénarios de `TEST-NIVEAU-3.md` et script à exécuter | La réservation refait les contrôles et enregistre devis et acompte dans la transaction. |

## Relectures croisées

Le projet est réalisé individuellement ; aucune relecture croisée de binôme n'a eu lieu.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | Non applicable (travail individuel) | — | — |
| 2 | Non applicable (travail individuel) | — | — |
| 3 | Non applicable (travail individuel) | — | — |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | À poser en fin de niveau |
| 2 | `niveau-2` | À poser en fin de niveau |
| 3 | `niveau-3` | À poser en fin de niveau |
