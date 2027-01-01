<?php
// Tabbalk voor de klant (Figma M1.1, M1.6, M1.8 en M1.10): onderaan op gsm, in de topbar op desktop.
// Wordt geladen door header.php. Een pagina die nog niet bestaat, krijgt een uitgeschakelde tab.

$tabs = [
    ['label' => 'Home', 'href' => 'index.php', 'pages' => ['index.php'],
     'icon' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21v-8h6v8"/>'],
    ['label' => 'Oproepen', 'href' => 'oproepen.php', 'pages' => ['oproepen.php', 'hulp-onderweg.php'],
     'icon' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 11h.01M12 11h4M9 16h.01M12 16h4"/>'],
    ['label' => 'Melden', 'href' => 'pech-melden.php', 'pages' => ['pech-melden.php'],
     'icon' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>'],
    ['label' => 'Facturen', 'href' => 'facturen.php', 'pages' => ['facturen.php'],
     'icon' => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>'],
    ['label' => 'Profiel', 'href' => 'profiel.php', 'pages' => ['profiel.php', 'gegevens.php', 'abonnement.php'],
     'icon' => '<circle cx="12" cy="8" r="4"/><path d="M5 21c0-4 3-6 7-6s7 2 7 6"/>'],
];
$currentTab = basename($_SERVER['SCRIPT_FILENAME']);
?>
<nav class="tabbar" aria-label="Hoofdmenu">
    <?php foreach ($tabs as $tab):
        $exists = is_file(__DIR__ . '/../klant/' . $tab['href']);
        $active = in_array($currentTab, $tab['pages'], true);
        $classes = trim(($tab['label'] === 'Melden' ? 'tab-main ' : '') . ($active ? 'active' : ''));
    ?>
        <a class="<?= e($classes) ?>"<?= $active ? ' aria-current="page"' : '' ?><?= $exists ? ' href="' . e(base() . 'klant/' . $tab['href']) . '"' : ' role="link" aria-disabled="true" title="Nog niet beschikbaar"' ?>>
            <span class="tab-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $tab['icon'] ?></svg></span>
            <?= e($tab['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>
