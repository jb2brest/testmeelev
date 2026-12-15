# Plan de tests manuels — Test Me

Document à remplir par les étudiants. Chaque cas de test est étiqueté avec une
caractéristique **ISO/IEC 25010** (voir `iso-25010.md`).

## Mode d'emploi

1. Réinitialisez la base avant la campagne : `php bin/seed.php`.
2. Ouvrez <http://127.0.0.1:8000> (ou l'URL fournie par le formateur).
3. Exécutez les cas dans l'ordre, en notant pour chacun :

| Statut | Signification |
|---|---|
| **OK** | le résultat observé correspond au résultat attendu |
| **KO** | écart constaté → ouvrir une fiche d'anomalie |
| **BLO** | impossible d'exécuter (précondition non remplie) |

4. Pour chaque **KO**, remplissez une fiche d'anomalie (modèle en fin de document).

Comptes : `client@testme.fr / Client123!`, `admin@testme.fr / Admin123!`,
`comptable@testme.fr / Compta123!`, `expediteur@testme.fr / Exped123!`.
Cartes : `4242 4242 4242 4242` (acceptée), `4000 0000 0000 0002` (refusée),
expiration `12/30`, CVV `123`.

---

## A. Catalogue public (sans authentification)

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-01 | Accès au catalogue sans compte | Ouvrir `/produits` | La liste s'affiche avec 12 produits, aucun écran de connexion | Adéquation fonctionnelle | |
| CT-02 | Fiche produit | Cliquer sur « Casque audio Studio Pro » | Nom, prix 129,99 €, stock et description affichés | Adéquation fonctionnelle | |
| CT-03 | Recherche | Saisir `câble` dans la recherche | Seuls les produits contenant « câble » restent affichés ; compteur mis à jour | Adéquation fonctionnelle | |
| CT-04 | Recherche sans résultat | Saisir `xyzabc` | Message « Aucun produit ne correspond… », pas d'erreur technique | Facilité d'utilisation | |
| CT-05 | Filtre + tri | Catégorie = Audio, tri = prix croissant | Liste filtrée et ordonnée du moins cher au plus cher | Adéquation fonctionnelle | |
| CT-06 | Produit inexistant | Ouvrir `/produit/inexistant` | Page 404 avec message clair et liens de retour | Facilité d'utilisation | |
| CT-07 | Accès à l'URL d'un produit en rupture | Fiche « Déshumidificateur compact » | Stock 0 signalé (« rupture »), pas de commande possible | Adéquation fonctionnelle | |

## B. Compte client et authentification

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-08 | Inscription valide | `/inscription` avec nom, e-mail neuf, mot de passe ≥ 8 caractères | Compte créé, connexion immédiate, retour au catalogue | Adéquation fonctionnelle | |
| CT-09 | Inscription avec mot de passe trop court | Mot de passe `court` | Message « au moins 8 caractères », aucun compte créé | Facilité d'utilisation | |
| CT-10 | Inscription avec e-mail existant | E-mail `client@testme.fr` | Message « Un compte existe déjà avec cette adresse » | Adéquation fonctionnelle | |
| CT-11 | Connexion valide | `client@testme.fr / Client123!` | Retour à l'accueil, nom affiché, menu client visible | Adéquation fonctionnelle | |
| CT-12 | Connexion avec mauvais mot de passe | `client@testme.fr / mauvais` | Refus, message d'erreur, session non ouverte | Sécurité | |
| CT-13 | Connexion e-mail inconnu | `inconnu@testme.fr / quelconque` | Refus (observer attentivement le message affiché) | Sécurité | |
| CT-14 | Accès direct à une page protégée | Ouvrir `/panier` sans être connecté | Redirection vers `/connexion` | Sécurité | |
| CT-15 | Déconnexion | Cliquer « Déconnexion » | Retour à l'accueil, menu visiteur, `/panier` redemande une connexion | Sécurité | |

## C. Panier

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-16 | Ajout au panier | Connecté, fiche produit → quantité 1 → « Ajouter au panier » | Message de confirmation, panier avec 1 ligne, total HT 129,99 € | Adéquation fonctionnelle | |
| CT-17 | Quantité | Ajouter 2 fois le même produit | Une seule ligne, quantité 2, totaux doublés | Adéquation fonctionnelle | |
| CT-18 | Modification de quantité | Passer la quantité à 3 puis « Mettre à jour » | Totaux recalculés, message « Panier mis à jour » | Adéquation fonctionnelle | |
| CT-19 | Quantité zéro | Mettre la quantité à 0 | Ligne supprimée, panier vide si c'était la seule | Adéquation fonctionnelle | |
| CT-20 | Suppression | « Retirer » sur une ligne | Ligne absente, autres lignes conservées | Adéquation fonctionnelle | |
| CT-21 | Totaux et TVA | Panier : 3 articles à 9,99 € | HT 29,97 €, TVA 5,99 €, TTC 35,96 € (vérifier au centime) | Adéquation fonctionnelle | |
| CT-22 | Stock dépassé | Panier : 5 exemplaires d'un produit à 2 en stock | Alerte « Stock insuffisant » avant paiement | Fiabilité | |
| CT-23 | Panier persistant | Recharger la page du panier | Le contenu est conservé | Fiabilité | |

## D. Commande et paiement

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-24 | Paiement accepté | Carte `4242 4242 4242 4242`, `12/30`, CVV `123` | Commande créée `CMD-AAAA-NNNN`, statut « Payée », panier vidé | Adéquation fonctionnelle | |
| CT-25 | Paiement refusé | Carte `4000 0000 0000 0002` | Message « Paiement refusé par la banque », commande annulée, panier conservé | Adéquation fonctionnelle | |
| CT-26 | Carte expirée | Carte acceptée mais expiration `01/20` | Message « La carte est expirée » | Adéquation fonctionnelle | |
| CT-27 | Numéro de carte invalide | `1234 5678 9012 3456` | Message « Le numéro de carte est invalide » | Sécurité | |
| CT-28 | CVV manquant | CVV `1` | Message sur le cryptogramme | Facilité d'utilisation | |
| CT-29 | Adresse incomplète | Laisser la ville vide | Message sur le champ obligatoire, aucun paiement enregistré | Facilité d'utilisation | |
| CT-30 | Suivi de commande | `/mes-commandes` | Les commandes du client apparaissent, pas celles des autres clients | Sécurité | |
| CT-31 | Confirmation | Ouvrir `/commande/{ref}` d'un autre client | Accès refusé (403) | Sécurité | |
| CT-32 | Stock après paiement | Avant/après une commande de 2 articles | Le stock diminue de 2 | Fiabilité | |
| CT-33 | Stock après refus | Paiement refusé de 2 articles | Le stock **ne doit pas** diminuer | Fiabilité | |

## E. Administrateur

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-34 | Accès | `admin@testme.fr`, cliquer « Administration » | Tableau de bord : produits, clients, commandes, encaissements | Adéquation fonctionnelle | |
| CT-35 | Création de produit | `/admin/produits/nouveau`, prix `79,90`, stock `4` | Produit créé, prix affiché 79,90 € dans le catalogue | Adéquation fonctionnelle | |
| CT-36 | Prix invalide | Prix `0` | Message « Le prix doit être un montant positif » | Fiabilité | |
| CT-37 | Référence en doublon | Référence `TM-001` | Message « Cette référence est déjà utilisée » | Fiabilité | |
| CT-38 | Modification | Modifier le nom et le stock d'un produit | Changements visibles dans le catalogue | Adéquation fonctionnelle | |
| CT-39 | Suppression | Supprimer un produit puis ouvrir son ancienne fiche | Produit absent du catalogue, fiche en 404 | Fiabilité | |
| CT-40 | Changement de statut | Passer une commande payée en « en préparation » | Statut mis à jour dans la liste et sur la commande | Adéquation fonctionnelle | |
| CT-41 | Annulation | Annuler une commande payée | Statut « Annulée » et stock restauré | Fiabilité | |

## F. Comptable

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-42 | Accès | `comptable@testme.fr` → « Comptabilité » | Transactions listées, total encaissé, TVA collectée | Adéquation fonctionnelle | |
| CT-43 | Rapprochement | Cliquer « Rapprocher » sur un paiement accepté | Mention « Rapproché », compteur « à rapprocher » décrémenté | Fiabilité | |
| CT-44 | Export CSV | Cliquer « Exporter en CSV » | Fichier `paiements-testme.csv`, séparateur `;`, accents corrects | Compatibilité | |
| CT-45 | TVA collectée | Comparer le KPI « TVA collectée » au calcul manuel (20 % du CA HT) | Écart maximum 1 centime par commande | Adéquation fonctionnelle | |

## G. Expéditeur

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-46 | Accès | `expediteur@testme.fr` → « Expéditions » | Commandes payées prêtes à préparer | Adéquation fonctionnelle | |
| CT-47 | Expédition | « Marquer expédiée » avec un numéro de suivi | Statut « Expédiée », numéro affiché | Adéquation fonctionnelle | |
| CT-48 | Livraison | « Marquer livrée » sur une commande expédiée | Statut « Livrée » | Adéquation fonctionnelle | |
| CT-49 | Commande non payée | Tenter d'expédier une commande annulée | Refus avec message, statut inchangé | Fiabilité | |

## H. Contrôle d'accès (à mener avec plusieurs comptes)

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-50 | Client → administration | Connecté client, ouvrir `/admin` | Accès refusé (403) | Sécurité | |
| CT-51 | Client → comptabilité | Connecté client, ouvrir `/comptabilite` | Accès refusé (403) | Sécurité | |
| CT-52 | Client → expéditions | Connecté client, ouvrir `/expedition` | Accès refusé (403) | Sécurité | |
| CT-53 | Comptable → administration | Connecté comptable, ouvrir `/admin` | Accès refusé (403) | Sécurité | |
| CT-54 | Administrateur → comptabilité | Connecté admin, ouvrir `/comptabilite` | Accès refusé (403) | Sécurité | |

## I. Robustesse et performance

| ID | Cas de test | Étapes | Résultat attendu | ISO 25010 | Statut |
|---|---|---|---|---|---|
| CT-55 | Double clic sur « Payer » | Double-cliquer rapidement sur le bouton de paiement | Une seule commande créée | Fiabilité | |
| CT-56 | Caractères spéciaux | Créer un produit nommé `<script>alert(1)</script>` | Le texte est affiché littéralement, aucune alerte | Sécurité | |
| CT-57 | Jeton CSRF | Soumettre un formulaire après suppression du champ `_token` (outils de développement) | Page « Formulaire expiré » (419), action refusée | Sécurité | |
| CT-58 | Volume | Ajouter 30 produits via `/admin`, puis chronométrer `/produits` | Affichage perçu comme instantané (< 1 s à l'œil) | Efficacité des performances | |
| CT-59 | Rafraîchissement | Recharger plusieurs fois le catalogue | Aucun message d'erreur, contenus identiques | Fiabilité | |
| CT-60 | Base absente | Renommer `data/db.json` puis recharger | Message explicite invitant à lancer `php bin/seed.php` | Fiabilité | |

---

## Modèle de fiche d'anomalie

```
Anomalie n° :
Titre :
Cas de test lié (CT-xx) :
Caractéristique ISO 25010 :
Environnement (navigateur, OS, date) :
Compte utilisé :
Préconditions :
Étapes de reproduction :
  1.
  2.
  3.
Résultat attendu :
Résultat observé :
Reproductible (toujours / parfois / une fois) :
Gravité (bloquant / majeur / mineur / cosmétique) :
Priorité :
Capture d'écran / trace :
```

## Modèle de rapport de campagne

```
Campagne : Test Me — version 1.0
Date :            Testeur :
Nombre de cas exécutés :      OK :      KO :      BLO :
Taux de réussite = OK / (OK + KO) =        %

Répartition des anomalies par caractéristique ISO 25010 :
  Adéquation fonctionnelle :
  Efficacité des performances :
  Compatibilité :
  Facilité d'utilisation :
  Fiabilité :
  Sécurité :
  Maintenabilité :
  Portabilité :

Risques principaux (3 maximum) :
Recommandation de mise en production (favorable / favorable avec réserves /
défavorable) et justification :
```
