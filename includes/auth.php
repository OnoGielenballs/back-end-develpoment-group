<?php
// Inloggen bijhouden en pagina's beveiligen per rol.

use Pechpunt\User;

function currentUser(): ?User
{
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id']) ? User::findById((int) $_SESSION['user_id']) : null;
    }
    return $user;
}

/**
 * Zet bovenaan een pagina, bv. requireRole('admin');
 * Niet ingelogd → naar login. Verkeerde rol → naar je eigen startpagina.
 */
function requireRole(string ...$roles): User
{
    $user = currentUser();
    if ($user === null) {
        header('Location: ' . base() . 'login.php');
        exit;
    }
    if (!in_array($user->getRole(), $roles, true)) {
        header('Location: ' . base() . homeFor($user));
        exit;
    }
    return $user;
}

/**
 * Klopt het CSRF-token van het verstuurde formulier?
 * Zonder token in de sessie is het antwoord altijd nee.
 */
function csrfIsValid(): bool
{
    $expected = $_SESSION['csrf'] ?? '';
    $given = $_POST['csrf'] ?? '';
    return $expected !== '' && is_string($given) && hash_equals($expected, $given);
}

/** Tekst uit een verstuurd formulier. Iets anders dan tekst (bv. een lijst) wordt een lege tekst. */
function postText(string $field): string
{
    $value = $_POST[$field] ?? '';
    return is_string($value) ? $value : '';
}

/** De startpagina van elke rol. */
function homeFor(User $user): string
{
    return match ($user->getRole()) {
        'admin'         => 'admin/index.php',
        'pechverhelper' => 'pechverhelper/index.php',
        default         => 'klant/index.php',
    };
}
