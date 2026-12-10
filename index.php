<?php

declare(strict_types=1);

/**
 * Lanceur de secours lorsque le document root du site pointe sur la racine du
 * projet (cas fréquent en hébergement mutualisé : on ne peut pas choisir
 * public/ comme racine, ou un site existant occupe déjà la racine).
 *
 * Sans réécriture d'URL, seul public/index.php sait router les pages : on
 * redirige donc vers le dossier public/.
 *
 * Si vous pouvez régler le document root sur public/, supprimez ce fichier et
 * ignorez-le : il n'est jamais utilisé dans ce cas.
 */

$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
header('Location: ' . $base . '/public/', true, 302);
exit;
