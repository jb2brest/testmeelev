<?php

declare(strict_types=1);

namespace TestMe\Support;

/**
 * Calcule les URL de l'application en tenant compte du chemin d'installation.
 *
 * En ligne, le projet peut être publié dans un sous-dossier
 * (https://exemple.fr/testme/public/). Le chemin de base est détecté au
 * démarrage à partir de SCRIPT_NAME, ou imposé par la variable d'environnement
 * TESTME_BASE.
 */
final class Url
{
    private static string $base = '';

    /**
     * @param string $base chemin de base sans slash final (ex. "/testme/public")
     */
    public static function setBase(string $base): void
    {
        self::$base = rtrim(str_replace('\\', '/', $base), '/');
        if (self::$base === '/') {
            self::$base = '';
        }
    }

    public static function base(): string
    {
        return self::$base;
    }

    /**
     * Construit une URL absolue à partir d'un chemin interne, en conservant la
     * chaîne de requête éventuelle : url('/connexion?suite=/panier').
     */
    public static function to(string $path): string
    {
        if (preg_match('#^(https?:)?//#', $path) === 1) {
            return $path;
        }

        [$chemin, $requete] = array_pad(explode('?', $path, 2), 2, '');
        $chemin = '/' . ltrim($chemin, '/');

        return self::$base . $chemin . ($requete === '' ? '' : '?' . $requete);
    }

    /**
     * Détecte le chemin de base d'installation à partir du script en cours.
     */
    public static function detectFromScriptName(string $scriptName): string
    {
        $dossier = str_replace('\\', '/', dirname($scriptName));
        if ($dossier === '/' || $dossier === '.') {
            return '';
        }

        return rtrim($dossier, '/');
    }
}
