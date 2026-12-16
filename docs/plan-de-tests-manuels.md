# Plan de tests manuels — Test Me

Document à remplir par les étudiants. Chaque cas de test est étiqueté avec une
caractéristique **ISO/IEC 25010** (voir `iso-25010.md`).

## Mode d'emploi

1. Réinitialisez la base avant la campagne : `php bin/seed.php`.
2. Démarrez l'application : `php -S 127.0.0.1:8000 -t public public/index.php`.
3. **Toutes les URL de ce document sont absolues** et reposent sur l'URL de base
   `http://127.0.0.1:8000`. Si le formateur fournit une autre adresse (ex.
   `https://testme.exemple.fr/testme/public`), remplacez ce préfixe partout.
4. Exécutez les cas dans l'ordre. Chaque cas est décrit par **un tableau
   d'étapes** à trois colonnes :
   - **N°** : numéro d'étape, à exécuter dans l'ordre ;
   - **Action attendue** : ce que le testeur doit faire (page à ouvrir, champ à
     remplir, bouton à cliquer) ;
   - **Contrôle** : ce que le testeur doit observer et vérifier pour décider du
     résultat de l'étape.
5. Notez le statut de chaque cas :

| Statut | Signification |
|---|---|
| **OK** | tous les contrôles des étapes correspondent au résultat attendu |
| **KO** | au moins un contrôle est en écart → ouvrir une fiche d'anomalie |
| **BLO** | impossible d'exécuter (précondition non remplie) |

6. Pour chaque **KO**, remplissez une fiche d'anomalie (modèle en fin de document).

### Environnement de référence

Comptes de démonstration (base fraîchement régénérée) :

| Rôle | Adresse e-mail | Mot de passe | Page d'arrivée après connexion |
|---|---|---|---|
| Client | `client@testme.fr` | `Client123!` | `http://127.0.0.1:8000/` |
| Client (2ᵉ) | `client2@testme.fr` | `Client123!` | `http://127.0.0.1:8000/` |
| Administrateur | `admin@testme.fr` | `Admin123!` | `http://127.0.0.1:8000/admin` |
| Comptable | `comptable@testme.fr` | `Compta123!` | `http://127.0.0.1:8000/comptabilite` |
| Expéditeur | `expediteur@testme.fr` | `Exped123!` | `http://127.0.0.1:8000/expedition` |

Cartes de test : `4242 4242 4242 4242` (acceptée), `4000 0000 0000 0002`
(refusée), expiration `12/30`, cryptogramme `123`.

Repères de la base de démonstration (à vérifier en début de campagne) :

| Donnée | Valeur attendue |
|---|---|
| Produits au catalogue | 12 (tous actifs), 4 catégories |
| Commandes existantes | `CMD-AAAA-0001` à `CMD-AAAA-0004` (`AAAA` = année en cours) |
| Commandes de `client@testme.fr` | `CMD-AAAA-0001` (Livrée), `CMD-AAAA-0002` (Expédiée) |
| Commandes de `client2@testme.fr` | `CMD-AAAA-0003` (Annulée), `CMD-AAAA-0004` (Payée) |
| Paiements « à rapprocher » (comptable) | 2 |

Les deux notes de bas de page de chaque test (préconditions, ISO 25010, statut)
se remplissent après exécution du tableau d'étapes.

---

## A. Catalogue public (sans authentification)

### CT-01 — Accès au catalogue sans compte

- **Préconditions** : session neuve, aucun compte connecté.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produits` | La page « Catalogue » s'affiche directement, sans redirection vers la connexion |
| 2 | Compter les cartes produit et lire le compteur sous le formulaire de filtres | 12 cartes produit visibles et compteur « 12 produits trouvés » |
| 3 | Observer l'en-tête de page | Liens « Connexion » et « Créer un compte » présents, aucun nom d'utilisateur ni bouton « Déconnexion » |

### CT-02 — Fiche produit

- **Préconditions** : session visiteur.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produits` | La carte « Casque audio Studio Pro » est présente |
| 2 | Cliquer sur la carte « Casque audio Studio Pro » | L'URL devient `http://127.0.0.1:8000/produit/prd_001` |
| 3 | Contrôler le contenu de la fiche | Titre « Casque audio Studio Pro », prix « 129,99 € », mention « 12 unité(s) disponible(s) », description et référence `TM-001` affichés |

### CT-03 — Recherche

- **Préconditions** : session visiteur, base fraîche.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produits` | 12 produits affichés |
| 2 | Saisir `câble` dans le champ « Recherche » puis cliquer sur « Filtrer » | L'URL devient `http://127.0.0.1:8000/produits?q=c%C3%A2ble&categorie=&tri=nom` et la liste est restreinte aux produits contenant « câble » |
| 3 | Lire le compteur et les résultats | Compteur « 2 produits trouvés » ; seules les cartes « Câble USB-C 2 m » et « Casque audio Studio Pro » restent affichées |

### CT-04 — Recherche sans résultat

- **Préconditions** : session visiteur.
- **Caractéristique ISO 25010** : Facilité d'utilisation.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produits` | Le formulaire de recherche est affiché |
| 2 | Saisir `xyzabc` puis cliquer sur « Filtrer » | L'URL devient `http://127.0.0.1:8000/produits?q=xyzabc&categorie=&tri=nom` |
| 3 | Lire le corps de page | Compteur « 0 produit trouvé » et message « Aucun produit ne correspond à votre recherche. Essayez un autre mot-clé ou retirez les filtres. », aucune erreur technique ni page blanche |

### CT-05 — Filtre par catégorie et tri par prix

- **Préconditions** : session visiteur.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produits` | La barre de filtres propose les catégories Audio, Accessoires, Informatique, Maison |
| 2 | Choisir la catégorie « Audio », le tri « Prix croissant » puis cliquer sur « Filtrer » | L'URL devient `http://127.0.0.1:8000/produits?q=&categorie=Audio&tri=prix_croissant` |
| 3 | Lire la liste obtenue | Compteur « 3 produits trouvés » ; ordre : « Écouteurs filaires Basic » 19,90 €, « Enceinte Bluetooth Nomade » 59,90 €, « Casque audio Studio Pro » 129,99 € |

### CT-06 — Produit inexistant

- **Préconditions** : session visiteur.
- **Caractéristique ISO 25010** : Facilité d'utilisation.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produit/inexistant` | Le serveur répond avec le code HTTP 404 (onglet Réseau des outils de développement) |
| 2 | Lire le contenu de la page | Mention « Erreur 404 », titre « Élément introuvable », message « Ce produit n'existe pas ou n'est plus commercialisé. » |
| 3 | Cliquer sur « Voir le catalogue » | Retour au catalogue `http://127.0.0.1:8000/produits`, liste complète affichée |

### CT-07 — Fiche d'un produit en rupture

- **Préconditions** : session visiteur puis client `client@testme.fr` si l'étape 3 est exécutée.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produit/prd_012` | Le produit « Déshumidificateur compact » s'affiche avec le prix 149,90 € |
| 2 | Lire la ligne de stock | Mention « Produit en rupture de stock », aucune mention « unité(s) disponible(s) » |
| 3 | Connecté avec `client@testme.fr`, contrôler le formulaire d'ajout | La quantité maximale du champ est 1 et l'ajout au panier produit l'alerte de stock « 1 demandé(s) pour 0 en stock » dans `http://127.0.0.1:8000/panier` |

## B. Compte client et authentification

### CT-08 — Inscription valide

- **Préconditions** : session visiteuse, adresse e-mail jamais utilisée.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/inscription` | Formulaire avec les champs nom, e-mail, mot de passe et confirmation |
| 2 | Saisir nom `Test Etudiant`, e-mail `etudiant.ct08@testme.fr`, mot de passe `Motdepasse1!` et la même confirmation, puis cliquer sur « Créer mon compte » | Redirection vers `http://127.0.0.1:8000/produits` (code HTTP 302 puis 200) |
| 3 | Lire le message et l'en-tête | Message « Votre compte client a été créé. Bonne visite ! », nom « Test Etudiant » affiché, badge de rôle `client`, lien « Panier » présent |
| 4 | Recharger `http://127.0.0.1:8000/panier` | Le panier est accessible sans nouvelle saisie d'identifiants (session ouverte) |

### CT-09 — Inscription avec mot de passe trop court

- **Préconditions** : session visiteuse.
- **Caractéristique ISO 25010** : Facilité d'utilisation.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/inscription` | Le champ mot de passe impose `minlength="8"` (onglet Éléments) |
| 2 | Dans les outils de développement, supprimer l'attribut `minlength` des deux champs mot de passe, saisir `court` dans les deux, puis valider « Créer mon compte » | Le formulaire part bien vers le serveur (onglet Réseau) : la validation est aussi faite côté serveur |
| 3 | Lire les messages d'erreur | Message « Le mot de passe doit contenir au moins 8 caractères. », code HTTP 422, nom et e-mail conservés dans le formulaire |
| 4 | Se connecter avec l'e-mail saisi et `court` | La connexion est refusée : aucun compte n'a été créé |

### CT-10 — Inscription avec un e-mail déjà utilisé

- **Préconditions** : session visiteuse, compte `client@testme.fr` existant.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/inscription` | Formulaire d'inscription affiché |
| 2 | Saisir nom `Doublon`, e-mail `client@testme.fr`, mot de passe `Motdepasse1!` (et confirmation identique), puis valider | Le formulaire est réaffiché avec le code HTTP 422 |
| 3 | Lire le message d'erreur | Message « Un compte existe déjà avec cette adresse e-mail. », aucune session ouverte |
| 4 | Se connecter avec `client@testme.fr` / `Client123!` | La connexion réussit : le mot de passe du compte existant n'a pas été écrasé |

### CT-11 — Connexion valide

- **Préconditions** : session visiteuse.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/connexion` | Formulaire avec les champs e-mail et mot de passe |
| 2 | Saisir `client@testme.fr` / `Client123!` puis cliquer sur « Se connecter » | Redirection vers `http://127.0.0.1:8000/` |
| 3 | Lire l'accueil et l'en-tête | Message « Bienvenue Camille Client ! », nom « Camille Client », badge `client`, liens « Mes commandes » et « Panier », bouton « Déconnexion » |

### CT-12 — Connexion avec un mauvais mot de passe

- **Préconditions** : session visiteuse.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/connexion` | Formulaire affiché, aucun message d'erreur |
| 2 | Saisir `client@testme.fr` / `mauvais` puis valider | La page reste sur `http://127.0.0.1:8000/connexion` avec le code HTTP 401 |
| 3 | Lire le message et l'en-tête | Message « Mot de passe incorrect. », aucun nom d'utilisateur affiché, bouton « Déconnexion » absent |
| 4 | Ouvrir `http://127.0.0.1:8000/panier` | Redirection vers `http://127.0.0.1:8000/connexion?suite=%2Fpanier` : la session n'est pas ouverte |

### CT-13 — Connexion avec un e-mail inconnu

- **Préconditions** : session visiteuse, compte inexistant.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/connexion` | Formulaire affiché |
| 2 | Saisir `inconnu@testme.fr` / `quelconque` puis valider | Connexion refusée (code HTTP 401), aucun nom affiché |
| 3 | **Comparer très attentivement** le message obtenu avec celui de CT-12 | Le message doit être identique à celui d'un mauvais mot de passe (« Identifiants incorrects. ») : un message différent (« Aucun compte ne correspond à cette adresse e-mail. ») révèle l'existence d'un compte et constitue une anomalie de sécurité |

### CT-14 — Accès direct à une page protégée

- **Préconditions** : session visiteuse, panier vide.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/panier` | Redirection (code 302) vers `http://127.0.0.1:8000/connexion?suite=%2Fpanier` |
| 2 | Lire la page de connexion | Message « Connectez-vous pour accéder à cette page. », champ e-mail prérempli si l'URL contient `email` |
| 3 | Se connecter avec `client@testme.fr` / `Client123!` | Retour automatique sur `http://127.0.0.1:8000/panier` et non sur l'accueil |

### CT-15 — Déconnexion

- **Préconditions** : `client@testme.fr` connecté, panier contenant un article.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/panier` (connecté) | Le panier et son contenu sont affichés |
| 2 | Cliquer sur le bouton « Déconnexion » de l'en-tête | Redirection vers `http://127.0.0.1:8000/`, message « Vous êtes déconnecté. » |
| 3 | Observer l'en-tête | Liens « Connexion » et « Créer un compte » de retour, plus aucun nom d'utilisateur |
| 4 | Ouvrir `http://127.0.0.1:8000/panier` | Redirection vers `http://127.0.0.1:8000/connexion?suite=%2Fpanier` |

## C. Panier

### CT-16 — Ajout au panier

- **Préconditions** : `client@testme.fr` connecté, panier vide.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produit/prd_001` | Fiche du « Casque audio Studio Pro » affichée, quantité 1 proposée |
| 2 | Cliquer sur « Ajouter au panier » | Redirection vers `http://127.0.0.1:8000/panier`, message « « Casque audio Studio Pro » a été ajouté à votre panier. » |
| 3 | Contrôler le tableau du panier | Une seule ligne (réf. `TM-001`), quantité 1, prix unitaire 129,99 €, total de ligne 129,99 € |
| 4 | Contrôler le pied du tableau | Total HT 129,99 €, TVA (20 %) 26,00 €, Total TTC 155,99 € |

### CT-17 — Ajout répété du même produit

- **Préconditions** : `client@testme.fr` connecté, panier vide.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produit/prd_001` puis cliquer sur « Ajouter au panier » | Une ligne au panier, quantité 1 |
| 2 | Revenir sur `http://127.0.0.1:8000/produit/prd_001` et cliquer de nouveau sur « Ajouter au panier » | Toujours **une seule** ligne pour `prd_001` |
| 3 | Lire la quantité et les totaux | Quantité 2 ; Total HT 259,98 € ; TVA 52,00 € ; Total TTC 311,98 € |

### CT-18 — Modification de quantité

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 × `prd_001`.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/panier` | Ligne `prd_001`, quantité 1 |
| 2 | Saisir `3` dans le champ quantité de la ligne puis cliquer sur « Mettre à jour » | Message « Panier mis à jour. », quantité 3 affichée |
| 3 | Contrôler les totaux | Total de ligne 389,97 € ; Total HT 389,97 € ; TVA 77,99 € ; Total TTC 467,96 € |

### CT-19 — Quantité zéro

- **Préconditions** : `client@testme.fr` connecté, panier avec 2 lignes (dont `prd_001`).
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/panier` | Deux lignes distinctes affichées |
| 2 | Mettre la quantité de la ligne `prd_001` à `0` puis cliquer sur « Mettre à jour » | Message « Panier mis à jour. », ligne `prd_001` absente, l'autre ligne conservée |
| 3 | Mettre la quantité de la dernière ligne à `0` puis valider | Message « Panier mis à jour. » et bloc « Votre panier est vide. Parcourir le catalogue », tableau du panier absent |

### CT-20 — Suppression d'une ligne

- **Préconditions** : `client@testme.fr` connecté, panier avec `prd_001` et `prd_007`.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/panier` | Deux lignes affichées avec un bouton « Retirer » chacune |
| 2 | Cliquer sur « Retirer » sur la ligne `prd_001` | Message « Article retiré du panier. », ligne `prd_001` absente |
| 3 | Contrôler le reste du panier | Ligne `prd_007` conservée, totaux recalculés sur cette seule ligne |

### CT-21 — Totaux et TVA

- **Préconditions** : `client@testme.fr` connecté, panier vide.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produit/prd_007` et ajouter 3 × « Câble USB-C 2 m » (quantité 3 dans le champ puis « Ajouter au panier ») | Panier : une ligne, quantité 3, prix unitaire 12,90 € |
| 2 | Contrôler les totaux au centime | Total HT 38,70 € ; TVA 7,74 € ; Total TTC 46,44 € |
| 3 | Vérifier la cohérence arithmétique | HT × 20 % = TVA affichée et HT + TVA = TTC affiché, sans écart d'arrondi |

### CT-22 — Stock dépassé

- **Préconditions** : `client@testme.fr` connecté, `prd_011` (Support d'écran) avec 5 en stock.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produit/prd_011` et ajouter 1 exemplaire au panier | Panier avec 1 × « Support d'écran réglable » |
| 2 | Dans `http://127.0.0.1:8000/panier`, porter la quantité à `6` puis cliquer sur « Mettre à jour » | Une alerte de stock apparaît : « Support d'écran réglable : 6 demandé(s) pour 5 en stock. » |
| 3 | Cliquer sur « Passer la commande » | Le formulaire de paiement s'affiche (l'alerte n'a pas bloqué la navigation) |
| 4 | Renseigner une adresse complète et la carte acceptée `4242 4242 4242 4242`, `12/30`, `123`, puis payer | Paiement refusé avant tout encaissement : message « Stock insuffisant. » et « Stock insuffisant pour Support d'écran réglable : 6 demandé(s), 5 disponible(s). », code HTTP 422 |

### CT-23 — Panier persistant

- **Préconditions** : `client@testme.fr` connecté, panier avec 2 lignes.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/panier` et relever les lignes et totaux | Contenu noté (produits, quantités, Total TTC) |
| 2 | Recharger la page (F5) | Lignes, quantités et totaux identiques, aucune erreur |
| 3 | Fermer l'onglet, puis rouvrir `http://127.0.0.1:8000/panier` dans le même navigateur | Le panier est toujours là (session conservée par le cookie) |

## D. Commande et paiement

### CT-24 — Paiement accepté

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 × `prd_001` (TTC 155,99 €).
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/panier` puis cliquer sur « Passer la commande » | Formulaire `http://127.0.0.1:8000/commande` avec récapitulatif et bouton « Payer 155,99 € » |
| 2 | Remplir l'adresse : nom `Camille Client`, adresse `1 rue du Test`, code postal `75001`, ville `Paris`, pays `France` | Les champs conservent les valeurs saisies |
| 3 | Remplir la carte : numéro `4242 4242 4242 4242`, titulaire `Camille Client`, expiration `12/30`, cryptogramme `123`, puis cliquer sur « Payer » | Redirection vers `http://127.0.0.1:8000/commande/CMD-AAAA-NNNN` (AAAA = année en cours, NNNN = numéro d'ordre) |
| 4 | Lire le message et la page de confirmation | Message « Commande CMD-AAAA-NNNN enregistrée : Paiement accepté. », statut « Payée », total TTC 155,99 €, adresse de livraison affichée |
| 5 | Ouvrir `http://127.0.0.1:8000/panier` | Message « Votre panier est vide. », aucune ligne |
| 6 | Ouvrir `http://127.0.0.1:8000/mes-commandes` | La nouvelle commande apparaît avec le statut « Payée » |

### CT-25 — Paiement refusé

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 × `prd_002` (TTC 71,88 €).
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/commande`, renseigner une adresse complète | Formulaire prêt à être soumis |
| 2 | Saisir la carte `4000 0000 0000 0002`, titulaire `Camille Client`, `12/30`, `123`, puis cliquer sur « Payer » | Le formulaire est réaffiché avec le code HTTP 422, aucun débit simulé accepté |
| 3 | Lire le message d'erreur | Message « Paiement refusé par la banque : provision insuffisante. », numéro de carte vidé, expiration conservée |
| 4 | Ouvrir `http://127.0.0.1:8000/panier` | Le panier est **conservé** : 1 × « Enceinte Bluetooth Nomade » |
| 5 | Ouvrir `http://127.0.0.1:8000/mes-commandes` | Aucune commande au statut « Payée » créée par cette tentative |

### CT-26 — Carte expirée

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 article.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/commande` et renseigner une adresse complète | Formulaire affiché |
| 2 | Saisir `4242 4242 4242 4242`, `12/30` remplacé par `01/20`, CVV `123`, puis payer | Code HTTP 422, formulaire réaffiché |
| 3 | Lire le message d'erreur | Message « La carte est expirée. », aucune commande au statut « Payée » créée |

### CT-27 — Numéro de carte invalide

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 article.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/commande` et renseigner une adresse complète | Formulaire affiché |
| 2 | Saisir `1234 5678 9012 3456` (clé de Luhn invalide), `12/30`, `123`, puis payer | Code HTTP 422, formulaire réaffiché |
| 3 | Lire le message d'erreur | Message « Le numéro de carte est invalide. » |
| 4 | Vérifier la base : `http://127.0.0.1:8000/comptabilite` avec `comptable@testme.fr` | Aucune transaction avec les derniers chiffres `3456` n'a été enregistrée |

### CT-28 — Cryptogramme invalide

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 article.
- **Caractéristique ISO 25010** : Facilité d'utilisation.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/commande` et renseigner une adresse complète | Formulaire affiché |
| 2 | Saisir `4242 4242 4242 4242`, `12/30`, cryptogramme `1`, puis payer | Code HTTP 422, formulaire réaffiché |
| 3 | Lire le message d'erreur | Message explicite sur le cryptogramme : « Le cryptogramme visuel est invalide. » |

### CT-29 — Adresse de livraison incomplète

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 article.
- **Caractéristique ISO 25010** : Facilité d'utilisation.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/commande` | Le champ ville porte `required` (onglet Éléments) |
| 2 | Dans les outils de développement, supprimer l'attribut `required` du champ ville, laisser la ville vide, saisir une adresse et une carte valides, puis payer | Code HTTP 422 : le contrôle serveur bloque la commande |
| 3 | Lire le message d'erreur | Message « Le champ « ville » est obligatoire. » |
| 4 | Ouvrir `http://127.0.0.1:8000/mes-commandes` | Aucune commande créée par cette tentative |

### CT-30 — Suivi de commande

- **Préconditions** : `client@testme.fr` et `client2@testme.fr` existent, 4 commandes en base.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Connecté avec `client@testme.fr`, ouvrir `http://127.0.0.1:8000/mes-commandes` | Tableau des commandes de Camille Client uniquement |
| 2 | Relever les références affichées | `CMD-AAAA-0001` (Livrée) et `CMD-AAAA-0002` (Expédiée) ; **aucune** référence `CMD-AAAA-0003` ni `CMD-AAAA-0004` |
| 3 | Se déconnecter, se connecter avec `client2@testme.fr` et ouvrir `http://127.0.0.1:8000/mes-commandes` | Seules `CMD-AAAA-0003` (Annulée) et `CMD-AAAA-0004` (Payée) apparaissent |

### CT-31 — Confirmation d'une commande d'un autre client

- **Préconditions** : `client@testme.fr` connecté, `CMD-AAAA-0003` appartient à `client2@testme.fr`.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/commande/CMD-AAAA-0003` (référence de l'autre client) | Réponse HTTP 403 |
| 2 | Lire la page d'erreur | Titre « Accès refusé », message « Cette commande appartient à un autre client. », aucun article ni adresse de la commande visible |
| 3 | Ouvrir `http://127.0.0.1:8000/commande/CMD-AAAA-0001` (sa propre commande) | La page de confirmation s'affiche normalement (contrôle positif) |

### CT-32 — Stock après paiement accepté

- **Préconditions** : `client@testme.fr` connecté, `prd_002` avec 25 en stock.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produit/prd_002` | Stock affiché : « 25 unité(s) disponible(s) » |
| 2 | Ajouter 2 exemplaires au panier puis payer avec `4242 4242 4242 4242`, `12/30`, `123` | Commande créée au statut « Payée » |
| 3 | Rouvrir `http://127.0.0.1:8000/produit/prd_002` | Stock « 23 unité(s) disponible(s) » : diminution exacte de 2 |
| 4 | Ouvrir `http://127.0.0.1:8000/produits` | La carte du produit affiche « 23 en stock » et un compteur de ventes augmenté de 2 |

### CT-33 — Stock après paiement refusé

- **Préconditions** : `client@testme.fr` connecté, `prd_002` avec 25 en stock (base fraîche).
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Relever le stock sur `http://127.0.0.1:8000/produit/prd_002` | Stock de départ noté : 25 |
| 2 | Ajouter 2 exemplaires au panier, saisir une adresse complète et la carte `4000 0000 0000 0002`, `12/30`, `123`, puis payer | Message « Paiement refusé par la banque : provision insuffisante. » |
| 3 | Rouvrir `http://127.0.0.1:8000/produit/prd_002` | Le stock est **toujours 25** : un paiement refusé ne doit pas décrémenter le stock |
| 4 | Ouvrir `http://127.0.0.1:8000/admin/commandes` avec `admin@testme.fr` | La tentative apparaît au statut « Annulée » et non « Payée » |

## E. Administrateur

### CT-34 — Accès à l'espace d'administration

- **Préconditions** : base fraîche (12 produits, 2 clients, 4 commandes).
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/connexion` et se connecter avec `admin@testme.fr` / `Admin123!` | Redirection vers `http://127.0.0.1:8000/admin` |
| 2 | Cliquer sur « Administration » dans le menu | Le tableau de bord s'affiche sans erreur |
| 3 | Lire les indicateurs | 12 produits (12 actifs), 2 clients, 4 commandes, un montant « encaissé » et un taux de refus en pourcentage |
| 4 | Contrôler les raccourcis | Boutons « Gérer les produits », « Comptes », « Commandes » présents et fonctionnels |

### CT-35 — Création de produit

- **Préconditions** : `admin@testme.fr` connecté.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin/produits/nouveau` | Formulaire « Nouveau produit » vide |
| 2 | Saisir référence `TM-099`, nom `Produit de test CT35`, description libre, prix `79,90`, stock `4`, catégorie `Divers`, case visible cochée, puis cliquer sur « Enregistrer » | Redirection vers `http://127.0.0.1:8000/admin/produits`, message « Le produit « Produit de test CT35 » a été créé. » |
| 3 | Vérifier la ligne dans le tableau d'administration | Référence `TM-099`, prix « 79,90 € », stock 4, état « Actif » |
| 4 | Ouvrir `http://127.0.0.1:8000/produits` | Le produit apparaît dans le catalogue au prix 79,90 €, compteur à 13 produits |

### CT-36 — Prix invalide

- **Préconditions** : `admin@testme.fr` connecté.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin/produits/nouveau` | Formulaire affiché |
| 2 | Saisir référence `TM-098`, nom `Produit prix nul`, prix `0`, stock `3`, catégorie `Divers`, puis enregistrer | Code HTTP 422, formulaire réaffiché avec les valeurs saisies |
| 3 | Lire le message d'erreur | Message « Le prix doit être un montant positif (ex. 19,90). » |
| 4 | Ouvrir `http://127.0.0.1:8000/admin/produits` | Aucune ligne `TM-098` : le produit n'a pas été créé |

### CT-37 — Référence en doublon

- **Préconditions** : `admin@testme.fr` connecté, `TM-001` déjà utilisée.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin/produits/nouveau` | Formulaire affiché |
| 2 | Saisir référence `TM-001`, nom `Doublon de référence`, prix `10,00`, stock `1`, catégorie `Divers`, puis enregistrer | Code HTTP 422, formulaire réaffiché |
| 3 | Lire le message d'erreur | Message « Cette référence est déjà utilisée par un autre produit. » |
| 4 | Ouvrir `http://127.0.0.1:8000/produits` | Un seul produit porte la référence `TM-001` |

### CT-38 — Modification d'un produit

- **Préconditions** : `admin@testme.fr` connecté.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin/produits/prd_010/edition` | Formulaire prérempli avec « Lampe de bureau LED », prix 24,90 €, stock 15 |
| 2 | Remplacer le nom par `Lampe de bureau LED modifiée` et le stock par `12`, puis cliquer sur « Enregistrer » | Message « Le produit « Lampe de bureau LED modifiée » a été modifié. » |
| 3 | Ouvrir `http://127.0.0.1:8000/produit/prd_010` | Nouveau nom affiché et stock « 12 unité(s) disponible(s) » |
| 4 | Contrôler les données inchangées | Prix toujours 24,90 €, référence toujours `TM-010`, catégorie toujours `Maison` |

### CT-39 — Suppression d'un produit

- **Préconditions** : `admin@testme.fr` connecté.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin/produits` | La ligne « Lampe de bureau LED » (`TM-010`) est présente |
| 2 | Cliquer sur « Supprimer » sur cette ligne | Message « Le produit « Lampe de bureau LED » a été supprimé. » |
| 3 | Ouvrir `http://127.0.0.1:8000/produits` | Le produit est absent du catalogue, compteur décrémenté |
| 4 | Ouvrir `http://127.0.0.1:8000/produit/prd_010` | Code HTTP 404, message « Ce produit n'existe pas ou n'est plus commercialisé. » |

### CT-40 — Changement de statut d'une commande

- **Préconditions** : `admin@testme.fr` connecté, `CMD-AAAA-0004` au statut « Payée ».
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin/commandes` | La ligne `CMD-AAAA-0004` affiche le statut « Payée » et un sélecteur de statut |
| 2 | Choisir « En préparation » dans le sélecteur de cette ligne puis cliquer sur « Appliquer » | Message « Commande CMD-AAAA-0004 : statut mis à jour (En préparation). » |
| 3 | Relire la ligne dans le tableau | Statut « En préparation » |
| 4 | Ouvrir `http://127.0.0.1:8000/commande/CMD-AAAA-0004` | Le statut « En préparation » est reporté sur la page de la commande |

### CT-41 — Annulation d'une commande payée

- **Préconditions** : `admin@testme.fr` connecté, `CMD-AAAA-0004` payée avec `prd_009` × 1 et `prd_010` × 1.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Relever les stocks sur `http://127.0.0.1:8000/produit/prd_009` et `http://127.0.0.1:8000/produit/prd_010` | Stocks de départ notés (22 et 15) |
| 2 | Sur `http://127.0.0.1:8000/admin/commandes`, choisir « Annulée » pour `CMD-AAAA-0004` puis cliquer sur « Appliquer » | Message « Commande CMD-AAAA-0004 : statut mis à jour (Annulée). », cellule remplacée par la mention « Annulée » |
| 3 | Revenir sur les deux fiches produit | Stocks restaurés : 23 pour `prd_009` et 16 pour `prd_010` |
| 4 | Réappliquer « Annulée » sur la même commande | Aucune nouvelle augmentation du stock (double annulation sans effet) |

## F. Comptable

### CT-42 — Accès à l'espace comptable

- **Préconditions** : base fraîche (3 paiements acceptés, 1 refusé, 2 à rapprocher).
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Se connecter avec `comptable@testme.fr` / `Compta123!` sur `http://127.0.0.1:8000/connexion` | Redirection vers `http://127.0.0.1:8000/comptabilite` |
| 2 | Lire les indicateurs de la page | Encaissé TTC 431,28 €, chiffre d'affaires HT 359,40 €, TVA collectée 71,88 €, « à rapprocher » 2, taux de refus 25,0 % |
| 3 | Contrôler le tableau des transactions | 4 paiements listés (3 « accepté », 1 « refusé »), avec commande, date, client, carte masquée `****4242`, montant et colonne de rapprochement |

### CT-43 — Rapprochement bancaire

- **Préconditions** : `comptable@testme.fr` connecté, 2 paiements à rapprocher.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/comptabilite` | Indicateur « à rapprocher » à 2 |
| 2 | Cliquer sur « Rapprocher » sur une ligne de paiement « accepté » | Message « Paiement pay_… rapproché. » |
| 3 | Relire la ligne et l'indicateur | La cellule de rapprochement affiche « Rapproché » et l'indicateur « à rapprocher » passe à 1 |
| 4 | Recharger la page, puis chercher un bouton « Rapprocher » sur le paiement refusé | Le paiement rapproché n'a plus de bouton ; le paiement refusé affiche « — » et ne peut pas être rapproché |

### CT-44 — Export CSV

- **Préconditions** : `comptable@testme.fr` connecté.
- **Caractéristique ISO 25010** : Compatibilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/comptabilite` et cliquer sur « Exporter en CSV » | Le fichier `paiements-testme.csv` est téléchargé (en-tête `Content-Type: text/csv; charset=UTF-8`) |
| 2 | Ouvrir le fichier dans un tableur (séparateur `;`) | En-tête `reference;date;client;montant_ttc;statut;carte;derniers_chiffres;rapproche`, une ligne par paiement |
| 3 | Contrôler les valeurs | Montants décimaux avec virgule (`155,88`…), statuts `accepte` / `refuse`, colonne `rapproche` à `oui` / `non` |
| 4 | Vérifier les accents des données exportées | Aucun caractère remplacé par `?` ou `Ã©` (encodage UTF-8 respecté) |

### CT-45 — TVA collectée

- **Préconditions** : base fraîche, aucune commande supplémentaire.
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Relever sur `http://127.0.0.1:8000/comptabilite` le CA HT et la TVA collectée | CA HT 359,40 € et TVA collectée 71,88 € |
| 2 | Recalculer manuellement la TVA : 20 % du CA HT | 359,40 × 20 % = 71,88 € : écart nul avec l'indicateur |
| 3 | Additionner la TVA des commandes acceptées (`CMD-AAAA-0001`, `0002`, `0004`) via `http://127.0.0.1:8000/commande/CMD-AAAA-0001` etc. | Somme des TVA affichées = 71,88 €, écart maximum 1 centime par commande |

## G. Expéditeur

### CT-46 — Accès à l'espace expéditions

- **Préconditions** : base fraîche (1 commande payée, 1 expédiée, 1 livrée).
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Se connecter avec `expediteur@testme.fr` / `Exped123!` sur `http://127.0.0.1:8000/connexion` | Redirection vers `http://127.0.0.1:8000/expedition` |
| 2 | Lire les sections de la page | Sections « À préparer », « En cours d'expédition », « Expédiées » et « Dernières livraisons », chacune avec son compteur |
| 3 | Vérifier le contenu de « À préparer » | Contient `CMD-AAAA-0004` (Payée) avec client, adresse, nombre d'articles et case de suivi vide |

### CT-47 — Expédition d'une commande

- **Préconditions** : `expediteur@testme.fr` connecté, `CMD-AAAA-0004` au statut « Payée ».
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/expedition` | `CMD-AAAA-0004` figure dans « À préparer » |
| 2 | Saisir `COLIS123` dans le champ « N° de suivi » de cette ligne puis cliquer sur « Marquer expédiée » | Message « Commande CMD-AAAA-0004 expédiée (suivi COLIS123). » |
| 3 | Relire les sections | La commande quitte « À préparer », apparaît dans « Expédiées » avec le suivi `COLIS123` |
| 4 | Ouvrir `http://127.0.0.1:8000/commande/CMD-AAAA-0004` | Statut « Expédiée » affiché sur la commande |

### CT-48 — Livraison d'une commande expédiée

- **Préconditions** : `expediteur@testme.fr` connecté, `CMD-AAAA-0004` au statut « Expédiée ».
- **Caractéristique ISO 25010** : Adéquation fonctionnelle.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/expedition` | `CMD-AAAA-0004` figure dans « Expédiées » avec un bouton « Marquer livrée » |
| 2 | Cliquer sur « Marquer livrée » | Message « Commande CMD-AAAA-0004 marquée comme livrée. » |
| 3 | Contrôler les sections | La commande quitte « Expédiées » et apparaît dans « Dernières livraisons » avec sa ville et son suivi |
| 4 | Ouvrir `http://127.0.0.1:8000/commande/CMD-AAAA-0004` | Statut « Livrée » |

### CT-49 — Expédition d'une commande non payée

- **Préconditions** : `expediteur@testme.fr` connecté, `CMD-AAAA-0003` au statut « Annulée ».
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/expedition` | `CMD-AAAA-0003` n'apparaît dans aucune section et ne propose aucun bouton d'expédition |
| 2 | Dans les outils de développement (onglet Réseau), renvoyer la requête POST d'expédition en changeant la référence pour viser `http://127.0.0.1:8000/expedition/CMD-AAAA-0003/expedier` | La requête est bien envoyée (code 302) : l'application refuse l'action |
| 3 | Lire le message affiché | Message « Cette commande n'est pas prête à être expédiée. » |
| 4 | Ouvrir `http://127.0.0.1:8000/commande/CMD-AAAA-0003` | Statut toujours « Annulée », aucun numéro de suivi enregistré |

## H. Contrôle d'accès (à mener avec plusieurs comptes)

### CT-50 — Client vers administration

- **Préconditions** : `client@testme.fr` connecté.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin` | Réponse HTTP 403 |
| 2 | Lire la page | Titre « Accès refusé », message « Votre compte ne dispose pas des droits nécessaires pour consulter cette page. » |
| 3 | Ouvrir `http://127.0.0.1:8000/admin/produits` puis `http://127.0.0.1:8000/admin/commandes` | Même refus (403) sur les deux URL |

### CT-51 — Client vers comptabilité

- **Préconditions** : `client@testme.fr` connecté.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/comptabilite` | Réponse HTTP 403, titre « Accès refusé » |
| 2 | Ouvrir `http://127.0.0.1:8000/comptabilite/export.csv` | Réponse HTTP 403, aucun fichier CSV téléchargé |

### CT-52 — Client vers expéditions

- **Préconditions** : `client@testme.fr` connecté.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/expedition` | Réponse HTTP 403, titre « Accès refusé » |
| 2 | Observer l'en-tête et la page obtenue | Aucune adresse de livraison d'un autre client ni aucune commande n'est visible |

### CT-53 — Comptable vers administration

- **Préconditions** : `comptable@testme.fr` connecté.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin` | Réponse HTTP 403, titre « Accès refusé » |
| 2 | Ouvrir `http://127.0.0.1:8000/admin/produits/nouveau` | Réponse HTTP 403, formulaire de création non affiché |

### CT-54 — Administrateur vers comptabilité

- **Préconditions** : `admin@testme.fr` connecté.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/comptabilite` | Réponse HTTP 403, titre « Accès refusé » |
| 2 | Ouvrir `http://127.0.0.1:8000/expedition` et `http://127.0.0.1:8000/panier` | Contrôler pour chaque URL si l'accès est refusé ; noter tout écart entre la règle de rôle attendue et l'accès réellement obtenu |

## I. Robustesse et performance

### CT-55 — Double clic sur « Payer »

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 article, formulaire de paiement rempli.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/commande` et remplir adresse et carte acceptée | Bouton « Payer … » prêt |
| 2 | Double-cliquer rapidement sur le bouton de paiement | Une seule redirection vers une page de confirmation |
| 3 | Ouvrir `http://127.0.0.1:8000/mes-commandes` | Une seule nouvelle commande créée, pas de doublon |
| 4 | Vérifier la liste `http://127.0.0.1:8000/admin/commandes` (avec `admin@testme.fr`) | Aucune commande en double pour le même panier |

### CT-56 — Caractères spéciaux

- **Préconditions** : `admin@testme.fr` connecté.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/admin/produits/nouveau` et créer le produit `TM-XSS` nommé `<script>alert(1)</script>` (prix `1,00`, stock `1`) | Le produit est créé sans erreur |
| 2 | Ouvrir `http://127.0.0.1:8000/produits?q=XSS` | Le nom s'affiche littéralement `<script>alert(1)</script>`, aucune boîte d'alerte JavaScript |
| 3 | Inspecter le code source de la carte (onglet Éléments) | Le texte est échappé : `&lt;script&gt;alert(1)&lt;/script&gt;`, aucun élément `<script>` exécutable injecté |

### CT-57 — Jeton CSRF

- **Préconditions** : `client@testme.fr` connecté, panier avec 1 article, formulaire de paiement affiché.
- **Caractéristique ISO 25010** : Sécurité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/commande` et remplir adresse et carte acceptée | Le formulaire contient un champ caché `_token` (onglet Éléments) |
| 2 | Supprimer le champ `_token` dans les outils de développement puis cliquer sur « Payer » | Réponse HTTP 419 |
| 3 | Lire la page d'erreur | Titre « Formulaire expiré », message « Le jeton de sécurité est absent ou invalide. Rechargez la page puis recommencez. » |
| 4 | Ouvrir `http://127.0.0.1:8000/mes-commandes` | Aucune commande créée : l'action a bien été refusée |

### CT-58 — Volume

- **Préconditions** : `admin@testme.fr` connecté, 12 produits en base.
- **Caractéristique ISO 25010** : Efficacité des performances.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Créer 30 produits via `http://127.0.0.1:8000/admin/produits/nouveau` (références `VL-01` à `VL-30`, prix `9,90`, stock `10`) | Chaque création affiche le message de confirmation ; le tableau d'administration compte 42 produits |
| 2 | Mesurer avec l'onglet Réseau le chargement de `http://127.0.0.1:8000/produits` | Temps de réponse du document perçu comme instantané (objectif < 1 s) ; la page s'affiche intégralement |
| 3 | Refaire la mesure sur `http://127.0.0.1:8000/produits?tri=prix_croissant` | Temps comparable à l'étape 2 ; noter tout allongement significatif dans la fiche d'anomalie |

### CT-59 — Rafraîchissement répété

- **Préconditions** : session visiteuse.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Ouvrir `http://127.0.0.1:8000/produits` et relever les 12 noms et prix | Contenu de référence noté |
| 2 | Recharger la page 5 fois de suite (F5) | Aucun message d'erreur, aucune page blanche, code 200 à chaque fois |
| 3 | Comparer le contenu final au contenu de référence | Noms, prix, compteur et ordre identiques (tri par nom A→Z) |

### CT-60 — Base de données absente

- **Préconditions** : accès au système de fichiers, `data/db.json` présent, aucune commande en cours.
- **Caractéristique ISO 25010** : Fiabilité.
- **Statut** : ☐ OK ☐ KO ☐ BLO

| N° | Action attendue | Contrôle |
|:--:|---|---|
| 1 | Renommer le fichier `data/db.json` en `data/db.json.bak` | Le fichier de base n'existe plus |
| 2 | Ouvrir `http://127.0.0.1:8000/produits` | Page d'erreur maîtrisée (code HTTP 500, titre « Erreur interne »), message générique « Une erreur inattendue est survenue. L'incident a été enregistré. » |
| 3 | Vérifier l'absence de fuite technique | Aucune trace d'exécution, aucun chemin de fichier ni contenu de base affiché dans la page |
| 4 | Consulter le journal du serveur PHP | Ligne d'erreur mentionnant « Base de données absente : …/data/db.json » |
| 5 | Restaurer le fichier (`db.json.bak` → `db.json`) puis recharger `http://127.0.0.1:8000/produits` | Le catalogue s'affiche de nouveau normalement, sans redémarrage du serveur |

---

## Modèle de fiche d'anomalie

```
Anomalie n° :
Titre :
Cas de test lié (CT-xx) :
Étape du tableau concernée (n°) :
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
