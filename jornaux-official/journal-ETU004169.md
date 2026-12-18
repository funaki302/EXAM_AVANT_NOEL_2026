# Journal de bord individuel

**Nom et prénom :** RAFANOMEZANTSOA Funaki Live
**Numéro étudiant :** ETU004169
**Binôme avec :** SANORANA Coralie (ETU004250)

Messages de commit : une phrase courte en français (exemple : `Ajout du contrôle de capacité`).
Hash : 7 premiers caractères de `git log --oneline`, ajoutés au journal après le commit, puis le journal est validé dans le commit suivant.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h50 | 1 | Arrondi entier des montants (`Argent::arrondi`) | `c441c79` | `arrondi(180000, 12000, 10000)` = 216 000 ; `arrondi(456000, 30, 100)` = 136 800 | Sert aussi aux niveaux 2 et 3 (prix d'une nuit, remise, pénalité) |
| 2 | 18/12 11h52 | 1 | Validation des dates, de la capacité et des adultes (R1, R3, R4) | `54ac1de` | Ylang 2/1 et Vanille 2/5 : refus capacité ; 0/1 : refus adulte ; 30 février et `2027-2-5` : date invalide seule ; 10 → 10/02 : refus ; 31 nuits : refus ; arrivée le 10/12/2026 : passé | Enfants négatifs refusés (cas limite) ; refus de dates affichés seuls |
| 3 | 18/12 11h52 | 1 | Route `POST /devis`, classe `Controle`, affichage des refus | `21fdba6` | Bungalow 99 : refus ; cumul 31 nuits + 0 adulte + capacité : 3 refus ensemble | Demande valide en attente de `Disponibilite` (Coralie) |
| 4 | | | | | | |
| 5 | | | | | | |
| 6 | | | | | | |
| 7 | | | | | | |
| 8 | | | | | | |
| 9 | | | | | | |
| 10 | | | | | | |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
