<?php
// Wordt bovenaan elke pagina ingeladen: sessie, config, klassen en helpers.

session_start();

$configFile = __DIR__ . '/../config.php';
if (!file_exists($configFile)) {
    exit('config.php ontbreekt: kopieer config.example.php naar config.php en vul je gegevens in.');
}
require_once $configFile;

// Laad een klasse automatisch uit classes/ zodra je ze gebruikt.
spl_autoload_register(function (string $class) {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

/** Veilige output tegen XSS: gebruik dit voor ALLES wat je in HTML zet. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Relatief pad naar de hoofdmap, zodat links werken vanuit elke submap. */
function base(): string
{
    $root = realpath(__DIR__ . '/..');
    $dir = dirname(realpath($_SERVER['SCRIPT_FILENAME']));
    $relative = trim(str_replace($root, '', $dir), DIRECTORY_SEPARATOR);
    return $relative === '' ? '' : str_repeat('../', substr_count($relative, DIRECTORY_SEPARATOR) + 1);
}

// De server kan in een ander land staan: toon en bewaar altijd Belgische tijd.
date_default_timezone_set('Europe/Brussels');

require_once __DIR__ . '/auth.php';
