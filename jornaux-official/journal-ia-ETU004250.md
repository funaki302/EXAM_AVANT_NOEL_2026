# Journal d'usage de l'IA individuel

**Nom et prénom :** SANORANA Coralie
**Numéro étudiant :** ETU004250
**Binôme avec :** RAFANOMEZANTSOA Funaki Live (ETU004169)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Je reste responsable du code livré : je dois pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Mes modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11:50 | Gemini | Corriger la requete SQL pour verifier la disponibilite.  | gardée | aucun | jeu d'essai | d8bdd4d |
| 2 | 12:44 | Gemini | Creer la fonction choisir dans src/Remise.php | gardée | aucun | relecture | 60832cf |
| 3 | 14:18 | Gemini | Corriger la class src/Reservation.php | gardée | aucun | relecture | 41a4523 |
| 4 | 14:36 | Gemini | Corriger route POST /reserver dans public/index.php | modifiée | Format de retour vers la page `accueil.php` | jeu d'essai | d03f93b |
| 5 | 15:30 | Gemini | gardée | Creer un script de teste pour Bonnus B | aucun | jeu d'essai(lancer le script sql) | f4637b9 |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment je l'ai repéré : Lors de la corretion de route `POST /reserver', le format du message de retour vers la page 'accueil.php' etait fausse. Donc, il a fallu ajuster le format du message de retour vers la page. Et ensuite, proceder a la verification avec un teste (creer une reservation).
2. Une chose comprise grâce à elle : `BEFORE UPDATE` dans `Bonus B`. Pour empêcher de repasser une réservation ANNULEE en CONFIRMEE sur un créneau déjà pris (ou de modifier id_bungalow / arrivee / depart vers un conflit).
3. Une règle (R1 à R15) que je sais maintenant expliquer sans elle : R1,  R2, R3, R9, R10

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
