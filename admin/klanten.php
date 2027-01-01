<?php

use Pechpunt\Call;
use Pechpunt\CustomerAdmin;
use Pechpunt\Subscription;

require_once __DIR__ . '/../includes/bootstrap.php';
requireRole('admin');

$query = $_GET['q'] ?? '';
$status = $_GET['status'] ?? 'alle';
$query = is_string($query) && mb_check_encoding($query, 'UTF-8') ? $query : '';
$status = is_string($status) ? $status : 'alle';

$tiles = CustomerAdmin::tiles();
$result = CustomerAdmin::search($query, $status, (int) ($_GET['page'] ?? 1));

$amount = fn ($value, int $decimals = 0): string => '€ ' . number_format((float) $value, $decimals, ',', '.');
$number = fn ($value): string => number_format((int) $value, 0, ',', '.');

$pageTitle = 'Klanten';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/klanten.css">

<div class="admin-head">
    <div>
        <h1>Klanten</h1>
        <p>Alle leden met een jaarabonnement</p>
    </div>
    <div class="admin-actions">
        <?php // Zonder JavaScript werkt dit als een gewoon zoekformulier. ?>
        <form class="search" id="customer-search" action="klanten.php" method="get" role="search" data-url="<?= base() ?>ajax/search-customers.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" value="<?= e($result['query']) ?>" maxlength="100" autocomplete="off" placeholder="Zoek naam, e-mail, nummerplaat…" aria-label="Zoek een klant op naam, e-mail, klantnummer of nummerplaat">
            <input type="hidden" name="status" value="<?= e($result['status']) ?>">
        </form>
        <a class="btn btn-primary btn-sm" href="klant-toevoegen.php">+ Klant toevoegen</a>
    </div>
</div>

<div class="tiles">
    <div class="tile"><div>
        <span class="tile-label">Actieve abonnementen</span>
        <span class="tile-value"><?= $number($tiles['active']) ?></span>
        <span class="tile-sub up"><?= $amount($tiles['yearly']) ?> per jaar excl. btw</span>
    </div></div>
    <div class="tile"><div>
        <span class="tile-label">Meer dan <?= Subscription::INCLUDED_CALLS ?> oproepen</span>
        <span class="tile-value"><?= $number($tiles['over_limit']) ?></span>
        <span class="tile-sub customer-sub-red"><?= $number($tiles['extra_calls']) ?> × <?= $amount(Call::EXTRA_PRICE) ?> extra</span>
    </div></div>
    <div class="tile"><div>
        <span class="tile-label">Niet actief</span>
        <span class="tile-value"><?= $number($tiles['inactive']) ?></span>
        <span class="tile-sub customer-sub-amber">wachten op activatie</span>
    </div></div>
    <div class="tile"><div>
        <span class="tile-label">Openstaande facturen</span>
        <span class="tile-value"><?= $amount($tiles['open_amount'], 2) ?></span>
        <span class="tile-sub customer-sub-red"><?= $number($tiles['open_count']) ?> <?= (int) $tiles['open_count'] === 1 ? 'factuur' : 'facturen' ?> · incl. btw</span>
    </div></div>
</div>

<div id="customer-error" class="alert alert-error" role="alert" hidden></div>
<p id="customer-count" class="visually-hidden" role="status"></p>
<div id="customer-list"><?php include __DIR__ . '/../includes/klanten-tabel.php'; ?></div>

<script src="<?= base() ?>js/klanten.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
