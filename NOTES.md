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
| | | |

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

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
