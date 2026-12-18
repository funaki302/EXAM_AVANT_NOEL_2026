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
| 4 | 18/12 12h26 | 2 | Coefficients de saison (R5) | `816dadb` | Bornes : 05/01 = 150, 06/01 = 100, 01/05 = 120, 14/07 = 120, 15/07 = 150, 16/09 = 120, 15/12 = 150 | Haute saison de fin d'année : `ou`, pas `et` (à cheval sur deux années) |
| 5 | 18/12 12h27 | 2 | Prix d'une nuit avec saison et week-end, détail nuit par nuit (R6) | `0e7f39d` | Vanille : jeudi 04/02 = 180 000, vendredi 05/02 = 216 000, vendredi 16/07 = 324 000 ; sous-totaux A à H | Calcul en entiers avec `Argent::arrondi` |
| 6 | 18/12 12h27 | 2 | Séjour minimal (R7) dans `Controle` | `ff0f898` | 24 → 27/12/2027 : 5 nuits ; 14 → 16/07/2027 : 3 nuits ; 20 → 23/12/2027 : accepté | 20 → 23/12 : 3 nuits de haute saison, minimum 3 exactement atteint |
| 7 | 18/12 13h23 | 2 | Correction de l'ordre des arguments de `Tarif::detail` dans `Devis` | `1b95362` | Avant : `TypeError` sur tout devis valide ; après : exemple A correct | Erreur trouvée en relisant le code de Coralie (contrat de nommage non respecté) |
| 8 | 18/12 13h23 | 2 | Affichage du devis complet dans la route `POST /devis` | `7d55006` | Exemples A à H par la page : nuits, sous-total, remise, net, taxe, acompte exacts ; G avec jour 2027-02-26 : net entier | Acompte : 6 jours avant l'arrivée = net entier, 7 jours = 30 % |
| 9 | 18/12 14h08 | 3 | Annulation avec pénalité, sans `DELETE` (R13, R14) | `6baf470` | Rakoto (Ylang 10 → 14/01/2027) annulé le 27/12 : 0 % ; le 03/01 : 136 800, remboursement 200 ; le 05/01 : 319 200, reste dû 182 200. Vanille août : 28 j = 0 % ; 13 j et 4 j = 1 020 600 ; 3 j = 1 458 000 | Testé sur une base neuve en mémoire (vrai schéma) : 17 vérifications sur 17 |
| 10 | 18/12 14h28 | 3 | Table de décision de l'annulation, réponses Q5 et Q6, limite du barème dans `NOTES.md` | `d3810cd` | Q5 : arrivée 14/07 à 13 j = 30 %, 15/07 à 13 j = 70 % | Barème laissé dans le code ; table en base notée comme amélioration possible |
| 11 | 18/12 14h34 | 3 | Route `POST /annuler/@id` | `6cc6cbe` | Réservation 999 : refus « inconnue » ; déjà annulée, jour du départ, après le départ : refus | Message vert avec jours, pourcentage, pénalité, remboursement, reste dû |
| 12 | 18/12 15h28 | 3 | Masquage du bouton « Réserver » après une réservation réussie (route `/reserver` de Coralie) | `6571ea2` | `['reservable' => false] + devis` : bouton absent | Suite de ma relecture du niveau 3 |
| 13 | 18/12 16h03 | Bonus | Bonus A : prochaine arrivée libre (classe `Recherche`, route `POST /recherche`, formulaire) | `324d842` | Ylang 2 nuits dès 10/01/2027 : 16/01 ; Vanille 3 nuits dès 01/03 : 08/03 ; Vanille 4 nuits dès 26/02 : 08/03 ; Baobab 3 nuits dès 01/02 : 09/02 ; Ylang bloqué plus d'un an : aucune | Réutilise `Disponibilite::estLibre` ; refus si bungalow inconnu, nuits hors 1 à 30, début dans le passé |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `fdbeb2e` | `Disponibilite` correcte (bornes strictes, seules les `CONFIRMEE`, fermetures, paramètres liés). Remarque : aucun commentaire n'explique que `depart` et `fin` sont exclus | *(à remplir quand Coralie aura ajouté le commentaire)* |
| 2 | `7925c30` | `Devis` appelait `Tarif::detail($arrivee, $depart, $prix)` au lieu de `detail($prix, $arrivee, $depart)` : `TypeError` sur tout devis valide. Autre remarque : l'exemple E affiche « Aucune » au lieu de « aucune (haute saison) » | `1b95362` (ordre corrigé) |
| 3 | `41a4523`, `f9bc329` | `Reservation` correcte : `BEGIN IMMEDIATE` au début, `ROLLBACK` sur refus et sur exception, `COMMIT` sinon ; `concurrence.php` montre (a) la double réservation et (b) le blocage. Remarques : après une réservation réussie, la page réaffiche le bouton « Réserver » (`reservable` reste à `true`), et `Reservation` relit le bungalow alors que `Controle::bungalow()` existe déjà (code en double, refus « Bungalow inexistant » jamais atteint) | `6571ea2` (bouton masqué) |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `55ee330` |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | `e6d913c` |
