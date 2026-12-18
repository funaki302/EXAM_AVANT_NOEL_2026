# Notes du binôme

**Binôme :** RAFANOMEZANTSOA Funaki Live (A, ETU004169) et SANORANA Coralie (B, ETU004250)
**Groupe / classe :** L3 informatique

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4), classe `Controle`, route `POST /devis` | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14), route `POST /annuler/@id` | Réservation sûre (R9, R15), route `POST /reserver`, `concurrence.php` |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- `Argent` : calculs d'argent en entiers ; `arrondi(valeur, pourcentage, diviseur)` arrondit à l'ariary le plus proche (0,5 vers le haut), sans nombre à virgule.
- `Validation` : contrôle de la demande sans accès à la base : bungalow inconnu, dates (R1), durée et adulte (R4), capacité (R3). Renvoie la liste des refus.
- `Controle` : enchaîne les contrôles dans l'ordre de l'énoncé (validation, puis séjour minimal et disponibilité si la demande est valide). Utilisé par `/devis` et `/reserver`.
- `Disponibilite` : R2 ; `conflits()` compte en une seule requête SQL, avec paramètres liés, les réservations `CONFIRMEE` et les fermetures qui ont au moins une nuit en commun avec le séjour (`arrivee < départ demandé` et `depart > arrivée demandée`) ; une réservation précise peut être ignorée (modification d'un séjour). `estLibre()` renvoie vrai s'il n'y a aucun conflit.
- `Client` : R9 ; `sejoursTermines()` normalise l'email (`strtolower(trim())`) et compte en base les réservations `CONFIRMEE` dont le départ est `<= $jour`.
- `Remise` : R8 à R10 ; `choisir()` applique la remise longue durée ou fidélité (exclue en haute saison) sans cumul en retenant la plus forte (égalité → longue durée), et `montant()` arrondit via `Argent::arrondi()`.
- `Devis` : R5 à R12 ; `calculer()` assemble le détail nuit par nuit, le sous-total, la remise, le net, la taxe de séjour (plafonnée à 7 nuits, adultes seuls), le total et l'acompte (net entier si `< 7` jours, sinon 30 % arrondi au millier supérieur) en entiers purs.
- `Reservation` : R9 et R15 ; `reserver()` verrouille dès le début avec `BEGIN IMMEDIATE`, refait les contrôles et le devis, insère la réservation (`CONFIRMEE`, `verse = acompte`) et ferme la transaction par `COMMIT` ou `ROLLBACK` dans tous les cas.
- `Saison` : R5 ; `coefficient()` donne 150, 120 ou 100 en comparant le texte `MM-JJ` de la nuit (haute saison de fin d'année testée avec « ou », car elle passe d'une année à l'autre) ; `estHaute()` sert à R9, R7 et R14.
- `Tarif` : R6 et R7 ; `prixNuit()` calcule `base × saison × week-end / 10 000` avec `Argent::arrondi()`, `detail()` donne le prix nuit par nuit, `sejourMinimal()` renvoie 5, 3 ou 1 nuits.
- `Annulation` : R13 et R14 ; `bareme()` donne le pourcentage selon les jours avant l'arrivée (seuils doublés si la nuit d'arrivée est en haute saison), `annuler()` refuse les cas interdits puis fait une suppression logique (`UPDATE`, jamais de `DELETE`).
- `Recherche` : bonus A ; `prochaineArrivee()` cherche sur un an la première arrivée où les N nuits sont libres, en réutilisant `Disponibilite::estLibre()`.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Une réservation annulée sur la même période | Ne bloque pas : seules les réservations `CONFIRMEE` sont comptées (`statut = 'CONFIRMEE'` dans la requête) | Réservation de Rasoa (Ylang 14 → 16/01/2027) passée en `ANNULEE` sur une base de test : la période devient libre |
| 2 | R3 | Nombre d'enfants négatif envoyé avec `curl` (`enfants=-3`) : `intdiv(-3 + 1, 2)` vaut -1, ce qui réduirait le nombre de places et contournerait la capacité | Refus « Nombre d'enfants invalide » | `curl` Ylang, 2 adultes, -3 enfants : refus |
| 3 | R1 | Départ égal à l'arrivée, avec en plus 0 adulte et trop d'enfants | Seuls les refus de dates s'affichent : avec un départ avant ou égal à l'arrivée, le nombre de nuits n'a pas de sens | Ylang 10 → 10/02/2027, 0 adulte, 9 enfants : un seul refus (départ) |
| 4 | R1 | Arrivée le jour même (arrivée = date du jour) | Acceptée : comparaison stricte `arrivee < jour` pour le passé | Vanille 18 → 21/12/2026, date du jour 2026-12-18 : acceptable |
| 5 | R1, R4 | 29 février (année bissextile ou non) et séjour de 30 nuits pile | 2028-02-29 accepté, 2027-02-29 refusé (`Dates::lire` relit la date et compare) ; 30 nuits acceptées (`> 30` refuse, pas `>= 30`) | Vanille 28/02 → 02/03/2028 : acceptable ; 29/02/2027 : date invalide ; Baobab 01/04 → 01/05/2027 : acceptable |
| 6 | R2 | Séjour qui se termine le jour où commence une fermeture, ou qui commence le jour où elle finit | Accepté : la fermeture a les mêmes bornes qu'une réservation (`fin` exclu) | Vanille 27/02 → 01/03/2027 et 08 → 10/03/2027 : acceptables ; 02 → 04/03/2027 : refus |
| 7 | R12 | Arrivée dans moins de 7 jours : arrivée le jour même, 6 jours avant, 7 jours avant | Moins de 7 jours : le net entier est exigé ; 7 jours ou plus : 30 % arrondi au millier supérieur (comparaison stricte `< 7`) | Vanille 04 → 07/02/2027 : date du jour 04/02/2027 ou 29/01/2027 : acompte 612 000 (net entier) ; 28/01/2027 ou 18/12/2026 : acompte 184 000 |
| 8 | R9 | Un séjour 100 % basse saison pour un client fidèle | Remise fidélité appliquée | |
| 9 | | Une exception au milieu de l'insertion | `ROLLBACK`, la base n'est pas bloquée |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

Saison décidée par la **nuit d'arrivée** seulement (R14). Cas de test choisis à une borne de chaque palier : 14, 7, 5 jours (Rakoto, hors haute saison) ; 28, 13, 4, 3 jours (Vanille en août, haute saison).

**Limite et amélioration possible :** le barème est écrit dans le code (`Annulation::bareme`), donc le modifier demande de changer le programme. Amélioration possible : stocker le barème (seuils et pourcentages) dans une table `bareme_annulation`, pour que la gérante puisse le modifier sans toucher au code. Non fait ici, car la base est recréée à partir de `schema.sql` à chaque essai, et l'énoncé place la table de décision dans les notes. La règle R14 (seuils doublés si la nuit d'arrivée est en haute saison) resterait de toute façon dans le code.

## Réponses aux questions

1. Tableau : 10→14 / 14→16 : non ; 10→14 / 13→15 : oui ; 10→20 / 12→13 : oui ; 10→12 / 10→12 : oui.
   Condition : arrivee1 < depart2 ET arrivee2 < depart1

- Cas sans chevauchement (P1 finit avant P2) :

  [----P1----]
             [----P2----]

  arrivee1  depart1 <= arrivee2    depart2

- Cas avec chevauchement :

  [------P1------]
              [------P2------]

  arrivee1  arrivee2 < depart1       depart2

2. La disponibilité doit accepter une arrivée le jour d'un départ parce que : départ le matin, arrivée l'après-midi, donc aucune nuit commune (exemple : un client part le 14 à 10 h, le suivant arrive le 14 à 14 h)

3. Difference entre `non cumulable` R10 et `non applicable` R9

| Non cumulable (R10) | Non applicable (R9) |
|---|---|
| Meme si la reservation est comprise et respectes les conditions dans plusieurs remises (remise de fidelite, remise de longue duree, ...), on applique uniquement `la plus forte remise` | Meme si la reservation est comprise et respecte certaines regles de remise, mais si il y a au moin `un sejour de haute saison`, la remise n'est pas du tout applique. |

4. La taxe de séjour (R11) ne compte que les **7 premières nuits**, quelle que soit la durée du séjour : 2 000 Ar × 2 adultes × 7 nuits = 28 000 Ar, et non 2 000 × 2 × 14 = 56 000 Ar. Les enfants sont exonérés et la taxe n'est jamais remisée : la remise de 15 % de l'exemple F ne la change pas.

5. Le 14 juillet est en saison moyenne (coefficient 120) : seuils normaux, 13 jours tombent dans le palier « 7 à 13 », donc 30 %. Le 15 juillet est en haute saison (coefficient 150) : seuils doublés, 13 jours tombent dans le palier « 4 à 13 », donc 70 %. Seule la nuit d'arrivée décide de la saison (R14), même si le reste du séjour est identique.

6. Un `DELETE` effacerait la ligne : la gérante perdrait la pénalité due et le remboursement à faire (sa comptabilité), la somme déjà versée, la date d'annulation, et l'historique du client. Avec la suppression logique (`statut = 'ANNULEE'`), la ligne reste consultable et la réservation ne bloque plus le bungalow.

7. Entre « vérifier la disponibilité » et « insérer », deux clients peuvent se croiser.

 : séquence C1 vérifie → C2 vérifie → C1 insère → C2 insère ; avec BEGIN IMMEDIATE, C2 ne peut même pas commencer sa vérification tant que C1 n'a pas terminé

- Script de preuve de concurrence:

```cmd
PS D:\ITU\S5\Web_avance_Mr_Rojo\flight_php\EXAM_AVANT_NOEL_2026> php concurrence.php
=== (a) Sans verrou : vérification puis insertion ===
C1 libre=oui, C2 libre=oui
Résultat (a) : 2 réservations sur la même période : double réservation

=== (b) Avec Reservation::reserver (BEGIN IMMEDIATE) ===
C1 : BEGIN IMMEDIATE actif (verrou pris)
C2 : tentative Reservation::reserver pendant le verrou de C1...
C2 : bloquée comme attendu (SQLSTATE[HY000]: General error: 5 database is locked)
C1 : réservation insérée et COMMIT effectué
C2 après COMMIT : {"erreurs":["Bungalow occupé sur cette période (réservation ou fermeture)."]}
Résultat (b) : 1 réservation confirmée sur la période
PS D:\ITU\S5\Web_avance_Mr_Rojo\flight_php\EXAM_AVANT_NOEL_2026>
```

**Question bonus:** Non, BEGIN IMMEDIATE reste utile. Le declencheur est un filet de securite, mais l'application doit afficher un refus clair, calculer le devis sur un etat stable et eviter les erreurs brutes. Les deux sont complementaires (defense en profondeur).

## Bogue le plus instructif

**Symptôme :** au niveau 2, tout devis valide plantait avec une `TypeError` (« Argument #1 ($prixBase) must be of type int, string given »), alors que chaque classe fonctionnait seule.

**Cause :** `Devis` appelait `Tarif::detail($arrivee, $depart, $prixBase)` alors que la méthode attend `detail($prixBase, $arrivee, $depart)` : les deux parties du binôme n'avaient pas relu le contrat de nommage au moment d'assembler leur code (commit `7925c30`).

**Pourquoi c'est instructif :** grâce à `declare(strict_types=1)` et aux types des paramètres, PHP a refusé l'appel tout de suite ; sans eux, il aurait converti les valeurs en silence et calculé des prix faux, beaucoup plus difficiles à repérer.

**Correction :** arguments remis dans l'ordre du contrat (commit `1b95362`), puis exemples A à H rejoués par la page : tous corrects.

**Leçon :** se mettre d'accord sur les signatures avant de coder, et tester l'assemblage dès que les deux parties sont poussées, pas seulement chaque classe seule.
