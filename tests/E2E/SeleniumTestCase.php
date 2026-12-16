<?php

declare(strict_types=1);

namespace TestMe\Tests\E2E;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Exception\StaleElementReferenceException;
use Facebook\WebDriver\Exception\WebDriverException;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\RemoteWebElement;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\TestCase;

/**
 * Base des tests End-to-End : vrai navigateur (Chrome via ChromeDriver), vrai
 * serveur HTTP (`php -S`, donc vraie session PHP, vrai CSRF, vraies
 * redirections) et base JSON neuve par classe de test.
 *
 * Prérequis : un ChromeDriver joignable sur DRIVER_URL, aligné sur la version
 * de Chrome installée (cible `make driver`, script `bin/install-e2e-driver.sh`).
 *
 * Variables d'environnement reconnues :
 * - TESTME_E2E_DRIVER  : URL du pilote (défaut http://127.0.0.1:9516) ;
 * - TESTME_E2E_PORT    : port du serveur PHP lancé pour les tests (défaut 8099) ;
 * - TESTME_E2E_VISIBLE : 1 pour voir le navigateur travailler (défaut : headless).
 */
abstract class SeleniumTestCase extends TestCase
{
    protected static string $driverUrl = 'http://127.0.0.1:9516';

    protected static int $port = 8099;

    protected static string $baseUrl = 'http://127.0.0.1:8099';

    /** @var resource|null */
    private static $server = null;

    private static string $dataPath = '';

    protected RemoteWebDriver $driver;

    public static function setUpBeforeClass(): void
    {
        $pilote = getenv('TESTME_E2E_DRIVER');
        if (is_string($pilote) && $pilote !== '') {
            self::$driverUrl = rtrim($pilote, '/');
        }

        $port = getenv('TESTME_E2E_PORT');
        if (is_string($port) && ctype_digit($port)) {
            self::$port = (int) $port;
        }
        self::$baseUrl = 'http://127.0.0.1:' . self::$port;

        $racine = dirname(__DIR__, 2);
        self::$dataPath = sys_get_temp_dir() . '/testme-e2e-' . getmypid() . '-' . bin2hex(random_bytes(4)) . '/db.json';
        @mkdir(dirname(self::$dataPath), 0775, true);

        $sortie = [];
        $code = 0;
        exec(
            sprintf(
                '%s %s %s 2>&1',
                escapeshellarg(PHP_BINARY),
                escapeshellarg($racine . '/bin/seed.php'),
                escapeshellarg(self::$dataPath),
            ),
            $sortie,
            $code,
        );

        if ($code !== 0) {
            self::fail("Création de la base de test impossible :\n" . implode("\n", $sortie));
        }

        self::$server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, '-t', 'public', 'public/index.php'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $tuyaux,
            $racine,
            ['TESTME_DB' => self::$dataPath] + getenv(),
        );

        if (!is_resource(self::$server)) {
            self::fail('Le serveur PHP des tests E2E n’a pas pu être démarré.');
        }

        self::attendreLeServeur();
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server, SIGTERM);
            proc_close(self::$server);
        }
        self::$server = null;

        foreach ([self::$dataPath, self::$dataPath . '.lock'] as $fichier) {
            if (is_file($fichier)) {
                @unlink($fichier);
            }
        }

        @rmdir(dirname(self::$dataPath));
    }

    protected function setUp(): void
    {
        $options = new ChromeOptions();
        $arguments = [
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--window-size=1280,900',
        ];

        // TESTME_E2E_VISIBLE=1 ouvre un vrai navigateur (défaut : headless).
        if (getenv('TESTME_E2E_VISIBLE') !== '1') {
            $arguments[] = '--headless=new';
        }

        $options->addArguments($arguments);

        $capacites = DesiredCapabilities::chrome();
        $capacites->setCapability(ChromeOptions::CAPABILITY, $options);

        $this->driver = RemoteWebDriver::create(self::$driverUrl, $capacites, 15000, 30000);
    }

    protected function tearDown(): void
    {
        $this->driver->quit();
    }

    private static function attendreLeServeur(): void
    {
        $limite = microtime(true) + 15;

        while (microtime(true) < $limite) {
            $socket = @fsockopen('127.0.0.1', self::$port, $numero, $message, 0.2);
            if ($socket !== false) {
                fclose($socket);

                return;
            }

            usleep(100_000);
        }

        self::fail('Le serveur PHP des tests E2E n’a pas répondu sur ' . self::$baseUrl);
    }

    // --- Petite DSL de test ------------------------------------------------

    protected function visit(string $chemin): void
    {
        $this->driver->get(self::$baseUrl . $chemin);
        $this->attendreLeChargement();
    }

    /** Attend la fin du chargement du document courant. */
    protected function attendreLeChargement(float $delai = 10.0): void
    {
        $limite = microtime(true) + $delai;

        do {
            try {
                if ($this->driver->executeScript('return document.readyState') === 'complete') {
                    return;
                }
            } catch (WebDriverException) {
                // Navigation en cours : le contexte d'exécution a disparu.
            }

            usleep(100_000);
        } while (microtime(true) < $limite);
    }

    protected function byTestId(string $id): WebDriverBy
    {
        return WebDriverBy::cssSelector(sprintf('[data-testid="%s"]', $id));
    }

    /**
     * Attend qu'un élément soit visible.
     *
     * Sondage manuel plutôt que WebDriverExpectedCondition : la condition
     * `visibilityOfElementLocated` de php-webdriver n'attrape pas
     * NoSuchElementException et échoue donc au premier essai.
     */
    protected function waitFor(string $id, float $delai = 10.0): RemoteWebElement
    {
        $element = $this->elementVisible($id, $delai);

        if ($element === null) {
            self::fail(sprintf(
                'Élément [data-testid="%s"] absent après %.0f s (URL : %s).',
                $id,
                $delai,
                $this->driver->getCurrentURL(),
            ));
        }

        return $element;
    }

    /** Variante non fatale : renvoie null si l'élément n'apparaît pas dans le délai. */
    protected function elementVisible(string $id, float $delai = 10.0): ?RemoteWebElement
    {
        $limite = microtime(true) + $delai;

        do {
            foreach ($this->driver->findElements($this->byTestId($id)) as $element) {
                try {
                    if ($element->isDisplayed()) {
                        return $element;
                    }
                } catch (StaleElementReferenceException) {
                    // Page en cours de remplacement : on ressonde.
                }
            }

            usleep(200_000);
        } while (microtime(true) < $limite);

        return null;
    }

    /**
     * Saisit une valeur et vérifie qu'elle est bien arrivée dans le champ.
     *
     * Sur certaines pages, Chrome headless perd la frappe native (sendKeys sans
     * effet malgré un champ focalisable) : on ressaisit, puis en dernier recours
     * on renseigne le champ en JavaScript en émettant `input` et `change`.
     */
    protected function type(string $id, string $valeur, int $essais = 2): void
    {
        for ($essai = 1; $essai <= $essais; $essai++) {
            $element = $this->waitFor($id);
            $element->clear();
            $element->sendKeys($valeur);

            if ($element->getDomProperty('value') === $valeur) {
                return;
            }

            usleep(200_000);
        }

        $element = $this->waitFor($id);
        $this->driver->executeScript(
            'arguments[0].focus();'
            . 'arguments[0].value = arguments[1];'
            . 'arguments[0].dispatchEvent(new Event("input", {bubbles: true}));'
            . 'arguments[0].dispatchEvent(new Event("change", {bubbles: true}));',
            [$element, $valeur],
        );

        if ($element->getDomProperty('value') !== $valeur) {
            self::fail(sprintf('La saisie dans [data-testid="%s"] n’a pas été prise en compte.', $id));
        }
    }

    protected function click(string $id): void
    {
        $this->waitFor($id)->click();
    }

    /** Clique, puis attend l'élément sensé apparaître sur la page suivante. */
    protected function clickEtAttendre(string $idACliquer, string $idAttendu, float $delai = 10.0): void
    {
        $this->cliquerEtAttendre($this->byTestId($idACliquer), $idAttendu, $delai);
    }

    /**
     * Clique sur un localisateur quelconque (lien, ligne de tableau…) et attend
     * l'élément attendu.
     *
     * Un clic natif émis juste après une navigation est parfois perdu par
     * Chrome headless ; on réessaie alors avec un clic JavaScript plutôt que de
     * laisser un test instable.
     */
    protected function cliquerEtAttendre(WebDriverBy $cible, string $idAttendu, float $delai = 10.0): void
    {
        for ($essai = 1; $essai <= 2; $essai++) {
            $elements = $this->driver->findElements($cible);

            if ($elements === []) {
                self::fail(sprintf('Élément à cliquer introuvable : %s.', $cible->getValue()));
            }

            $element = $elements[0];

            if ($essai === 1) {
                $element->click();
            } else {
                $this->driver->executeScript('arguments[0].click()', [$element]);
            }

            if ($this->elementVisible($idAttendu, $delai) !== null) {
                return;
            }

            $this->attendreLeChargement();
        }

        self::fail(sprintf(
            'Après clic sur %s, [data-testid="%s"] reste absent (URL : %s).',
            $cible->getValue(),
            $idAttendu,
            $this->driver->getCurrentURL(),
        ));
    }

    protected function text(string $id): string
    {
        return $this->waitFor($id)->getText();
    }

    protected function pageText(): string
    {
        return $this->driver->findElement(WebDriverBy::tagName('body'))->getText();
    }

    /** Connexion réelle via le formulaire, jusqu'à l'accueil. */
    protected function seConnecter(string $email, string $motDePasse): void
    {
        $this->visit('/connexion');
        $this->type('champ-email', $email);
        $this->type('champ-mot-de-passe', $motDePasse);
        $this->click('bouton-connexion');
        $this->waitFor('nav-accueil');
    }
}
