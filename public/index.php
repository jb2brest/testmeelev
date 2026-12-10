<?php

declare(strict_types=1);

/**
 * Point d'entrée unique de l'application Test Me.
 *
 * Démarrage en local : php -S 127.0.0.1:8000 -t public public/index.php
 */

use TestMe\Application;
use TestMe\Http\NativeSessionStore;
use TestMe\Http\Request;

// Le serveur intégré de PHP sert directement les fichiers statiques.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file)) {
        return false;
    }
}

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<h1>Dépendances absentes</h1>';
    echo '<p>Le dossier <code>vendor/</code> n’a pas été déployé. Lancez <code>composer install</code> ';
    echo 'ou téléversez le dossier <code>vendor/</code> complet.</p>';
    exit;
}

require $autoload;

$dataPath = getenv('TESTME_DB') ?: dirname(__DIR__) . '/data/db.json';

if (!is_file($dataPath)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<h1>Base de données absente</h1>';
    echo '<p>Lancez <code>php bin/seed.php</code> sur le serveur pour créer <code>data/db.json</code>, ';
    echo 'puis rendez ce fichier accessible en écriture (dossier <code>data/</code> en 775).</p>';
    exit;
}

// L'application enregistre les commandes dans le fichier JSON : il doit être
// accessible en écriture, sinon chaque commande renverrait une erreur interne.
if (!is_writable($dataPath) || !is_writable(dirname($dataPath))) {
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<h1>Base de données non modifiable</h1>';
    echo '<p>Le fichier <code>data/db.json</code> ou son dossier n’est pas accessible en écriture par PHP. ';
    echo 'Corrigez les droits : <code>chmod 775 data &amp;&amp; chmod 664 data/db.json</code>.</p>';
    exit;
}

$session = NativeSessionStore::start();
$request = Request::fromGlobals();

// Chemin d'installation détecté (ex. "/testme/public" sur un hébergement
// mutualisé) : il sert à préfixer tous les liens et toutes les redirections.
$application = new Application($dataPath, $session, null, null, $request->basePath);

$response = $application->kernel->handle($request);
$response->emit();
