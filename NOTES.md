# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | une réservation annulée sur la même période ne bloque pas | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. Condition : arrivee1 < depart2 ET arrivee2 < depart1

- Cas sans chevauchement (P1 finit avant P2) :

  [----P1----]
             [----P2----]

  arrivee1  depart1 <= arrivee2    depart2

- Cas avec chevauchement :

  [------P1------]
              [------P2------]

  arrivee1  arrivee2 < depart1       depart2

2. La disponibilité doit accepter une arrivée le jour d'un départ parce que : départ le matin, arrivée l'après-midi, donc aucune nuit commune (exemple : un client part le 14 à 10 h, le suivant arrive le 14 à 14 h)

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
