<?php
// Gebruik: $pageTitle = '...'; include __DIR__ . '/../includes/header.php';
// Admin krijgt de sidebar uit Figma (D2.x), klant en pechverhelper de topbar.

use Pechpunt\AdminStats;

$user = currentUser();
$links = [
    'pechverhelper' => ['pechverhelper/index.php' => 'Oproepen'],
    // De klant heeft een eigen menu: includes/nav-klant.php.
];
$isAdmin = $user !== null && $user->getRole() === 'admin';
$isCustomer = $user !== null && $user->getRole() === 'klant';

if ($isAdmin) {
    // 'href'  = bestanden in admin/ in volgorde van voorkeur; bestaat geen enkel ervan → uitgeschakelde link (#).
    // 'pages' = bestanden waarbij deze link actief is (ook subpagina's).
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'oproepen'  => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21h4"/>',
        'klanten'   => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M16 4a4 4 0 0 1 0 8M22 21c0-3-2-5-4-6"/>',
        'helpers'   => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>',
        'financien' => '<path d="M18 7a7 7 0 1 0 0 10M4 10h10M4 14h10"/>',
    ];
    $adminStats = AdminStats::sidebar();
    $adminNav = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'href' => ['index.php'], 'pages' => ['index.php', 'stijlgids.php']],
        ['label' => 'Oproepen', 'icon' => 'oproepen', 'href' => ['oproepen.php', 'alle-oproepen.php'], 'pages' => ['oproepen.php', 'alle-oproepen.php'],
         'count' => $adminStats['waiting'], 'countClass' => 'sidebar-count sidebar-count-red', 'countTitle' => 'wachten op een pechverhelper'],
        ['label' => 'Klanten', 'icon' => 'klanten', 'href' => ['klanten.php', 'klant-toevoegen.php'], 'pages' => ['klanten.php', 'klant-toevoegen.php', 'klant.php']],
        ['label' => 'Pechverhelpers', 'icon' => 'helpers', 'href' => ['pechverhelpers.php'], 'pages' => ['pechverhelpers.php', 'pechverhelper.php'],
         'count' => $adminStats['available'], 'countClass' => 'sidebar-count', 'countTitle' => 'beschikbaar'],
        ['label' => 'Financiën', 'icon' => 'financien', 'href' => ['financien.php'], 'pages' => ['financien.php']],
    ];
    $inAdmin = basename(dirname($_SERVER['SCRIPT_FILENAME'])) === 'admin';
    $currentPage = basename($_SERVER['SCRIPT_FILENAME']);
    $adminDir = __DIR__ . '/../admin/';
    $initials = strtoupper(mb_substr($user->getFirstname(), 0, 1) . mb_substr($user->getLastname(), 0, 1));
}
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
<?php if ($isAdmin): ?>
    <link rel="stylesheet" href="<?= base() ?>css/admin.css">
<?php elseif ($isCustomer): ?>
    <link rel="stylesheet" href="<?= base() ?>css/nav-klant.css">
<?php endif; ?>
</head>
<?php if ($isAdmin): ?>
<body class="admin">
    <aside class="sidebar">
        <a class="logo" href="<?= base() ?>admin/index.php">
            <span class="logo-mark"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></span> pechpunt
        </a>
        <p class="sidebar-title">BEHEER</p>
        <nav class="sidebar-nav" aria-label="Beheer">
            <?php foreach ($adminNav as $item):
                $target = null;
                foreach ($item['href'] as $file) {
                    if (is_file($adminDir . $file)) {
                        $target = $file;
                        break;
                    }
                }
                $active = $inAdmin && in_array($currentPage, $item['pages'], true);
            ?>
                <a<?= $active ? ' class="active" aria-current="page"' : '' ?> href="<?= $target !== null ? base() . 'admin/' . e($target) : '#' ?>"<?= $target === null ? ' aria-disabled="true" title="Nog niet beschikbaar"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $icons[$item['icon']] ?></svg>
                    <?= e($item['label']) ?>
                    <?php if (!empty($item['count'])): ?>
                        <span class="<?= e($item['countClass']) ?>" title="<?= e($item['count'] . ' ' . $item['countTitle']) ?>"><?= (int) $item['count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-live">
            <small>LIVE</small>
            <strong><?= $adminStats['active'] ?> <?= $adminStats['active'] === 1 ? 'oproep' : 'oproepen' ?> actief</strong>
            <span><?= $adminStats['available'] ?> <?= $adminStats['available'] === 1 ? 'pechverhelper' : 'pechverhelpers' ?> beschikbaar</span>
        </div>
        <div class="sidebar-user">
            <span class="avatar"><?= e($initials) ?></span>
            <div><?= e($user->getFullName()) ?><span>Beheerder</span></div>
            <a href="<?= base() ?>logout.php" title="Uitloggen" aria-label="Uitloggen">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            </a>
        </div>
    </aside>
<main class="admin-main">
<?php else: ?>
<body>
<?php if ($user !== null): ?>
    <header class="topbar">
        <a class="logo" href="<?= base() . homeFor($user) ?>">
            <span class="logo-mark"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></span> pechpunt
        </a>
        <?php if ($isCustomer): ?>
            <?php include __DIR__ . '/nav-klant.php'; ?>
        <?php else: ?>
            <nav class="topbar-nav">
                <?php foreach ($links[$user->getRole()] as $href => $label): ?>
                    <a href="<?= base() . $href ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <div class="topbar-user">
            <span><?= e($user->getFirstname()) ?> · <?= e($user->getRole()) ?></span>
            <a class="btn btn-ghost btn-small" href="<?= base() ?>logout.php">Uitloggen</a>
        </div>
    </header>
<?php endif; ?>
<main>
<?php endif; ?>
