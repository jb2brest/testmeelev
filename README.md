# Test Me — portail d'achat fictif pour apprendre le test logiciel

**Test Me** est une application web PHP volontairement simple qui imite un portail
d'achat en ligne. 

Aucun paiement réel n'a lieu : la passerelle bancaire est simulée.

---

## 1. Installation

Prérequis : **PHP 8.3 ou supérieur** (extensions `json`, `mbstring`, `session`).
Composer est fourni sous la forme `composer.phar` à la racine.

```bash
php composer.phar install     # dépendances (PHPUnit uniquement)
php bin/seed.php              # crée data/db.json avec les données de démonstration
php -S 127.0.0.1:8000 -t public public/index.php
```

L'application est ensuite disponible sur <http://127.0.0.1:8000>.

**Mise en ligne** : publier le projet dans un dossier (ex. `/testme/`) est
géré — l'application détecte son chemin d'installation et préfixe tous ses
liens. Pensez à téléverser les fichiers cachés `.htaccess`, sinon Apache répond
`403 Forbidden` sur `/testme/`. Procédure, permissions et diagnostic :
`docs/deploiement.md`, puis `php bin/diagnostic.php` sur le serveur.

Raccourcis équivalents : `make install`, `make seed`, `make serve`.

> La base de données est **un seul fichier JSON** : `data/db.json`.
> `php bin/seed.php` le régénère à l'identique et efface les commandes créées
> pendant un TP.

## 2. Comptes de démonstration

| Rôle | Adresse e-mail | Mot de passe | Espace |
|---|---|---|---|
| Client | `client@testme.fr` | `Client123!` | catalogue, panier, commande, historique |
| Client (2ᵉ) | `client2@testme.fr` | `Client123!` | idem |
| Administrateur | `admin@testme.fr` | `Admin123!` | produits, comptes, commandes |
| Comptable | `comptable@testme.fr` | `Compta123!` | encaissements, TVA, export CSV |
| Expéditeur | `expediteur@testme.fr` | `Exped123!` | préparation, expédition, livraison |

N'importe qui peut aussi créer un compte **client** depuis `/inscription`.

## 3. Cartes bancaires de test

| Numéro | Résultat |
|---|---|
| `4242 4242 4242 4242` | paiement **accepté** |
| `4000 0000 0000 0002` | paiement **refusé** (provision insuffisante) |

Date d'expiration au format `MM/AA` (une date passée est refusée), cryptogramme
de 3 ou 4 chiffres. Tout autre numéro est rejeté : ce portail n'accepte que ces
deux cartes, ce qui rend les scénarios reproductibles.

## 4. Ce que l'application fait

- **Catalogue public, sans authentification** : `/produits` avec recherche,
  filtre par catégorie et tri ; fiche produit `/produit/{id}`.
- **Panier** (client connecté) : ajout, modification de quantité, suppression,
  totaux HT / TVA 20 % / TTC.
- **Commande simulée** : adresse de livraison, carte de test, création d'une
  commande `CMD-AAAA-NNNN` et d'un paiement.
- **Espace administrateur** `/admin` : tableau de bord, CRUD produits, comptes,
  changement de statut des commandes (une annulation remet les articles en stock).
- **Espace comptable** `/comptabilite` : transactions, TVA collectée,
  rapprochement bancaire, export CSV (`;`).
- **Espace expéditeur** `/expedition` : commandes à préparer, expédition avec
  numéro de suivi, livraison.

## 5. Vérifier l'application

```bash
php vendor/bin/phpunit --testsuite saine     # 119 tests doivent passer
php vendor/bin/phpunit --testsuite defauts   # 9 tests échouent : ce sont les défauts à trouver
php vendor/bin/phpunit                       # les deux suites
```

La suite **saine** protège le comportement attendu. La suite **defauts**
contient, pour chaque défaut planté, un test qui décrit le comportement correct :
il échoue aujourd'hui et passera au vert quand le défaut sera corrigé. Le
catalogue des défauts est réservé au formateur (voir
`docs/formateur/defauts.md`).

## 6. Organisation du code

```
bin/seed.php              réinitialisation de la base JSON
public/index.php          point d'entrée unique (front controller)
public/assets/style.css   feuille de style
src/Application.php       assemblage : services, contrôleurs, routes
src/Controller/           un contrôleur par espace fonctionnel
src/Domain/               règles métier : panier, prix/TVA, carte, paiement
src/Http/                 requête, réponse, routeur, session, rendu des vues
src/Repository/           accès aux collections du fichier JSON
src/Security/Csrf.php     protection des formulaires
src/Service/              authentification, commande, panier en session, messages
src/Storage/JsonDatabase  lecture/écriture transactionnelle du fichier JSON
src/Support/              horloge, montants, fonctions de gabarit
tests/                    suites PHPUnit classées par caractéristique ISO 25010
views/                    gabarits PHP (une page = un fichier)
docs/                     plan de tests, ISO 25010, exercices, dossier formateur
```

Conventions utiles pour l'automatisation : chaque élément d'interface
significatif porte un attribut `data-testid` stable (`champ-email`,
`bouton-connexion`, `carte-produit`, `total-ttc`, `flash`…).

## 7. Documentation

| Fichier | Contenu |
|---|---|
| `docs/deploiement.md` | mise en ligne : 403 Forbidden, document root, permissions, Apache/Nginx |

## 8. Limites assumées

- Pas de vrai serveur bancaire, pas d'envoi d'e-mail, pas de facture PDF.
- Le stockage JSON convient à un TP (verrou `flock` + écriture atomique), pas à
  la production.
- Les jetons CSRF sont propres à chaque session : un script de test doit lire le
  jeton du formulaire avant chaque POST.
