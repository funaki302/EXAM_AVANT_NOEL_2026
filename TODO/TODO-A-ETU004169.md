# TODO de la personne A : RAFANOMEZANTSOA Funaki Live (ETU004169)

**Binôme :** SANORANA Coralie (B, ETU004250), voir [TODO-B-ETU004250.md](TODO-B-ETU004250.md)
**Fichier commun :** [TODO-commun.md](TODO-commun.md) (contrat de nommage, relectures, livraison)

**Mes règles :** R1, R3, R4 (niveau 1), R5, R6, R7 (niveau 2), R13, R14 (niveau 3), Bonus A
**Mes routes :** `POST /devis` et `POST /annuler/@id`

> Après chaque tâche : commit, push, puis une ligne dans mon journal (hash, jeu d'essai vérifié). Si l'IA a servi : une ligne dans mon journal IA.
> Date du jour simulée pour tous les essais : **2026-12-18**, sauf indication contraire.

---

## Partie A0 : préparation

- [ok] **A0.1** Créer le dépôt public, ajouter Coralie, pousser `main` (voir le commun, partie 0).
- [ok] **A0.2** Valider avec B le **contrat de nommage** (commun, partie 1).
- [ok] **A0.3** Copier les modèles de journaux (déjà préparés dans `jornaux-official/`) et les remplir au fil du travail.

---

## Partie A1 : niveau 1, validation de la demande (R1, R3, R4) et route `/devis`

### A1.1 Classe `src/Argent.php` (petite, mais à pousser en premier : B en a besoin)
- [ok] `Argent::arrondi(int $valeur, int $pourcentage, int $diviseur): int`, qui renvoie `intdiv($valeur * $pourcentage + intdiv($diviseur, 2), $diviseur)`
- [ok] Vérifier à la main : `arrondi(180000, 12000, 10000)` donne `216000` ; `arrondi(456000, 30, 100)` donne `136800`
- [ok] Commit : `Ajout de l'arrondi entier des montants`

### A1.2 Classe `src/Validation.php` : `verifier(array $demande, ?array $bungalow, string $jour): array`
Ordre **imposé** (énoncé, section 2.4) :
- [ok] **Bungalow inexistant** (`$bungalow === null`) : refus « Bungalow inconnu »
- [ok] **R1 : dates**
  - [ok] `Dates::lire($arrivee) === null` ou `Dates::lire($depart) === null` : « Date invalide »
  - [ok] Si une date est invalide, **renvoyer uniquement ce refus** (`return` immédiat)
  - [ok] `2027-2-5` est refusée (déjà géré par `Dates::lire`, à tester quand même)
  - [ok] Arrivée dans le passé : `$arrivee < $jour`. Arriver **le jour même** est permis.
  - [ok] Départ pas strictement après l'arrivée : `$depart <= $arrivee`
  - [ok] Après un refus « passé » ou « départ ≤ arrivée », ne pas calculer les nuits (elles seraient négatives) : `return` aussi
- [ok] **R4 : durée et adultes** (refus qui **s'additionnent** avec R3)
  - [ok] Nombre de nuits `Dates::ecartJours($arrivee, $depart) > 30` : « Séjour de plus de 30 nuits »
  - [ok] `$adultes < 1` : « Il faut au moins un adulte »
- [ok] **R3 : capacité**
  - [ok] Places = `$adultes + intdiv($enfants + 1, 2)` (arrondi supérieur de enfants/2, en entiers)
  - [ok] Places > `$bungalow['capacite']` : « Capacité dépassée : X places pour Y »
  - [ok] Nombres négatifs (`enfants = -1`) : refus « Nombre d'enfants invalide », noté dans `NOTES.md` (cas limite n° 2)
- [ok] Commit (au moins un par règle) : `Ajout de la validation des dates`, `Ajout du contrôle de capacité et d'adulte`

### A1.3 Classe `src/Controle.php` : `demande(PDO $db, array $demande, string $jour): array`
- [ok] Charger le bungalow (`SELECT * FROM bungalow WHERE id = ?`, paramètre lié)
- [ok] Appeler `Validation::verifier`. S'il y a des refus, les renvoyer **sans** contrôler R2 ni R7
- [ok] Si la demande est valide : appeler `Disponibilite::estLibre` (classe de B). Si c'est occupé : « Bungalow occupé sur cette période »
- [ok] Prévoir la place pour R7 (ajoutée en A2.4) : R7 et R2 peuvent s'afficher **ensemble**
- [ok] Méthode réutilisée par B dans `/reserver` : ne rien y afficher, seulement renvoyer les refus

### A1.4 Route `POST /devis` dans `public/index.php`
- [ok] `$d = demande(); $jour = jourDuFormulaire(); $refus = Controle::demande(Base::ouvrir(), $d, $jour);`
- [ok] En cas de refus : `page(['saisie' => $d, 'resultat' => ['erreurs' => $refus, 'reservable' => false]])`
- [ok] Sinon (niveau 1) : `page(['saisie' => $d, 'message' => ['type' => 'ok', 'texte' => 'Demande acceptable']])`
- [ok] La route fait **5 lignes au plus**, sans aucune règle dedans
- [ok] Commit : `Ajout de la route de devis et de l'affichage des refus`

### A1.5 Jeux d'essai du niveau 1 (à rejouer tous, résultat noté dans le journal)
| ✓ | Bungalow | Séjour | Ad./enf. | Attendu |
|---|---|---|---|---|
| [ok] | Ylang | 10 → 13/02/2027 | 2 / 1 | Refus : capacité 3 pour 2 |
| [ok] | Vanille | 10 → 13/02/2027 | 2 / 4 | Accepté |
| [ok] | Vanille | 10 → 13/02/2027 | 2 / 5 | Refus : capacité 5 pour 4 |
| [ok] | Vanille | 10 → 13/02/2027 | 0 / 1 | Refus : au moins un adulte |
| [ok] | Vanille | 30/02 → 04/03/2027 | 2 / 0 | Refus : date invalide (seul refus affiché) |
| [ok] | Vanille | 10 → 10/02/2027 | 2 / 0 | Refus : départ pas après l'arrivée |
| [ok] | Vanille | 10/02 → 13/03/2027 | 2 / 0 | Refus : plus de 30 nuits |
| [ok] | Ylang | 10 → 12/12/2026 | 2 / 0 | Refus : arrivée dans le passé |
| [ok] | Bungalow 99 | 10 → 13/02/2027 | 2 / 0 | Refus : bungalow inconnu |

Test de la date invalide avec `curl` (dans PowerShell, écrire `curl.exe`) :
```
curl.exe -X POST http://localhost:8000/devis -d "id_bungalow=2&nom_client=Test&email=t@exemple.mg&arrivee=2027-02-30&depart=2027-03-04&adultes=2&enfants=0&jour=2026-12-18"
```

### A1.6 Fin du niveau 1
- [ok] Relire `Disponibilite` (B) : remarque dans mon journal, partie « Relectures croisées »
- [ok] Poser l'étiquette **`niveau-1`** : `git tag niveau-1` puis `git push --tags`
- [ok] Noter dans `NOTES.md` au moins 1 cas limite *(4 cas limites écrits : n° 2 à 5)*

---

## Partie A2 : niveau 2, saisons, week-end, séjour minimal (R5, R6, R7)

> B utilise mes méthodes : **pousser `Saison` et `Tarif` en premier**, puis prévenir Coralie.

### A2.1 Classe `src/Saison.php`
- [ok] `coefficient(string $nuit): int`, en comparant le texte `MM-JJ = substr($nuit, 5)` :
  - [ok] **150** si `07-15 ≤ md ≤ 09-15`, **ou** `md ≥ 12-15`, **ou** `md ≤ 01-05`
  - [ok] **120** si `05-01 ≤ md ≤ 07-14`, **ou** `09-16 ≤ md ≤ 11-30`
  - [ok] **100** dans les autres cas
- [ok] `estHaute(string $nuit): bool`
- [ok] Tester les bornes : 05/01 (150), 06/01 (100), 30/04 (100), 01/05 (120), 14/07 (120), 15/07 (150), 15/09 (150), 16/09 (120), 30/11 (120), 01/12 (100), 14/12 (100), 15/12 (150)
- [ok] Commit : `Ajout des coefficients de saison`

### A2.2 Classe `src/Tarif.php` : prix d'une nuit (R6)
- [ok] Week-end : `Dates::lire($nuit)->format('N')` vaut `5` (vendredi) ou `6` (samedi), donc 120, sinon 100
- [ok] `prixNuit($base, $nuit) = Argent::arrondi($base, Saison::coefficient($nuit) * $weekend, 10000)`
- [ok] **Aucun `float`**, aucun `round()`
- [ok] Vérifier (Vanille, 180 000) : jeudi 04/02/2027 donne **180 000** ; vendredi 05/02/2027 donne **216 000** ; vendredi 16/07/2027 donne **324 000**
- [ok] Commit : `Ajout du prix d'une nuit avec saison et week-end`

### A2.3 `Tarif::detail(int $prixBase, string $arrivee, string $depart): array`
- [ok] Boucle sur `Dates::nuits($arrivee, $depart)` et renvoie `[[nuit, prix], ...]` (format attendu par la vue)
- [ok] Contrôle : Vanille du 4 au 7 février 2027 donne 3 nuits et un sous-total de **612 000**

### A2.4 `Tarif::sejourMinimal(array $nuits): int` (R7)
- [ok] **5** si **au moins une** nuit a `md` entre `12-24` et `12-31`, ou vaut `01-01`
- [ok] Sinon **3** si au moins une nuit est de haute saison
- [ok] Sinon **1**
- [ok] Ajouter le contrôle dans `Controle::demande` : si `count($nuits) < minimum`, refus « Séjour minimal : N nuits ». Contrôlé **seulement si la demande est valide**, et affichable **en même temps** que R2.
- [ok] Essais (Vanille, client inconnu) :
  - [ok] 24 → 27/12/2027 : refus (5 nuits minimum)
  - [ok] 14 → 16/07/2027 : refus (3 nuits minimum, la nuit du 15 est de haute saison)
  - [ok] 20 → 23/12/2027 : accepté *(les 3 nuits sont en haute saison : minimum 3, exactement atteint)*
- [ ] Commit : `Ajout du séjour minimal`

### A2.5 Route `/devis` complète (avec `Devis::calculer` de B)
- [ok] Si aucun refus : `$devis = Devis::calculer($db, $d, $bungalow, $jour)`, puis `page(['saisie' => $d, 'resultat' => $devis])`
- [ok] `resultat` contient `lignes` (nuits, sous-total, remise, net, taxe, total, acompte), `detail` et `'reservable' => true`
- [ok] Contrôler avec B les exemples **A** à **H** de l'énoncé (tableau de la section 4) *(tous corrects par la page, après correction de l'ordre des arguments dans `Devis.php`)*
- [ok] Commit : `Affichage du devis complet`

### A2.6 Fin du niveau 2
- [ok] Relire `Remise`, `Client` et `Devis` (B) : remarque dans le journal
- [ ] B pose l'étiquette `niveau-2`
- [ok] Ajouter 1 cas limite dans `NOTES.md` *(cas limite n° 7 : acompte et seuil des 7 jours, R12)*

---

## Partie A3 : niveau 3, annulation (R13, R14) et route `/annuler/@id`

### A3.1 Table de décision dans `NOTES.md` (**avant de coder**)
- [ok] Une ligne par palier et par saison :
  | Jours avant l'arrivée | Hors haute saison | Haute saison (seuils ×2) |
  |---|---|---|
  | ≥ 14 / ≥ 28 | 0 % | 0 % |
  | 7–13 / 14–27 | 30 % | 30 % |
  | 2–6 / 4–13 | 70 % | 70 % |
  | 0–1 / 0–3, ou négatif | 100 % | 100 % |
- [ok] Choisir les cas de test à partir de cette table (une borne de chaque palier)
- [ ] Commit : `Table de décision de l'annulation`

### A3.2 `Annulation::bareme(string $arrivee, string $jourAnnulation): int`
- [ok] `$jours = Dates::ecartJours($jourAnnulation, $arrivee)` (négatif si l'arrivée est dépassée)
- [ok] `$k = Saison::estHaute($arrivee) ? 2 : 1` : **seule la nuit d'arrivée** compte (R14)
- [ok] `≥ 14k` donne 0, `≥ 7k` donne 30, `≥ 2k` donne 70, sinon 100

### A3.3 `Annulation::annuler(PDO $db, int $id, string $jour): array`
- [ok] Lire la réservation (paramètre lié). Refus :
  - [ok] réservation inconnue
  - [ok] déjà `ANNULEE`
  - [ok] `$jour >= $depart` : « séjour terminé »
- [ok] `pénalité = Argent::arrondi($net, $pourcentage, 100)`
- [ok] `remboursement = max(0, $verse - $penalite)` ; `reste dû = max(0, $penalite - $verse)`
- [ok] `UPDATE reservation SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ? WHERE id = ?` : **jamais de `DELETE`**
- [ok] Renvoyer de quoi afficher : pourcentage, pénalité, remboursement, reste dû
- [ ] Commit : `Ajout de l'annulation avec pénalité`

### A3.4 Route `POST /annuler/@id`
- [ok] `Flight::route('POST /annuler/@id', function ($id) { ... })` avec `$jour = jourDuFormulaire()`
- [ok] Succès : `message` de type `ok` (« Annulation n° X : pénalité …, remboursement …, reste dû … »)
- [ok] Refus : `message` de type `erreur`
- [ ] Commit : `Ajout de la route d'annulation`

### A3.5 Jeux d'essai d'annulation (**base neuve** avant chaque essai : supprimer `data/bungalows.sqlite`)
Rakoto, Ylang du 10 au 14/01/2027 (net 456 000, versé 137 000) :
| ✓ | Date d'annulation | Jours | Pénalité | Remb. | Reste dû |
|---|---|---|---|---|---|
| [ok] | 2026-12-27 | 14 | 0 | 137 000 | 0 |
| [ok] | 2027-01-03 | 7 | 136 800 | 200 | 0 |
| [ok] | 2027-01-05 | 5 | 319 200 | 0 | 182 200 |

Haute saison : d'abord **réserver** Vanille du 10 au 15/08/2027, client inconnu, jour 2026-12-18 (net 1 458 000, taxe 20 000, acompte 438 000) :
| ✓ | Date d'annulation | Jours | Pénalité | Remb. | Reste dû |
|---|---|---|---|---|---|
| [ok] | 2027-07-13 | 28 | 0 | 438 000 | 0 |
| [ok] | 2027-07-28 | 13 | 1 020 600 | 0 | 582 600 |
| [ok] | 2027-08-06 | 4 | 1 020 600 | 0 | 582 600 |
| [ok] | 2027-08-07 | 3 | 1 458 000 | 0 | 1 020 000 |

Autres :
- [ok] Annuler une réservation déjà annulée : refus
- [ok] Annuler à la date du départ (ou après) : refus, séjour terminé
- [ok] Après une annulation, recréer la même réservation : acceptée (contrôle avec B)

### A3.6 Questions et fin du niveau 3
- [ok] **Q5** dans `NOTES.md` : 14/07 (coefficient 120, seuils normaux, 13 jours donc 30 %) contre 15/07 (coefficient 150, seuils doublés, 13 jours donc 70 %)
- [ok] **Q6** dans `NOTES.md` : un `DELETE` ferait perdre la pénalité, le remboursement, la date d'annulation, le montant versé et l'historique du client
- [ok] Relire `Reservation` et `concurrence.php` (B)
- [ ] Poser l'étiquette **`niveau-3`** : `git tag niveau-3` puis `git push --tags`
- [ ] Ajouter 1 cas limite dans `NOTES.md` (par exemple une annulation le jour de l'arrivée, ou après l'arrivée mais avant le départ, qui coûte 100 %)

---

## Partie A4 : Bonus A, prochaine arrivée libre

- [ok] Classe `Recherche` à moi : `prochaineArrivee(PDO $db, int $idBungalow, int $nbNuits, string $debut, string $jour): array` (réutilise `Disponibilite::estLibre`, sans toucher au fichier de Coralie)
- [ok] Boucle sur les dates d'arrivée de `$debut` à `$debut + 365 jours`. Pour chacune, `estLibre($arrivee, $arrivee + $nbNuits)`. Renvoyer la première date libre, sinon `null` (« aucune »).
- [ok] Ajouter un petit formulaire dans `accueil.php` et une route `POST /recherche`
- [ok] Essais : Ylang, 2 nuits, à partir du 2027-01-10, donne **2027-01-16** ; Vanille, 3 nuits, à partir du 2027-03-01, donne **2027-03-08**
- [ ] Commit : `Bonus A : recherche de la prochaine arrivée libre`

---

## Partie A5 : livraison (ma part)

- [ok] Captures : un devis, un refus, une annulation, dans `captures/` (`devis.png`, `refus.png`, `annulation.png`)
- [ok] Mes classes décrites dans la section « Architecture » de `NOTES.md`
- [ok] Mes 3 cas limites dans `NOTES.md`
- [ok] Mon journal et mon journal IA complets, **déplacés dans `journal/`** (`journal/journal-ETU004169.md`, `journal/journal-ia-ETU004169.md`)
- [ok] Cases de la déclaration cochées dans mon journal IA
- [ ] Je sais expliquer `Disponibilite`, `Remise`, `Devis` et `Reservation` (le code de Coralie)
