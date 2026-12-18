# TODO de la personne B : SANORANA Coralie (ETU004250)

```
git add -A
git commit -m "Ton message de commit" 
git rev-parse --short HEAD
```

**Binôme :** RAFANOMEZANTSOA Funaki Live (A, ETU004169), voir [TODO-A-ETU004169.md](TODO-A-ETU004169.md)
**Fichier commun :** [TODO-commun.md](TODO-commun.md) (contrat de nommage, relectures, livraison)

**Mes règles :** R2 (niveau 1), R8 à R12 (niveau 2), R9 et R15 (niveau 3), Bonus B
**Mes routes et fichiers :** `POST /reserver`, `concurrence.php`, `bonus-declencheur.sql`

> Après chaque tâche : commit, push, puis une ligne dans mon journal (hash, jeu d'essai vérifié). Si l'IA a servi : une ligne dans mon journal IA.
> Date du jour simulée pour tous les essais : **2026-12-18**, sauf indication contraire.

---

## Partie B0 : préparation

- [x] **B0.1** Accepter l'invitation au dépôt, `git clone`, `composer install`, lancer `php -S localhost:8000 -t public`
- [x] **B0.2** Configurer mon compte : `git config user.name "…"` et `git config user.email "…"`
- [x] **B0.3** Valider avec A le **contrat de nommage** (commun, partie 1)
- [x] **B0.4** Récupérer mes journaux (préparés dans `jornaux-official/`) et les remplir au fil du travail

---

## Partie B1 : niveau 1, disponibilité (R2)

### B1.1 Sur papier, avant de coder
- [x] Remplir le tableau de l'énoncé :
  | Période 1 | Période 2 | Chevauchement ? |
  |---|---|---|
  | 10 → 14 janv. | 14 → 16 janv. | non |
  | 10 → 14 janv. | 13 → 15 janv. | oui |
  | 10 → 20 janv. | 12 → 13 janv. | oui |
  | 10 → 12 janv. | 10 → 12 janv. | oui |
- [x] Dessiner les deux segments, puis écrire la condition : `arrivee1 < depart2 ET arrivee2 < depart1` (**strict**, jamais `<=`)
- [x] **Q1** dans `NOTES.md`
- [x] Commit : `Condition de chevauchement de deux périodes`

### B1.2 Classe `src/Disponibilite.php`
- [x] `conflits(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): int`
- [x] **Une seule requête SQL** avec des paramètres liés, **sans boucle PHP** sur les réservations :
  ```sql
  SELECT
    (SELECT COUNT(*) FROM reservation
      WHERE id_bungalow = :b1 AND statut = 'CONFIRMEE'
        AND arrivee < :dep1 AND depart > :arr1
        AND (:ign1 IS NULL OR id <> :ign2))
  + (SELECT COUNT(*) FROM fermeture
      WHERE id_bungalow = :b2 AND debut < :dep2 AND fin > :arr2) AS n
  ```
  (des noms de paramètres distincts évitent les problèmes de paramètre réutilisé avec PDO)
- [x] Seules les réservations **`CONFIRMEE`** bloquent. Une réservation annulée ne bloque plus.
- [x] Les fermetures bloquent avec **les mêmes bornes** (`fin` exclu)
- [x] `$ignorer` permet d'exclure une réservation précise (utile pour modifier un séjour)
- [x] `estLibre(...): bool`, qui renvoie `conflits(...) === 0`
- [x] Pousser et prévenir A : il l'appelle dans `Controle::demande`
- [x] Commits : `Class Disponibilite fait`

### B1.3 Jeux d'essai de disponibilité
| ✓ | Bungalow | Séjour | Attendu |
|---|---|---|---|
| [x] | Ylang | 14 → 16/01/2027 | Refus : occupé (Rasoa Miora) |
| [x] | Ylang | 13 → 15/01/2027 | Refus : occupé (une nuit en commun) |
| [x] | Ylang | 12 → 16/01/2027 | Refus : occupé |
| [x] | Ylang | 16 → 18/01/2027 | Accepté (arrivée le jour d'un départ) |
| [x] | Vanille | 02 → 04/03/2027 | Refus : fermeture |
| [x] | Vanille | 27/02 → 01/03/2027 | Accepté (départ le jour de la fermeture) |
| [x] | Vanille | 08 → 10/03/2027 | Accepté (arrivée le jour de la réouverture) |
| [x] | Ylang | 13 → 15/01/2027 avec `ignorer` = id de Rasoa | Toujours occupé (Rakoto bloque encore la nuit du 13) |

### B1.4 Fin du niveau 1
- [x] **Q2** dans `NOTES.md` : départ le matin, arrivée l'après-midi, donc aucune nuit commune (exemple : un client part le 14 à 10 h, le suivant arrive le 14 à 14 h)
- [x] Relire `Validation`, `Controle` et la route `/devis` (A) : remarque dans mon journal
- [x] 1 cas limite dans `NOTES.md` (par exemple une réservation annulée sur la même période ne bloque pas)

---

## Partie B2 : niveau 2, remises, taxe, acompte (R8 à R12)

> J'utilise `Tarif::detail`, `Saison::estHaute` et `Argent::arrondi` de A : **attendre qu'ils soient poussés**, ou travailler avec des valeurs fixes en attendant.

### B2.1 Classe `src/Client.php` : `sejoursTermines(PDO $db, string $email, string $jour): int` (R9)
- [x] Normaliser le courriel : `strtolower(trim($email))`
- [x] Requête :
  ```sql
  SELECT COUNT(*) FROM reservation
  WHERE LOWER(TRIM(email)) = :email AND statut = 'CONFIRMEE' AND depart <= :jour
  ```
- [ ] Vérifier au 2026-12-18 : `rakoto@exemple.mg` donne **2** ; `faly@exemple.mg` donne **5** ; `  FALY@Exemple.mg ` donne **5** ; adresse inconnue donne **0**
- [x] Commit : `Class Client creer`

### B2.2 Classe `src/Remise.php` : `choisir(int $nbNuits, int $sejoursTermines, bool $uneNuitHaute): array`
- [x] **R8, longue durée** : ≥ 14 nuits donne 15 % ; ≥ 7 nuits donne 10 % ; sinon 0
- [x] **R9, fidélité** : ≥ 5 séjours donne 8 % ; ≥ 2 séjours donne 5 % ; **0 si au moins une nuit est de haute saison** (non applicable)
- [x] **R10, non-cumul** : on garde la plus forte ; **en cas d'égalité, la longue durée**
- [x] Renvoie `['type' => 'longue durée' | 'fidélité' | nul, 'pourcentage' => int]`
- [x] Montant : `Argent::arrondi($sousTotal, $pourcentage, 100)`
- [x] Commit : `Ajout des remises sans cumul`

### B2.3 Classe `src/Devis.php` : `calculer(PDO $db, array $demande, array $bungalow, string $jour): array`
Ordre de calcul :
```
nuits → prix de chaque nuit → sous-total
      → remise de durée ? remise de fidélité (sauf haute saison) ? → la plus forte
      → net → taxe → total → acompte
```
- [x] `detail = Tarif::detail(...)`, `sousTotal = somme des prix`
- [x] `uneNuitHaute` : au moins une nuit avec `Saison::estHaute`
- [x] `net = sousTotal - remise`
- [x] **R11, taxe** : `2000 * adultes * min(nbNuits, 7)` : les enfants ne paient pas, la taxe n'est jamais remisée
- [x] `total = net + taxe`
- [x] **R12, acompte** :
  - [x] si `Dates::ecartJours($jour, $arrivee) < 7` : acompte = **net entier**
  - [x] sinon : `intdiv($net * 30 + 99999, 100000) * 1000` (30 %, arrondi au millier **supérieur**), puis `min(…, $net)`
- [x] Renvoyer le format attendu par la vue : `lignes` (paires libellé / valeur ; les entiers s'affichent en Ar), `detail`, `reservable => true`, plus `net`, `taxe` et `acompte` en clair pour `Reservation`
- [x] **Aucun `float`**
- [x] Commits : `Calcul de la taxe de séjour`, `Calcul de l'acompte`, `Assemblage du devis`

### B2.4 Jeux d'essai du niveau 2 (2 adultes sauf indication)
| ✓ | | Séjour, client | Nuits | Sous-total | Remise | Net | Taxe | Acompte |
|---|---|---|---|---|---|---|---|---|
| [x] | A | Vanille 4 → 7/02/2027, inconnu | 3 | 612 000 | aucune | 612 000 | 12 000 | 184 000 |
| [x] | B | Vanille 8 → 15/02/2027, inconnu | 7 | 1 332 000 | durée 10 % : 133 200 | 1 198 800 | 28 000 | 360 000 |
| [x] | C | idem B, `faly@exemple.mg` | 7 | 1 332 000 | durée 10 % : 133 200 | 1 198 800 | 28 000 | 360 000 |
| [x] | D | Vanille 8 → 13/02/2027, faly, 3 ad. + 1 enf. | 5 | 936 000 | fidélité 8 % : 74 880 | 861 120 | 30 000 | 259 000 |
| [x] | D2 | Vanille 8 → 13/02/2027, `rakoto@exemple.mg` | 5 | 936 000 | fidélité 5 % : 46 800 | 889 200 | 20 000 | 267 000 |
| [x] | E | Vanille 13 → 18/07/2027, faly | 5 | 1 350 000 | aucune (haute saison) | 1 350 000 | 20 000 | 405 000 |
| [x] | F | Baobab 1 → 15/03/2027, inconnu | 14 | 3 700 000 | durée 15 % : 555 000 | 3 145 000 | 28 000 | 944 000 |
| [x] | G | Baobab 1 → 11/03/2027, inconnu, **jour 2027-02-26** | 10 | 2 600 000 | durée 10 % : 260 000 | 2 340 000 | 28 000 | 2 340 000 |
| [x] | H | Vanille 28/12/2027 → 3/01/2028, inconnu, 2 ad. + 2 enf. | 6 | 1 728 000 | aucune | 1 728 000 | 24 000 | 519 000 |

### B2.5 Fin du niveau 2
- [x] **Q3** dans `NOTES.md` : C, la fidélité existe (8 %) mais est **écartée** par le non-cumul (R10, 10 % > 8 %) ; E, elle **n'existe pas** (R9, haute saison)
- [x] **Q4** dans `NOTES.md` : taxe limitée aux 7 premières nuits, donc 2 000 × 2 adultes × 7 = 28 000
- [ ] Relire `Saison`, `Tarif` et `Argent` (A) : remarque dans mon journal
- [x] Poser l'étiquette **`niveau-2`** : `git tag niveau-2` puis `git push --tags`
- [x] 1 cas limite dans `NOTES.md` (par exemple un séjour 100 % basse saison pour un client fidèle : fidélité appliquée)

---

## Partie B3 : niveau 3, réservation sûre (R15, R9) et `concurrence.php`

### B3.1 Classe `src/Reservation.php` : `reserver(PDO $db, array $demande, string $jour): array`
- [x] **Ne pas faire confiance aux champs cachés** : refaire **tous** les contrôles et **tout** le devis
- [x] Structure obligatoire :
  ```php
  $db->exec('BEGIN IMMEDIATE');          // verrou d'écriture pris DÈS LE DÉBUT
  try {
      $refus = Controle::demande($db, $demande, $jour);   // inclut la disponibilité
      if ($refus) { $db->exec('ROLLBACK'); return ['erreurs' => $refus]; }
      $devis = Devis::calculer($db, $demande, $bungalow, $jour);
      // INSERT INTO reservation (..., net, taxe, verse, cree_le) VALUES (...)
      //   verse = acompte, cree_le = $jour, statut = 'CONFIRMEE'
      $db->exec('COMMIT');
      return [...];
  } catch (\Throwable $e) {
      $db->exec('ROLLBACK');
      throw $e;
  }
  ```
- [x] **Ne pas utiliser** `$db->beginTransaction()` : il fait un `BEGIN` simple, différé, sans verrou immédiat
- [x] Toute sortie (refus, succès, exception) ferme la transaction
- [x] Commit : `Réservation dans une transaction verrouillée`

### B3.2 Route `POST /reserver`
- [x] `$r = Reservation::reserver(Base::ouvrir(), demande(), jourDuFormulaire());`
- [x] Succès : `message` de type `ok` (« Réservation n° X enregistrée, acompte versé : … »). La réservation apparaît dans la liste.
- [x] Refus : `message` de type `erreur`, ou `resultat['erreurs']`, avec la saisie réaffichée
- [x] Commit : `Ajout de la route de réservation`

### B3.3 Jeux d'essai de réservation
- [x] Vanille du 10 au 15/08/2027, client inconnu, jour 2026-12-18 : enregistrée avec net **1 458 000**, taxe **20 000**, versé **438 000**
- [x] Réserver **deux fois de suite** le même séjour : la seconde est **refusée** (occupé)
- [x] Après annulation par A, recréer la **même** réservation : **acceptée**
- [x] **R9 au niveau 3** : un séjour **annulé** ou **futur** ne compte pas comme séjour terminé
  - [x] Futur : au 2026-12-18, Rakoto a 3 réservations confirmées, mais `sejoursTermines` donne **2** (janvier 2027 n'est pas terminé). Au 2027-01-14, cela donne **3**.
  - [x] Annulé : annuler le séjour de Rakoto de janvier 2027 (jour 2027-01-03), puis au 2027-01-20 `sejoursTermines` donne toujours **2**

### B3.4 Script `concurrence.php` (à la racine)
- [x] Travailler sur une **copie** de la base (par exemple `data/concurrence.sqlite`, recréée à chaque lancement depuis `schema.sql` et `seed.sql`)
- [x] Ouvrir **deux connexions PDO** (`$c1`, `$c2`) sur ce même fichier, avec `PDO::ATTR_TIMEOUT` à 1 seconde
- [x] **(a) Sans verrou** : `$c1` vérifie (libre), `$c2` vérifie (libre), `$c1` insère, `$c2` insère, puis afficher « 2 réservations sur la même période : double réservation »
- [x] **(b) Avec ma méthode** : `$c1` fait `BEGIN IMMEDIATE` (transaction en cours) ; `$c2` tente `Reservation::reserver`, est **bloquée** (exception « database is locked ») et le script l'affiche ; `$c1` insère et fait `COMMIT` ; `$c2` réessaie et est **refusée** (bungalow occupé)
- [x] Afficher clairement chaque étape (`echo`)
- [x] Lancer : `php concurrence.php`, puis coller la sortie dans `NOTES.md`
- [x] Commit : `Script de preuve de concurrence`

### B3.5 Fin du niveau 3
- [x] **Q7** dans `NOTES.md` : séquence `C1 vérifie → C2 vérifie → C1 insère → C2 insère` ; avec `BEGIN IMMEDIATE`, C2 ne peut même pas commencer sa vérification tant que C1 n'a pas terminé
- [x] Relire `Annulation` et la route `/annuler` (A) : remarque dans mon journal
- [ ] A pose l'étiquette `niveau-3`
- [x] 1 cas limite dans `NOTES.md` (par exemple une exception au milieu de l'insertion : `ROLLBACK`, la base n'est pas bloquée)

---

## Partie B4 : Bonus B, la base se défend elle-même

- [x] Fichier `bonus-declencheur.sql` :
  ```sql
  CREATE TRIGGER pas_de_chevauchement
  BEFORE INSERT ON reservation
  WHEN NEW.statut = 'CONFIRMEE' AND EXISTS (
    SELECT 1 FROM reservation
    WHERE id_bungalow = NEW.id_bungalow AND statut = 'CONFIRMEE'
      AND arrivee < NEW.depart AND depart > NEW.arrivee)
  BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
  END;
  ```
- [x] Ajouter à la fin du fichier deux `INSERT` directs : le premier passe, le second échoue avec `CHEVAUCHEMENT`
- [x] Tester avec `Get-Content bonus-declencheur.sql | sqlite3 data/bungalows.sqlite`, ou avec un petit script PHP
- [x] Réfléchir : faut-il aussi un déclencheur `BEFORE UPDATE` (repasser une réservation annulée en `CONFIRMEE`) ?
  - Oui, il le faut: pour empêcher de repasser une réservation ANNULEE en CONFIRMEE sur un créneau déjà pris (ou de modifier id_bungalow / arrivee / depart vers un conflit)
- [x] **Question bonus** dans `NOTES.md` : non, `BEGIN IMMEDIATE` reste utile. Le déclencheur est un filet de sécurité, mais l'application doit afficher un refus clair, calculer le devis sur un état stable et éviter les erreurs brutes. Les deux sont complémentaires (défense en profondeur).
- [ ] Commit : `Bonus B : déclencheur contre les chevauchements`

---

## Partie B5 : livraison (ma part)

- [ ] Capture d'une réservation enregistrée, dans `captures/`
- [ ] Mes classes décrites dans la section « Architecture » de `NOTES.md`
- [ ] Mes 3 cas limites dans `NOTES.md`
- [ ] Réponses Q1, Q2, Q3, Q4, Q7 et question bonus dans `NOTES.md`
- [ ] Mon journal et mon journal IA complets, **déplacés dans `journal/`** (`journal/journal-ETU004250.md`, `journal/journal-ia-ETU004250.md`)
- [ ] Cases de la déclaration cochées dans mon journal IA
- [ ] Je sais expliquer `Validation`, `Saison`, `Tarif` et `Annulation` (le code de Funaki)
