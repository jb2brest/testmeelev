# Déploiement en ligne (Apache / hébergement mutualisé)

## 1. Erreur 403 Forbidden : les trois causes réelles

L'application n'a **aucune page à la racine du projet** : le point d'entrée est
`public/index.php`. Un serveur web qui reçoit `/` alors qu'il n'y a pas de
`index.php` et que le listage de dossier est désactivé répond exactement
`403 Forbidden`. C'est la cause n° 1.

### Cause 1 — le document root pointe sur la racine du projet

Le serveur cherche `<racine>/index.php`, ne le trouve pas, et interdit le
listage du dossier.

**Solution A (recommandée)** : faire pointer le document root du site sur le
dossier `public/`.

| Panneau | Où régler |
|---|---|
| cPanel | *Domaines* → *Document Root* → `public` |
| Plesk | *Domaines* → *Paramètres de l'hôte* → *Racine du document* |
| OVH / o2switch / Ionos | dossier `www` ou `public_html` → y placer **le contenu de `public/`**, et le reste du projet un niveau au-dessus |

**Solution B** : garder le document root sur la racine du projet. Le fichier
`.htaccess` fourni à la racine fait alors le travail :

```apache
DirectoryIndex public/index.php
RewriteEngine On
RewriteRule ^(src|tests|data|vendor|bin|docs|views)(/|$) - [F]
RewriteCond %{REQUEST_URI} !/public/
RewriteRule ^(.*)$ public/$1 [L]
```

Si le serveur ignore les `.htaccess` (`AllowOverride None`), cette solution ne
fonctionne pas : créez alors un fichier `index.php` à la racine contenant
simplement

```php
<?php
require __DIR__ . '/public/index.php';
```

… et gardez à l'esprit que **seule la page d'accueil** sera servie ainsi
(`/produits` exigerait la réécriture). La solution A reste la bonne.

### Cause 2 — permissions de fichiers

Après un téléversement FTP, les droits peuvent être trop restrictifs :

```bash
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod 775 data
chmod 664 data/db.json
```

Sans écriture sur `data/`, vous obtiendrez une erreur 500 « Base de données non
modifiable » au premier paiement (message géré par `public/index.php`).

### Cause 3 — dossier protégé par l'hébergeur

Certains hébergeurs protègent le dossier que vous avez choisi (mot de passe
d'annuaire, « répertoire protégé »). Retirez la protection dans le panneau, ou
choisissez un autre dossier.

Autres pistes si le 403 persiste : `mod_security` trop strict (demandez la
désactivation ou consultez le journal d'erreurs), pare-feu de l'hébergeur qui
bloque votre IP, ou un `deny from all` laissé par un précédent site dans un
`.htaccess` parent.

## 2. Procédure de déploiement complète

1. **Envoyer le projet** (FTP, SFTP ou Git). Le dossier `vendor/` doit être
   présent : soit vous téléversez votre `vendor/` local, soit vous lancez
   `composer install --no-dev` sur le serveur.
2. **Créer la base** : `php bin/seed.php` en SSH (ou téléverser votre
   `data/db.json` local, puis `chmod 664`).
3. **Régler le document root** sur `public/` (voir cause 1).
4. **Vérifier** : `php bin/diagnostic.php` en SSH, puis ouvrir le site.
5. **Changer les mots de passe** des comptes de démonstration si le site est
   public : ils sont documentés dans le `README.md` et donc connus de tous.

```bash
php bin/diagnostic.php
# [ OK ] PHP 8.5.4 (8.3 minimum)
# [ OK ] extension json
# ...
# Tout est en ordre : ouvrez l’application dans le navigateur.
```

## 3. Ce que contiennent les fichiers `.htaccess`

| Fichier | Rôle |
|---|---|
| `public/.htaccess` | routage vers `index.php`, blocage des fichiers `.json/.lock/.md`, en-têtes de sécurité, cache CSS. Utilisé quand le document root est `public/`. |
| `/.htaccess` | rattrapage quand le document root est la racine : redirige vers `public/` et renvoie 403 sur `src/`, `tests/`, `data/`, `vendor/`, `bin/`, `docs/`, `views/` et les fichiers de configuration. |
| `data/.htaccess` | interdit le téléchargement de `db.json` (il contient les hachages de mots de passe). |

Vérification rapide en ligne de commande :

```bash
curl -I https://mondomaine.fr/                 # attendu : 200
curl -I https://mondomaine.fr/produits         # attendu : 200
curl -I https://mondomaine.fr/assets/style.css # attendu : 200
curl -I https://mondomaine.fr/data/db.json     # attendu : 403 (protégé)
```

## 4. Nginx (si votre hébergeur n'est pas Apache)

Les `.htaccess` sont ignorés. Configuration équivalente :

```nginx
server {
    root /var/www/testme/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    # La base JSON ne doit jamais être servie.
    location ~* \.(json|lock|md)$ { deny all; }
}
```

## 5. Le site est publié dans un sous-dossier (`https://exemple.fr/testme/`)

C'est le cas d'un site existant (WordPress, par exemple) qui occupe déjà la
racine du domaine. L'application détecte automatiquement son chemin
d'installation à partir du script exécuté (`SCRIPT_NAME`) et préfixe **tous**
les liens et redirections : avec `https://exemple.fr/testme/public/`, les URL
deviennent `/testme/public/produits`, `/testme/public/assets/style.css`, etc.
Rien à configurer.

Le chemin peut être forcé si nécessaire (mandataire, alias Apache) :

```bash
# variable d'environnement lue par public/index.php
TESTME_BASE=/testme/public
```

### Mise en place concrète (exemple : `https://mondomaine.fr/testme/`)

1. Téléverser **tout** le projet dans `testme/`, y compris les fichiers cachés
   `.htaccess` (activez « afficher les fichiers cachés » dans FileZilla ; en
   glisser-déposer, les fichiers commençant par un point sont souvent oubliés —
   c'est la cause n° 1 des erreurs 403 et des liens cassés).
2. Le fichier `testme/index.php` (lanceur) redirige `/testme/` vers
   `/testme/public/` : plus de 403 sur la racine du dossier.
3. `testme/.htaccess` fait mieux encore quand il est actif : il sert
   directement l'application sur `/testme/` (sans `/public/` dans les URL) et
   renvoie 403 sur `src/`, `tests/`, `data/`, `vendor/`, `bin/`, `docs/`,
   `views/`, `composer.json`, `README.md`.
4. Vérifier depuis votre poste :

```bash
curl -I https://mondomaine.fr/testme/               # 200 ou 302 vers /public/
curl -I https://mondomaine.fr/testme/produits       # 200
curl -I https://mondomaine.fr/testme/composer.json  # 403
curl -I https://mondomaine.fr/testme/data/db.json   # 403
```

Si `/testme/produits` renvoie 404 alors que `/testme/` fonctionne, la
réécriture n'est pas active : le dossier `public/` n'a pas son `.htaccess`, ou
l'hébergeur interdit `AllowOverride`. Utilisez alors l'URL
`https://mondomaine.fr/testme/public/produits` (elle fonctionne aussi, mais les
liens internes utilisent la réécriture).

### Alternative plus propre : un sous-domaine

Dans le panneau de l'hébergeur, créer un sous-domaine
(`testme.mondomaine.fr`) dont le **document root** est `/testme/public`. Aucune
réécriture n'est alors nécessaire pour l'entrée, les URL sont courtes, et le
WordPress de la racine n'est jamais concerné.

## 6. Après la mise en ligne

- Le mode démonstration écrit dans `data/db.json` : deux visiteurs simultanés
  sont gérés par un verrou, mais un usage intensif reste hors du cadre du TP.
- Remettez la base à zéro entre deux groupes d'étudiants : `php bin/seed.php`.
- La suite de tests n'a pas à être déployée (`tests/`, `phpunit.xml`,
  `composer.phar` peuvent rester hors du serveur ; `.htaccess` les bloque de
  toute façon).
