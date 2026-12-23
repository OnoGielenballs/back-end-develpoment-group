<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireRole('admin');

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
</div>

<div id="live-error" class="alert alert-error" role="alert" hidden></div>
<p id="live-status" class="visually-hidden" role="status"></p>
<div id="live-calls" data-url="<?= base() ?>ajax/live-calls.php" data-waiting="<?= count($live['waiting']) ?>"><?php include __DIR__ . '/../includes/oproepen-live.php'; ?></div>

<script src="<?= base() ?>js/oproepen.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
