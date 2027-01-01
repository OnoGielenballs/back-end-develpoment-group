<?php

use Pechpunt\Call;
use Pechpunt\CallAdmin;
use Pechpunt\CustomerAdmin;
use Pechpunt\Invoice;
use Pechpunt\ProfitStats;
use Pechpunt\Subscription;

require_once __DIR__ . '/../includes/bootstrap.php';
requireRole('admin');

$now = ProfitStats::now();
$currentYear = (int) substr($now, 0, 4);
$years = ProfitStats::years();
$year = filter_var($_GET['jaar'] ?? null, FILTER_VALIDATE_INT);
$year = in_array($year, $years, true) ? $year : $currentYear;

$stats = ProfitStats::year($year);
$withoutInvoice = ProfitStats::subscriptionsWithoutInvoice($year);
$activeCustomers = (int) CustomerAdmin::tiles()['active'];

// Wachtende oproepen eerst; het volledige overzicht staat op het live scherm.
$live = CallAdmin::live();
$openCalls = array_merge($live['waiting'], $live['running']);
$shownCalls = array_slice($openCalls, 0, 5);

$days = ['Zondag', 'Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag'];
$months = [1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
$shortMonths = [1 => 'Jan', 'Feb', 'Mrt', 'Apr', 'Mei', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dec'];
$time = strtotime($now);
$today = $days[(int) date('w', $time)] . ' ' . date('j', $time) . ' ' . $months[(int) date('n', $time)] . ' ' . date('Y', $time);

$number = fn (int $value): string => number_format($value, 0, ',', '.');
// Centen enkel tonen als ze er zijn: "€ 200" en "€ 66,12".
$euro = function (float $value): string {
    $value = round($value, 2);
    return ($value < 0 ? '−' : '') . '€ ' . number_format(abs($value), floor($value) === $value ? 0 : 2, ',', '.');
};
$percent = fn (float $value, int $decimals = 1): string => str_replace('-', '−', number_format($value * 100, $decimals, ',', '.')) . '%';

// "3 × € 66,12", of enkel het aantal als niet elke factuur hetzelfde bedrag heeft.
$lines = function (array $type) use ($number, $euro): string {
    if ($type['count'] === 0) {
        return 'geen facturen';
    }
    $price = round($type['amount'] / $type['count'], 2);
    return abs($price * $type['count'] - $type['amount']) < 0.005
        ? $number($type['count']) . ' × ' . $euro($price)
        : $number($type['count']) . ' facturen';
};

// Grafiek: van dit jaar enkel de maanden tot nu.
$chart = array_slice($stats['months'], 0, $year === $currentYear ? (int) date('n', $time) : 12, true);
$highest = max(array_map(fn (array $month) => max($month['revenue'], $month['costs']), $chart));
// Bovenkant van de as is een rond getal: 100, 200, 500, 1000, 2000, …
$axisMax = 100;
for ($i = 0; $axisMax < $highest; $i++) {
    $axisMax *= [2, 2.5, 2][$i % 3];
}

// Waarschuwing over de laatste maand waarin de kosten (bijna) even hoog waren als de omzet.
$warnings = array_filter($chart, [ProfitStats::class, 'isWarning']);
$warning = null;
if ($warnings !== []) {
    $last = array_key_last($warnings);
    $month = $warnings[$last];
    $warning = ucfirst($months[$last]) . ': ' . ($month['revenue'] > 0
        ? 'de kosten zijn ' . $percent($month['costs'] / $month['revenue'], 0) . ' van de omzet.'
        : $euro($month['costs']) . ' kosten en geen omzet.');
    $others = array_map(fn (int $nr) => $months[$nr], array_slice(array_keys($warnings), 0, -1));
    if ($others !== []) {
        $final = array_pop($others);
        $warning .= ' Ook in ' . ($others === [] ? '' : implode(', ', $others) . ' en ') . $final . ' waren de kosten minstens ' . $percent(ProfitStats::WARNING_RATIO, 0) . ' van de omzet.';
    }
}

$breakEven = (int) floor(Subscription::PRICE_EXCL / ProfitStats::COST_PER_CALL);
$extraExcl = round(Call::EXTRA_PRICE / (1 + Invoice::VAT_RATE), 2);
$profitLabel = $stats['profit'] < 0 ? 'Nettoverlies' : 'Nettowinst';

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/dashboard.css">

<div class="admin-head">
    <div>
        <h1>Dashboard</h1>
        <p><?= e($today) ?> · bedragen excl. btw</p>
    </div>
    <div class="admin-actions">
        <form class="search" action="alle-oproepen.php" method="get" role="search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" maxlength="100" placeholder="Zoek klant, oproep, nummerplaat…" aria-label="Zoek in alle oproepen op klant, oproepnummer of nummerplaat">
        </form>
        <form class="dash-year" action="index.php" method="get">
            <select name="jaar" aria-label="Jaar">
                <?php foreach ($years as $option): ?>
                    <option value="<?= $option ?>"<?= $option === $year ? ' selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary btn-sm" type="submit">Toon</button>
        </form>
    </div>
</div>

<div class="tiles">
    <div class="tile">
        <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M16 4a4 4 0 0 1 0 8M22 21c0-3-2-5-4-6"/></svg></span>
        <div><span class="tile-label">Actieve klanten</span><span class="tile-value"><?= $number($activeCustomers) ?></span><span class="tile-sub">met een abonnement vandaag</span></div>
    </div>
    <div class="tile">
        <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 13l2 2 4-4"/></svg></span>
        <div><span class="tile-label">Afgehandelde oproepen</span><span class="tile-value"><?= $number($stats['calls']) ?></span><span class="tile-sub"><?= $year === $currentYear && $activeCustomers > 0 ? 'Ø ' . number_format($stats['calls'] / $activeCustomers, 2, ',', '.') . ' per actieve klant' : 'in ' . $year ?></span></div>
    </div>
    <div class="tile">
        <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 7a7 7 0 1 0 0 10M4 10h10M4 14h10"/></svg></span>
        <div><span class="tile-label">Omzet <?= $year ?></span><span class="tile-value"><?= e($euro($stats['revenue'])) ?></span><span class="tile-sub">abonnementen + extra</span></div>
    </div>
    <div class="tile tile-dark">
        <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span>
        <div><span class="tile-label"><?= $profitLabel ?> <?= $year ?></span><span class="tile-value"><?= e($euro($stats['profit'])) ?></span><span class="tile-sub"><?= $stats['margin'] === null ? 'geen omzet' : e($percent($stats['margin'])) . ' marge' ?></span></div>
    </div>
</div>

<div class="grid-2 dash-grid">
    <section class="panel chart" aria-labelledby="chart-title">
        <div class="panel-head">
            <h2 id="chart-title">Omzet vs. kosten pechverhelpers</h2>
            <div class="chart-legend">
                <span><i class="key-revenue"></i> Omzet</span>
                <span><i class="key-costs"></i> Kosten</span>
                <?php if ($warnings !== []): ?><span><i class="key-warning"></i> Kosten ≥ <?= e($percent(ProfitStats::WARNING_RATIO, 0)) ?> van omzet</span><?php endif; ?>
            </div>
        </div>
        <p class="dash-sub">Per maand in <?= $year ?> · kosten = <?= e($euro(ProfitStats::COST_PER_CALL)) ?> per afgehandelde oproep</p>

        <div class="chart-plot">
            <?php foreach ([1, 0.5] as $part): ?>
                <div class="chart-line" style="bottom: <?= $part * 100 ?>%"><span><?= e($euro($axisMax * $part)) ?></span></div>
            <?php endforeach; ?>
            <?php foreach ($chart as $nr => $month): ?>
                <div class="chart-month<?= $nr <= 2 ? ' is-start' : '' ?>" tabindex="0">
                    <span class="bar bar-revenue" style="height: <?= round($month['revenue'] / $axisMax * 100, 2) ?>%"></span>
                    <span class="bar bar-costs<?= isset($warnings[$nr]) ? ' is-warning' : '' ?>" style="height: <?= round($month['costs'] / $axisMax * 100, 2) ?>%"></span>
                    <span class="chart-name" aria-hidden="true"><?= $shortMonths[$nr] ?></span>
                    <span class="chart-tip"><strong><?= ucfirst($months[$nr]) ?></strong> Omzet: <?= e($euro($month['revenue'])) ?><br>Kosten: <?= e($euro($month['costs'])) ?> (<?= $number($month['calls']) ?> <?= $month['calls'] === 1 ? 'oproep' : 'oproepen' ?>)</span>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($warning !== null): ?>
            <p class="alert alert-warning">⚠ <?= e($warning) ?></p>
        <?php endif; ?>

        <details class="chart-data">
            <summary>Cijfers per maand</summary>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Maand</th><th class="num">Omzet</th><th class="num">Oproepen</th><th class="num">Kosten</th><th class="num">Resultaat</th></tr></thead>
                    <tbody>
                        <?php foreach ($chart as $nr => $month): ?>
                            <tr>
                                <td><?= ucfirst($months[$nr]) ?></td>
                                <td class="num"><?= e($euro($month['revenue'])) ?></td>
                                <td class="num"><?= $number($month['calls']) ?></td>
                                <td class="num"><?= e($euro($month['costs'])) ?></td>
                                <td class="num"><?= e($euro($month['revenue'] - $month['costs'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Winstgevendheid <?= $year ?></h2></div>
        <dl class="profit">
            <div><dt>Abonnementen<span><?= e($lines($stats['subscriptions'])) ?></span></dt><dd>+ <?= e($euro($stats['subscriptions']['amount'])) ?></dd></div>
            <div><dt>Extra oproepen<span><?= e($lines($stats['extra'])) ?></span></dt><dd class="is-plus">+ <?= e($euro($stats['extra']['amount'])) ?></dd></div>
            <div><dt>Uitbetalingen pechverhelpers<span><?= $number($stats['calls']) ?> × <?= e($euro(ProfitStats::COST_PER_CALL)) ?></span></dt><dd class="is-min">− <?= e($euro($stats['costs'])) ?></dd></div>
            <div class="profit-total"><dt><?= $profitLabel ?></dt><dd<?= $stats['profit'] < 0 ? ' class="is-min"' : '' ?>><?= e($euro($stats['profit'])) ?></dd></div>
        </dl>
        <p class="break-even">
            <strong>BREAK-EVEN</strong>
            Een klant is break-even bij <?= $breakEven ?> oproepen per jaar (<?= $breakEven ?> × <?= e($euro(ProfitStats::COST_PER_CALL)) ?> = <?= e($euro(Subscription::PRICE_EXCL)) ?>); bij minder oproepen is er winst.
            Vanaf de <?= Subscription::INCLUDED_CALLS + 1 ?>e oproep dekt de toeslag van <?= e($euro(Call::EXTRA_PRICE)) ?> (<?= e($euro($extraExcl)) ?> excl. btw) <?= e($percent($extraExcl / ProfitStats::COST_PER_CALL, 0)) ?> van de kost.
        </p>
        <?php if ($withoutInvoice > 0): ?>
            <p class="profit-note"><?= $number($withoutInvoice) ?> <?= $withoutInvoice === 1 ? "abonnement dat in $year startte, heeft geen factuur en telt" : "abonnementen die in $year startten, hebben geen factuur en tellen" ?> niet mee in de omzet.</p>
        <?php endif; ?>
    </section>
</div>

<section class="table-wrap dash-live">
    <div class="panel-head">
        <h2>Live oproepen <span class="badge badge-toegewezen"><?= count($openCalls) ?> actief</span></h2>
        <a href="oproepen.php">Alle live oproepen →</a>
    </div>
    <table class="table table-cards">
        <thead>
            <tr><th>Oproep</th><th>Klant</th><th>Locatie</th><th>Pechverhelper</th><th>Status</th><th>Kost klant</th><th>Aangevraagd</th></tr>
        </thead>
        <tbody>
            <?php if ($shownCalls === []): ?>
                <tr><td class="table-empty" colspan="7">Geen actieve oproepen.</td></tr>
            <?php endif; ?>
            <?php foreach ($shownCalls as $call):
                [$badge, $status] = CallAdmin::statusBadge($call['status']);
                [$costClass, $costText] = CallAdmin::customerCost($call);
            ?>
                <tr>
                    <td class="cell-strong" data-label="Oproep"><?= e(CallAdmin::number($call)) ?></td>
                    <td data-label="Klant"><a href="klant.php?id=<?= (int) $call['customer_id'] ?>"><?= e($call['firstname'] . ' ' . $call['lastname']) ?></a></td>
                    <td class="cell-wide dash-location" data-label="Locatie"><?= e($call['location']) ?></td>
                    <td data-label="Pechverhelper"><?= $call['driver_id'] ? e($call['driver_firstname'] . ' ' . $call['driver_lastname']) : '—' ?></td>
                    <td data-label="Status"><span class="badge badge-<?= e($badge) ?>"><?= e($status) ?></span></td>
                    <td class="cost <?= $costClass ?>" data-label="Kost klant"><?= e($costText) ?></td>
                    <td data-label="Aangevraagd"><?= e(CallAdmin::time($call['created_at'], $live['now'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
