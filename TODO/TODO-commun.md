# TODO commun : Bungalows de Nosy Be

**Binôme :**
- **A : RAFANOMEZANTSOA Funaki Live (ETU004169)**, voir [TODO-A-ETU004169.md](TODO-A-ETU004169.md)
- **B : SANORANA Coralie (ETU004250)**, voir [TODO-B-ETU004250.md](TODO-B-ETU004250.md)

Ce fichier contient ce qui se fait **à deux** : mise en place, contrat de nommage, relectures, étiquettes et livraison.

---

## Partie 0 : mise en place (avant de coder)

- [ok] **0.1** Créer le dépôt **public** (GitHub ou GitLab.com), sans README ni licence. *(A)*
- [ok] **0.2** Ajouter B comme collaboratrice avec droit d'écriture. *(A)*
- [ok] **0.3** `git remote add origin <adresse>`, puis `git push -u origin main`. *(A)*
- [ok] **0.4** `git clone <adresse>`, puis `composer install` (ou `php composer.phar install`). *(B)*
- [ok] **0.5** Chacun vérifie que `php -S localhost:8000 -t public` affiche la page sur http://localhost:8000.
- [ok] **0.6** Vérifier que le dépôt s'ouvre dans une fenêtre de navigation privée, sans être connecté.
- [ok] **0.7** Ne pas commiter `composer.phar` : l'ajouter à `.git/info/exclude` (exclusion locale) ou le supprimer après `composer install`.
- [ok] **0.8** Chacun configure **son propre** compte Git : `git config user.name` et `git config user.email`. Le hash noté dans un journal doit correspondre à un commit de son auteur.
- [ok] **0.9** Remplir l'en-tête de `NOTES.md` (binôme, groupe) et le tableau de répartition (voir plus bas).

### Règles de travail
- Au moins **un commit par tâche**, avec un message court en français (« Ajout du contrôle de capacité »).
- `git pull` avant de commencer, `git push` après **chaque** commit.
- Après chaque commit, noter le hash (`git log --oneline`, 7 caractères) dans **son** journal, puis valider le journal dans le commit suivant.
- Chaque usage de l'IA est noté dans **son** journal IA (obligation de l'énoncé, section 1.6).
- **Date du jour simulée** pour tous les essais : `2026-12-18`, sauf indication contraire.
- Pour repartir d'une base neuve : supprimer `data/bungalows.sqlite`.

---

## Partie 1 : contrat de nommage (à valider ensemble AVANT le niveau 1)

Toutes les classes sont dans `src/`, espace de noms `Bungalows`. Les dates sont des textes `AAAA-MM-JJ` et les montants des entiers. **La date du jour est toujours un paramètre.**

| Classe / méthode | Auteur | Rôle |
|---|---|---|
| `Argent::arrondi(int $valeur, int $pourcentage, int $diviseur): int` | A | `intdiv($valeur * $pourcentage + intdiv($diviseur, 2), $diviseur)` |
| `Validation::verifier(array $demande, ?array $bungalow, string $jour): array` | A | R1, R3, R4 et bungalow inexistant. Renvoie la liste des refus (textes). |
| `Disponibilite::conflits(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): int` | B | R2 : une requête SQL qui compte réservations et fermetures en conflit |
| `Disponibilite::estLibre(...): bool` | B | `conflits(...) === 0` |
| `Saison::coefficient(string $nuit): int` | A | R5 : 150, 120 ou 100 |
| `Saison::estHaute(string $nuit): bool` | A | `coefficient($nuit) === 150` (sert à R9 et R14) |
| `Tarif::prixNuit(int $prixBase, string $nuit): int` | A | R5 et R6 |
| `Tarif::detail(int $prixBase, string $arrivee, string $depart): array` | A | `[[nuit, prix], ...]` |
| `Tarif::sejourMinimal(array $nuits): int` | A | R7 : 5, 3 ou 1 |
| `Client::sejoursTermines(PDO $db, string $email, string $jour): int` | B | R9 : comptage en SQL |
| `Remise::choisir(int $nbNuits, int $sejoursTermines, bool $uneNuitHaute): array` | B | R8 à R10 : `['type' => 'longue durée'/'fidélité'/null, 'pourcentage' => int]` |
| `Devis::calculer(PDO $db, array $demande, array $bungalow, string $jour): array` | B | sous-total, remise, net, taxe, total, acompte, détail |
| `Controle::demande(PDO $db, array $demande, string $jour): array` | A | Enchaîne validation, R7 et R2 dans l'ordre de la section 2.4. Renvoie les refus. |
| `Annulation::bareme(string $arrivee, string $jourAnnulation): int` | A | R13 et R14 : pourcentage 0, 30, 70 ou 100 |
| `Annulation::annuler(PDO $db, int $id, string $jour): array` | A | Contrôles, calcul et `UPDATE` logique |
| `Reservation::reserver(PDO $db, array $demande, string $jour): array` | B | R15 : `BEGIN IMMEDIATE`, contrôles, devis, `INSERT`, `COMMIT`/`ROLLBACK` |

> Si un nom change, mettez à jour ce tableau **et** prévenez l'autre avant de pousser.

### Qui écrit quoi dans `public/index.php`
| Route | Auteur | Niveau |
|---|---|---|
| `POST /devis` (contrôles) | A | 1 |
| `POST /devis` (ajout du devis) | A, avec `Devis::calculer` de B | 2 |
| `POST /reserver` | B | 3 |
| `POST /annuler/@id` | A | 3 |

Les routes restent **courtes** : lire la saisie, appeler une classe, puis `page([...])`. Aucune règle de gestion dans `index.php`.

---

## Partie 2 : relectures croisées et étiquettes

| Fin de niveau | A relit… | B relit… | Étiquette posée par | Commande |
|---|---|---|---|---|
| 1 | `Disponibilite` (B) | `Validation`, `Controle`, route `/devis` (A) | **A** | `git tag niveau-1` puis `git push --tags` |
| 2 | `Remise`, `Client`, `Devis` (B) | `Saison`, `Tarif`, `Argent` (A) | **B** | `git tag niveau-2` puis `git push --tags` |
| 3 | `Reservation`, `concurrence.php` (B) | `Annulation`, route `/annuler` (A) | **A** | `git tag niveau-3` puis `git push --tags` |

- [ ] Relecture niveau 1 faite par A et par B, remarques notées dans les journaux
- [ ] Étiquette `niveau-1` poussée
- [ ] Relecture niveau 2 faite par A et par B
- [ ] Étiquette `niveau-2` poussée
- [ ] Relecture niveau 3 faite par A et par B
- [ ] Étiquette `niveau-3` poussée

Pour chaque relecture : lire le code, rejouer **2 jeux d'essai** de l'autre, écrire **une remarque** (lisibilité, cas oublié, duplication…) et noter le hash relu et le hash de la correction.

---

## Partie 3 : `NOTES.md` (à remplir ensemble au fil du travail)

- [ ] En-tête : `RAFANOMEZANTSOA Funaki Live (A)` et `SANORANA Coralie (B)`, groupe
- [ ] Tableau de répartition :
  | Niveau | A (ETU004169) | B (ETU004250) |
  |---|---|---|
  | 1 | Validation R1, R3, R4, route `/devis` | Disponibilité R2 |
  | 2 | Saisons, week-end, séjour minimal R5 à R7 | Remises, taxe, acompte R8 à R12 |
  | 3 | Annulation R13, R14, route `/annuler` | Réservation sûre R9, R15, `/reserver`, `concurrence.php` |
  | Bonus | Bonus A (prochaine arrivée libre) | Bonus B (déclencheur) |
- [ ] Architecture : une ligne par classe de `src/` *(chacun écrit ses classes)*
- [ ] **Au moins 5 cas limites** (exigence, cas, décision, vérification) : A en écrit 3, B en écrit 3
- [ ] Table de décision de l'annulation *(A)*
- [ ] Réponses aux questions :
  - Q1 (condition de chevauchement) : **B**
  - Q2 (arrivée le jour d'un départ) : **B**
  - Q3 (non cumulable / non applicable) : **B**
  - Q4 (taxe limitée à 7 nuits) : **B**
  - Q5 (14 juillet / 15 juillet) : **A**
  - Q6 (pourquoi pas de `DELETE`) : **A**
  - Q7 (séquence de double réservation, `BEGIN IMMEDIATE`) : **B**
  - Question bonus (le déclencheur rend-il `BEGIN IMMEDIATE` inutile ?) : **B**
- [ ] Le bogue le plus instructif : choisir ensemble (5 lignes : symptôme, cause, correction)

---

## Partie 4 : livraison

- [ ] Captures d'écran dans un dossier `captures/` :
  - [ ] un devis (A)
  - [ ] un refus (A)
  - [ ] une réservation (B)
  - [ ] une annulation (A)
- [ ] `concurrence.php` présent à la racine *(B)*
- [ ] Journaux présents **dans `journal/`** sous les noms exigés par l'énoncé :
  - [ ] `journal/journal-ETU004169.md` et `journal/journal-ia-ETU004169.md`
  - [ ] `journal/journal-ETU004250.md` et `journal/journal-ia-ETU004250.md`
  > Les brouillons tenus dans `jornaux-official/` doivent être déplacés dans `journal/` (`git mv`) avant la clôture : l'enseignant les cherche là.
- [ ] Tous les hash des journaux sont visibles dans l'historique en ligne
- [ ] Étiquettes `niveau-1`, `niveau-2`, `niveau-3` visibles en ligne
- [ ] Dernier `git push` et `git push --tags` faits **avant la clôture**
- [ ] Contrôle final en navigation privée : code, journaux, NOTES et captures visibles
- [ ] Chacun sait **expliquer et modifier** tout le code, y compris celui de l'autre
