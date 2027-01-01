<?php

use Pechpunt\CallAdmin;

require_once __DIR__ . '/../includes/bootstrap.php';
requireRole('admin');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$live = CallAdmin::live();

$days = ['Zondag', 'Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag'];
$months = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
$now = strtotime($live['now']);
$today = $days[(int) date('w', $now)] . ' ' . date('j', $now) . ' ' . $months[(int) date('n', $now) - 1] . ' ' . date('Y', $now);

$pageTitle = 'Oproepen';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/oproepen.css">

<div class="admin-head">
    <div>
        <h1>Oproepen <span class="live-pill" id="live-pill">Live · ververst elke 10 s</span></h1>
        <p><?= e($today) ?> · <span id="live-time"><?= date('H:i', $now) ?></span></p>
    </div>
    <div class="admin-actions">
        <a class="btn btn-secondary btn-sm" href="alle-oproepen.php">Alle oproepen</a>
    </div>
</div>

<div id="assign-done" class="alert alert-success" role="status" tabindex="-1" hidden></div>
<div id="live-error" class="alert alert-error" role="alert" hidden></div>
<p id="live-status" class="visually-hidden" role="status"></p>
<div id="live-calls" data-url="<?= base() ?>ajax/live-calls.php" data-waiting="<?= count($live['waiting']) ?>"><?php include __DIR__ . '/../includes/oproepen-live.php'; ?></div>

<dialog class="drawer" id="assign" aria-labelledby="assign-title"
        data-panel-url="<?= base() ?>ajax/assign-panel.php"
        data-assign-url="<?= base() ?>ajax/assign-helper.php"
        data-csrf="<?= e($_SESSION['csrf']) ?>">
    <div class="drawer-head">
        <div><small id="assign-number"></small><h2 id="assign-title">Pechverhelper uitsturen</h2></div>
        <button class="drawer-close" type="button" data-close aria-label="Sluiten">×</button>
    </div>
    <div id="assign-content"></div>
</dialog>

<script src="<?= base() ?>js/oproepen.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
