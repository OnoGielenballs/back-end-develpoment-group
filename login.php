<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Al ingelogd? Meteen naar je eigen startpagina.
if (currentUser() !== null) {
    header('Location: ' . homeFor(currentUser()));
    exit;
}

$role = ($_GET['rol'] ?? 'klant') === 'werknemer' ? 'werknemer' : 'klant';
$error = null;
$email = '';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Je sessie is verlopen. Probeer opnieuw.';
    } else {
        try {
            $user = User::canLogin($email, $password);
            if ($user === null) {
                $error = 'E-mailadres of wachtwoord klopt niet.';
            } elseif (!$user->isActive()) {
                $error = 'Je account is nog niet actief. Een medewerker activeert je jaarabonnement zodra je betaling binnen is.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user->getId();
                header('Location: ' . homeFor($user));
                exit;
            }
        } catch (PDOException $ex) {
            $error = 'Kan geen verbinding maken met de database. Kijk config.php na.';
        }
    }
}

$pageTitle = 'Inloggen';
include __DIR__ . '/includes/header.php';
?>
<div class="login">
    <section class="login-hero">
        <div class="logo logo-light"><span class="logo-mark"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></span> pechpunt</div>
        <h1>Stilgevallen?<br><span>We zijn onderweg.</span></h1>
        <p>Jaarabonnement € 200 (excl. btw) · 3 oproepen per jaar inbegrepen · 24/7 hulp.</p>
    </section>

    <section class="login-form">
        <h2>Welkom terug</h2>
        <p class="muted">
            <?= $role === 'klant' ? 'Log in om hulp te vragen of je oproepen te volgen.' : 'Log in met je werknemersaccount.' ?>
        </p>

        <div class="segment">
            <a href="login.php?rol=klant" class="<?= $role === 'klant' ? 'active' : '' ?>">Klant</a>
            <a href="login.php?rol=werknemer" class="<?= $role === 'werknemer' ? 'active' : '' ?>">Werknemer</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php?rol=<?= e($role) ?>">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

            <label class="field">
                <span>E-mailadres</span>
                <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
            </label>

            <label class="field">
                <span>Wachtwoord</span>
                <input type="password" name="password" required autocomplete="current-password">
            </label>

            <button type="submit" class="btn btn-primary btn-block">Inloggen</button>
        </form>

        <p class="muted small center">
            <?= $role === 'klant'
                ? 'Nog geen klant? Een medewerker schrijft je in en activeert je abonnement.'
                : 'Pechverhelpers zien hun oproepen, beheerders gaan naar het dashboard.' ?>
        </p>
    </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
