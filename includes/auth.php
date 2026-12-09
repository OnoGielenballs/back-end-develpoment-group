<?php
// Inloggen bijhouden en pagina's beveiligen per rol.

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

/** De startpagina van elke rol. */
function homeFor(User $user): string
{
    return match ($user->getRole()) {
        'admin'         => 'admin/index.php',
        'pechverhelper' => 'pechverhelper/index.php',
        default         => 'klant/index.php',
    };
}
