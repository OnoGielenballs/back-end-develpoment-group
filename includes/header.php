<?php
// Gebruik: $pageTitle = '...'; include __DIR__ . '/../includes/header.php';
$user = currentUser();
$links = [
    'admin'         => ['admin/index.php' => 'Dashboard', 'admin/klant-toevoegen.php' => 'Klant toevoegen'],
    'pechverhelper' => ['pechverhelper/index.php' => 'Oproepen'],
    'klant'         => ['klant/index.php' => 'Home'],
];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Pechpunt') ?> · Pechpunt</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base() ?>css/base.css">
</head>
<body>
<?php if ($user !== null): ?>
    <header class="topbar">
        <a class="logo" href="<?= base() . homeFor($user) ?>">
            <span class="logo-mark"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></span> pechpunt
        </a>
        <nav class="topbar-nav">
            <?php foreach ($links[$user->getRole()] as $href => $label): ?>
                <a href="<?= base() . $href ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="topbar-user">
            <span><?= e($user->getFirstname()) ?> · <?= e($user->getRole()) ?></span>
            <a class="btn btn-ghost btn-small" href="<?= base() ?>logout.php">Uitloggen</a>
        </div>
    </header>
<?php endif; ?>
<main>
