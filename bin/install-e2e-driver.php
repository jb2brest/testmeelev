<?php

declare(strict_types=1);

/**
 * Installe le ChromeDriver correspondant au Chrome installé.
 *
 * Usage : php bin/install-e2e-driver.php [--force]
 *
 * Le binaire est déposé dans ~/.local/share/testme-e2e/chromedriver (hors
 * dépôt) et utilisé par `make driver`. Aligné sur la version de Chrome, il
 * évite l'erreur « session not created: This version of ChromeDriver only
 * supports Chrome version ... ».
 */

const INSTALL_DIR = '/.local/share/testme-e2e';
const BINARY = '/chromedriver';

/** Exécute une commande et renvoie sa sortie (stdout + stderr). */
function run(string $commande): string
{
    $sortie = [];
    $code = 0;
    exec($commande . ' 2>&1', $sortie, $code);

    if ($code !== 0) {
        fwrite(STDERR, sprintf("Échec de « %s » :\n%s\n", $commande, implode("\n", $sortie)));
        exit(1);
    }

    return trim(implode("\n", $sortie));
}

/** Version de Chrome installée, par exemple 158.0.8127.107. */
function chromeVersion(): string
{
    foreach (['google-chrome --version', 'chromium --version', 'chromium-browser --version'] as $commande) {
        $sortie = [];
        $code = 0;
        exec($commande . ' 2>/dev/null', $sortie, $code);

        if ($code === 0 && preg_match('/(\d+\.\d+\.\d+\.\d+)/', implode(' ', $sortie), $m) === 1) {
            return $m[1];
        }
    }

    fwrite(STDERR, "Aucun Chrome détecté (google-chrome, chromium).\n");
    exit(1);
}

/** Version du binaire déjà installé, ou null. */
function installedVersion(string $binaire): ?string
{
    if (!is_file($binaire)) {
        return null;
    }

    $sortie = [];
    $code = 0;
    exec(escapeshellarg($binaire) . ' --version 2>/dev/null', $sortie, $code);

    if ($code !== 0 || preg_match('/(\d+\.\d+\.\d+\.\d+)/', implode(' ', $sortie), $m) !== 1) {
        return null;
    }

    return $m[1];
}

$force = in_array('--force', $argv, true);
$dossier = getenv('HOME') . INSTALL_DIR;
$binaire = $dossier . BINARY;

$version = chromeVersion();
$installee = installedVersion($binaire);

if (!$force && $installee === $version) {
    printf("ChromeDriver %s déjà installé : %s\n", $installee, $binaire);

    exit(0);
}

$url = sprintf(
    'https://storage.googleapis.com/chrome-for-testing-public/%s/linux64/chromedriver-linux64.zip',
    $version,
);

printf("Chrome %s → téléchargement de %s\n", $version, $url);

if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
    fwrite(STDERR, sprintf("Impossible de créer %s.\n", $dossier));
    exit(1);
}

$archive = tempnam(sys_get_temp_dir(), 'chromedriver-') . '.zip';
$extraction = sys_get_temp_dir() . '/chromedriver-extract-' . getmypid();

run(sprintf('curl -fsSL -o %s %s', escapeshellarg($archive), escapeshellarg($url)));
run(sprintf('unzip -q -o %s -d %s', escapeshellarg($archive), escapeshellarg($extraction)));

$source = $extraction . '/chromedriver-linux64/chromedriver';
if (!is_file($source)) {
    fwrite(STDERR, "Archive inattendue : chromedriver-linux64/chromedriver absent.\n");
    exit(1);
}

run(sprintf('cp %s %s', escapeshellarg($source), escapeshellarg($binaire)));
chmod($binaire, 0755);

@unlink($archive);
run(sprintf('rm -rf %s', escapeshellarg($extraction)));

printf("ChromeDriver %s installé : %s\n", installedVersion($binaire) ?? $version, $binaire);
printf("Démarrer le pilote avec : make driver\n");
