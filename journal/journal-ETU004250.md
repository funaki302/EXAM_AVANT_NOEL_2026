# Journal de bord individuel

**Nom et prénom :** SANORANA Coralie
**Numéro étudiant :** ETU004250
**Binôme avec :** RAFANOMEZANTSOA Funaki Live (ETU004169)

Messages de commit : une phrase courte en français (exemple : `Ajout du contrôle de capacité`).
Hash : 7 premiers caractères de `git log --oneline`, ajoutés au journal après le commit, puis le journal est validé dans le commit suivant.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 12:03 | 1 | Creation de la class Disponiblite | d8bdd4d | | |
| 2 | 12:15 | 1 | Completer les taches et notes | c8eb511 | Jeux d'essai de disponibilité | |
| 3 | 12:32 | 2 | Creation de src/Client.php | befd80b | Vérifier au 2026-12-18 pour `rakoto@exemple.mg` | |
| 4 | 12:43 | 2 | Creation de src/Remise.php | 60832cf | | |
| 5 | 13:04 | 2 | Creation de src/Devis.php | 7925c30 | B2.4 Jeux d'essai du niveau 2 | |
| 6 | 14:02 | 2 | Remplir Notes.md, journal | 6df9b90 | | |
| 7 | 14:20 | 3 | Creation de src/Reservation.php -> verrouillée transaction | 41a4523 | | |
| 8 | 14:30 | 3 | Ajout dans route public/index.php 'POST /reserver' | c9f10ab | Creer une reservation, puis valider une 2eme fois la meme reservation | Creation 1 - Valider. Validation 2 -> refuser (periode occupe) |
| 9 | 14:58 | 3 | Script de preuve de concurrence | 87b909e | lancement de `php concurence.php` | `Sans verrou`: double reservation sur meme periode accepter. `Avec verrou`: double reservation sur meme periode refuser. |
| 10 | 15:30 | Bonus B | Creation du `TRIGGER` Declencheur de `CHEVAUCHEMENT`, avec prise en compte de `BEFORE UPDATE` | f4637b9 | Lancer un script sql pour inserer 2 reservations qui se chevauchent. | Message d'erreur "CHEVAUCHEMENT" |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | c441c79 | Utilisation de `Argent::arrondi` dans ma partie, validee | |
| 2 |  7d55006| Teste de calcul devis, avec affichage correcte | |
| 3 | 6cc6cbe | Teste d'annulationvalidee | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | 5434f0b22a907a29198a83d276b5cc66cf860e01 |
| 3 | `niveau-3` | |
