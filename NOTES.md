# Notes du projet

**Étudiant :** ANDRIANJAFIMAHALEO Manohiaina (`ETU1089`)<br>
**Groupe / classe :** P18 / A<br>
**Organisation :** travail individuel

## Répartition du travail

| Niveau | Travail réalisé |
|---|---|
| 1 | Étudiant seul : validation des demandes et contrôle de disponibilité (implémentés) |
| 2 | Étudiant seul : séjour minimal et calcul des devis (implémentés) |
| 3 | Étudiant seul : réservation transactionnelle, annulation logique et concurrence (implémentés) |

## Architecture choisie

| Fichier / classe | Rôle |
|---|---|
| `src/Base.php` | Ouvre la base SQLite et initialise le schéma et les données de démonstration. |
| `src/Dates.php` | Valide les dates, calcule les écarts et énumère les nuits. |
| `src/ValidationDemande.php` | Applique les contrôles du niveau 1 : dates, bungalow existant, adultes, capacité et durée maximale. Ne vérifie la disponibilité qu’après les autres contrôles. |
| `src/Disponibilite.php` | Compte en une requête SQL les chevauchements avec les réservations confirmées et les fermetures. Accepte un identifiant de réservation à ignorer pour un usage ultérieur. |
| `src/Tarification.php` | Vérifie le séjour minimal et calcule les prix par nuit, remises, taxe et acompte avec des ariary entiers. Compte aussi les séjours terminés pour la fidélité. |
| `src/ReservationService.php` | Revalide la demande et le devis sous `BEGIN IMMEDIATE`, insère la réservation confirmée et enregistre le net, la taxe et l’acompte versé dans la même transaction. |
| `src/AnnulationService.php` | Refuse les annulations interdites, calcule le pourcentage selon le délai et la saison de la nuit d’arrivée, puis met à jour la réservation en transaction sans supprimer sa ligne. |
| `public/index.php` | Relie `POST /devis`, `POST /reserver` et `POST /annuler/@id` aux services métier puis transmet le résultat à la vue. |
| `concurrence.php` | Montre avec deux connexions SQLite le risque sans transaction et le refus de la seconde réservation avec verrouillage. Utilise une base temporaire. |
| `app/views/accueil.php` | Affiche le formulaire, les refus, le récapitulatif, le détail des nuits et la liste des réservations. |

## Cas limites repérés

Les scénarios sont décrits dans [TEST-NIVEAU-1.md](TEST-NIVEAU-1.md), [TEST-NIVEAU-2.md](TEST-NIVEAU-2.md) et [TEST-NIVEAU-3.md](TEST-NIVEAU-3.md). Les journaux indiquent que les scénarios des niveaux 1 et 2 ont réussi. Les scénarios du niveau 3 et `php concurrence.php` restent à exécuter ; les fichiers PHP du niveau 3 passent `php -l`.

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Date inexistante, par exemple le 30 février | Afficher le refus de date invalide seul et arrêter les autres contrôles. | Essai curl décrit dans le guide ; à exécuter. |
| 2 | R1 | Arrivée le jour simulé ou la veille | Le jour même est accepté ; une arrivée antérieure est refusée. | Cas 7 et contrôles à compléter dans le guide ; à exécuter. |
| 3 | R1, R4 | Départ égal à l’arrivée, puis séjour de 30 nuits et de 31 nuits | Le départ doit être strictement après l’arrivée ; 30 nuits sont permises, 31 refusées. | Cas 5 et 6 du guide ; à exécuter. |
| 4 | R3 | Nombre impair d’enfants | Arrondir la moitié des enfants vers le haut : 1 enfant prend une place, 5 enfants en prennent 3. | Cas 1 à 3 du guide ; à exécuter. |
| 5 | R4 | Aucun adulte | Refuser même si le bungalow dispose de places suffisantes. | Cas 4 du guide ; à exécuter. |
| 6 | R2 | Départ d’une réservation le même jour que l’arrivée suivante | Accepter les périodes qui se touchent sans nuit commune ; utiliser `arrivee_existante < depart_demandé` et `depart_existante > arrivee_demandée`. | Cas 9 à 15 du guide ; à exécuter. |
| 7 | R2 | Fermeture ou réservation annulée | Les fermetures bloquent ; seules les réservations `CONFIRMEE` bloquent. | Cas de fermeture du guide niveau 1 ; annulation et libération à vérifier dans le guide niveau 3. |
| 8 | R5, R6 | Nuits sur les bornes saisonnières et les vendredis/samedis | Le coefficient est déterminé par la date de chaque nuit ; la majoration du week-end se multiplie avec celui de saison. | Cas A1 à A3 de `TEST-NIVEAU-2.md` ; à exécuter. |
| 9 | R7 | Séjour de 2 nuits comprenant une nuit haute saison, ou de 3 nuits à Noël | Exiger 3 nuits pour la haute saison et 5 nuits si une nuit est du 24 décembre au 1er janvier inclus. | Cas B1 à B3 du guide niveau 2 ; à exécuter. |
| 10 | R8–R10 | Client fidèle ayant aussi droit à la remise longue durée ; séjour avec une nuit haute saison | N’appliquer que la remise admissible la plus forte ; la fidélité devient non applicable si une nuit est en haute saison. | Cas C2, C3 et C6 du guide niveau 2 ; à exécuter. |
| 11 | R9 | Courriel en majuscules ou entouré d’espaces | Comparer le courriel après `TRIM` et sans distinction de casse. Seuls les séjours confirmés avec départ au plus tard à la date simulée comptent. | Variante de C4 avec `  FALY@EXEMPLE.MG  ` ; à exécuter. |
| 12 | R11 | Séjour de plus de sept nuits ou présence d’enfants | Taxer les adultes seulement et plafonner le calcul aux sept premières nuits. | Cas D du guide niveau 2 ; à exécuter. |
| 13 | R12 | Arrivée dans moins de sept jours | Exiger le net complet en acompte ; sinon arrondir 30 % du net au millier supérieur et plafonner au net. | Cas E du guide niveau 2 ; à exécuter. |
| 14 | R13 | Annuler 14, 7 ou 5 jours avant l’arrivée hors haute saison | Appliquer respectivement 0 %, 30 % ou 70 % du net, puis calculer remboursement et reste dû à partir du montant versé. | Cas B du guide niveau 3 ; à exécuter. |
| 15 | R14 | Annulation 13 jours avant une arrivée en haute saison | Utiliser les seuils doublés selon la saison de la nuit d’arrivée seulement : pénalité de 70 %. | Cas C du guide niveau 3 ; à exécuter. |
| 16 | R13 | Annulation inconnue, répétée, au départ ou après | Refuser ces demandes ; conserver les informations d’une annulation valide en passant le statut à `ANNULEE`. | Cas D du guide niveau 3 ; à exécuter. |
| 17 | R2, R15 | Recréer une réservation annulée ou réserver deux fois la même période | Une réservation annulée ne bloque plus ; une confirmation existante doit faire refuser la suivante. | Cas A du guide niveau 3 ; à exécuter. |
| 18 | R15 | Deux connexions vérifient la même disponibilité | Le contrôle et l’insertion doivent être sérialisés par `BEGIN IMMEDIATE`, empêchant deux confirmations qui se chevauchent. | `php concurrence.php` ; à exécuter. |

## Table de décision de l’annulation

Table appliquée par `AnnulationService` ; seule la nuit d’arrivée détermine si les seuils haute saison s’appliquent.

| Jours avant l’arrivée | Hors haute saison | Haute saison (nuit d’arrivée) |
|---|---:|---:|
| 14 ou plus | 0 % | 0 % à partir de 28 jours |
| 7 à 13 | 30 % | 30 % de 14 à 27 jours |
| 2 à 6 | 70 % | 70 % de 4 à 13 jours |
| 0 ou 1, ou arrivée dépassée | 100 % | 100 % de 0 à 3 jours, ou arrivée dépassée |

## Réponses aux questions

1. Pour deux séjours `[arrivée1, départ1)` et `[arrivée2, départ2)`, il y a chevauchement si et seulement si `arrivée1 < départ2` **et** `départ1 > arrivée2`. Le départ est exclu, ce qui permet une nouvelle arrivée le même jour.
2. Un client quitte sa chambre le matin et le suivant arrive le même jour après le ménage. Ils n’occupent pas la chambre pendant la même nuit.
3. « Non applicable » signifie qu’une remise est exclue par R9, par exemple à cause d’une nuit de haute saison. « Non cumulable » signifie que plusieurs remises peuvent être admissibles, mais qu’une seule — la plus élevée — est appliquée selon R10.
4. La taxe ne porte que sur les sept premières nuits : `2 adultes × 7 nuits × 2 000 Ar = 28 000 Ar`. Les nuits suivantes ne sont pas taxées dans ce calcul.
5. Les seuils sont doublés si la nuit d’arrivée est en haute saison. À 13 jours de l’arrivée, une annulation hors haute saison est dans la tranche 7–13 jours (30 %), tandis qu’une annulation pour une arrivée en haute saison est dans la tranche 4–13 jours (70 %).
6. Un `DELETE` ferait perdre notamment l’identité du client et les dates du séjour, ainsi que les montants du net, de l’acompte et de la pénalité. La gérante ne pourrait plus consulter l’historique de l’annulation.
7. Sans verrou, deux clients peuvent lire successivement « libre », puis chacun insérer une réservation avant que l’autre ait vu sa modification. `BEGIN IMMEDIATE` prend le verrou d’écriture dès le début de la transaction : les deux vérifications et insertions sont sérialisées, et la seconde demande constate la réservation ajoutée par la première.

## Bogue / point instructif

Pendant l’écriture de la requête de disponibilité, le même paramètre nommé SQL avait d’abord été réutilisé deux fois dans la condition d’exclusion d’une réservation. Il a été remplacé par deux paramètres liés distincts afin d’éviter de dépendre du traitement des placeholders répétés par PDO/SQLite. Cette correction a été faite avant un essai fonctionnel ; le cas d’exclusion n’est pas encore utilisé par les routes actuelles.
