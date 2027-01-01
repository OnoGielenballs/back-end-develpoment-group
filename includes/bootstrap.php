<?php
// Wordt bovenaan elke pagina ingeladen: sessie, config, klassen en helpers.

// Sessiecookie: niet leesbaar voor JavaScript en niet meegestuurd door formulieren op andere sites.
session_set_cookie_params([
    'path'     => '/',
    'secure'   => ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

// De browser mag bestandstypes niet raden en onze pagina's niet in een frame op een andere site tonen.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

$configFile = __DIR__ . '/../config.php';
if (!file_exists($configFile)) {
    exit('config.php ontbreekt: kopieer config.example.php naar config.php en vul je gegevens in.');
}
require_once $configFile;

// Laad een klasse automatisch zodra je ze gebruikt: Pechpunt\User staat in classes/User.php.
spl_autoload_register(function (string $class) {
    $prefix = 'Pechpunt\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/../classes/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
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

require_once __DIR__ . '/auth.php';
