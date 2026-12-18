# Journal d'usage de l'IA individuel

**Nom et prénom :** RAFANOMEZANTSOA Funaki Live
**Numéro étudiant :** ETU004169
**Binôme avec :** SANORANA Coralie (ETU004250)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Je reste responsable du code livré : je dois pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Mes modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h50 | Antigravity (Gemini) | Écrire les classes Argent, Validation, Controle et la route POST /devis (niveau 1, R1, R3, R4) | Gardée | Aucune | 10 refus du niveau 1 testés avec curl, dont le 30 février et le bungalow 99 | `c441c79`, `54ac1de`, `21fdba6` |
| 2 | 12h25 | Antigravity (Gemini) | Écrire Saison, Tarif (prix d'une nuit, détail, séjour minimal) et le refus R7 dans Controle (R5, R6, R7) | Gardée | Aucune | Bornes des saisons, prix 180 000 / 216 000 / 324 000, sous-totaux A à H, séjours minimaux 24→27/12, 14→16/07, 20→23/12 | `816dadb`, `0e7f39d`, `ff0f898` |
| 3 | 13h20 | Antigravity (Gemini) | Afficher le devis complet dans `POST /devis` et trouver pourquoi tout devis valide plantait | Gardée | Aucune | `TypeError` reproduite (ordre des arguments de `Tarif::detail` dans `Devis`), puis exemples A à H rejoués par la page : tous corrects | `1b95362`, `7d55006` |
| 4 | 14h05 | Antigravity (Gemini) | Écrire l'annulation (`Annulation::bareme`, `annuler`) et la route `POST /annuler/@id` à partir de la table de décision (R13, R14) | Gardée | Aucune | 7 essais d'annulation de l'énoncé et 10 cas de refus ou de bornes, sur une base neuve en mémoire : 17 sur 17 | `6baf470`, `6cc6cbe` |
| 5 | 15h15 | Antigravity (Gemini) | Relire et exécuter `Reservation` et `concurrence.php` de Coralie | Gardée | Aucune | `concurrence.php` lancé (a et b conformes) ; double réservation refusée, recréation après annulation acceptée, transaction fermée après une exception | `e6d913c` |
| 6 | 15h25 | Antigravity (Gemini) | Masquer le bouton « Réserver » après succès et écrire le bonus A (classe `Recherche`, route, formulaire) | Gardée | Aucune | Ylang 2 nuits dès le 10/01 : 16/01 ; Vanille 3 nuits dès le 01/03 : 08/03 ; Ylang bloqué : aucune ; 4 refus | `6571ea2`, `324d842` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment je l'ai repéré : en testant le séjour minimal, l'IA attendait « 1 nuit minimum » pour le 20 → 23 décembre. C'est faux : ces 3 nuits sont en haute saison (à partir du 15/12), donc le minimum est 3. L'énoncé (« accepté ») l'a confirmé.
2. Une chose comprise grâce à elle : `declare(strict_types=1)` a fait planter tout de suite l'appel à `Tarif::detail` avec des arguments inversés, au lieu de calculer en silence des prix faux.
3. Une règle (R1 à R15) que je sais maintenant expliquer sans elle : R14, où seule la nuit d'arrivée décide de la saison, ce qui donne 30 % pour une arrivée le 14/07 et 70 % le 15/07, 13 jours avant.

## Déclaration

- [ok] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ok] Je peux expliquer l'ensemble du code livré.
