<?php

declare(strict_types=1);

/**
 * Vérifie que l'environnement du serveur peut faire tourner Test Me.
 *
 * Usage : php bin/diagnostic.php
 */

$racine = dirname(__DIR__);
$echecs = 0;

/**
 * @param bool $ok
 */
function verifier(string $libelle, bool $ok, string $remarque = ''): void
{
    global $echecs;
    if (!$ok) {
        $echecs++;
    }
    // La remarque ne s'affiche que lorsqu'il y a quelque chose à corriger.
    $detail = ($ok || $remarque === '') ? '' : ' — ' . $remarque;
    printf("[%s] %s%s%s", $ok ? ' OK ' : 'KO  ', $libelle, $detail, PHP_EOL);
}

echo "Diagnostic Test Me" . PHP_EOL;
echo str_repeat('-', 60) . PHP_EOL;

verifier(
    sprintf('PHP %s (8.3 minimum)', PHP_VERSION),
    PHP_VERSION_ID >= 80300,
    PHP_VERSION_ID >= 80300 ? '' : 'mettez à jour PHP ou choisissez une autre version dans le panneau de l’hébergeur',
);

foreach (['json', 'mbstring', 'session', 'filter'] as $extension) {
    verifier(sprintf('extension %s', $extension), extension_loaded($extension));
}

verifier('dossier vendor/ (composer install)', is_dir($racine . '/vendor'));

$base = getenv('TESTME_DB') ?: $racine . '/data/db.json';
verifier('base de données ' . basename($base), is_file($base), is_file($base) ? '' : 'lancez php bin/seed.php');
if (is_file($base)) {
    verifier('base de données lisible', is_readable($base));
    verifier('base de données modifiable', is_writable($base), 'chmod 664 ' . $base);
}
verifier('dossier data/ modifiable', is_dir(dirname($base)) && is_writable(dirname($base)), 'chmod 775 ' . dirname($base));

verifier('session PHP démarrée', session_status() !== PHP_SESSION_DISABLED);
verifier('écriture session possible', ini_get('session.save_path') !== '', 'session.save_path est vide');

foreach (['public/index.php', 'public/.htaccess', 'src/Application.php', 'views/layout.php'] as $fichier) {
    verifier('fichier ' . $fichier, is_file($racine . '/' . $fichier));
}

verifier(
    'réécriture Apache disponible (facultatif)',
    !isset($_SERVER['SERVER_SOFTWARE']) || stripos((string) $_SERVER['SERVER_SOFTWARE'], 'apache') === false || in_array('mod_rewrite', function_exists('apache_get_modules') ? apache_get_modules() : [], true),
    'si vous utilisez Apache, .htaccess doit être autorisé (AllowOverride All)',
);

echo str_repeat('-', 60) . PHP_EOL;
if ($echecs === 0) {
    echo "Tout est en ordre : ouvrez l’application dans le navigateur." . PHP_EOL;
    exit(0);
}

printf("%d point(s) à corriger. Voir docs/deploiement.md.%s", $echecs, PHP_EOL);
exit(1);
