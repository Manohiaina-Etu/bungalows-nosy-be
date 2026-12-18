# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIANJAFIMAHALEO Manohiaina
**Numéro étudiant :** ETU1089
**Binôme avec :** Travail individuel

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12/2026, vers 15h20 EAT | OpenAI Codex, GPT-6 | Analyse du projet, aide à l’architecture et implémentation du niveau 1 (`POST /devis`, validations R1–R4, disponibilité), puis rédaction du guide d’essai et aide pour la mise à jour des notes et journaux. | Proposition utilisée comme base de travail. | Aucune modification manuelle. Les codes générés sont assez courtes. | `php -l` réussi sur `public/index.php`, `src/Disponibilite.php` et `src/ValidationDemande.php`; `git diff --check` sans erreur. Les essais fonctionnels de `TEST-NIVEAU-1.md` sont OK. | `fa2a2d6` |
| 2 | 18/12/2026, vers 16h24 EAT | OpenAI Codex, GPT-6 | Implémentation du calcul de devis R5–R12 et création du guide manuel `TEST-NIVEAU-2.md`. | Proposition utilisée comme base de travail. | Aucune modification manuelle. Les codes générés relus et compris. | `php -l` réussi sur `src/Tarification.php` et `public/index.php`; `git diff --check` sans erreur. Les scénarios du guide niveau 2 passent. | `e8b37d5` |
| 3 | 18/12/2026, vers 16h52 EAT | OpenAI Codex, GPT-6 | Implémentation des routes de réservation et d’annulation, transactions SQLite, script de concurrence et guide `TEST-NIVEAU-3.md`. | Proposition utilisée comme base de travail. | | `php -l` réussi sur `src/ReservationService.php`, `src/AnnulationService.php`, `public/index.php` et `concurrence.php`; `git diff --check` sans erreur. Les essais fonctionnels et le script de concurrence ne sont pas encore exécutés. | À renseigner après le commit |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : à rédiger par l'étudiant après relecture.
2. Une chose comprise grâce à elle : à rédiger par l'étudiant.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : à rédiger par l'étudiant.

## Déclaration

- [ ] Ce journal est complet : le hash réel du commit et le bilan personnel restent à compléter.
- [ ] Je peux expliquer l'ensemble du code livré (à cocher après relecture personnelle).
