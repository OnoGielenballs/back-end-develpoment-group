<?php

use Pechpunt\Invoice;
use Pechpunt\InvoiceAdmin;
use Pechpunt\ProfitStats;

require_once __DIR__ . '/../includes/bootstrap.php';
requireRole('admin');

$currentYear = (int) substr(ProfitStats::now(), 0, 4);
$years = ProfitStats::years();
$year = filter_var($_GET['jaar'] ?? null, FILTER_VALIDATE_INT);
$year = in_array($year, $years, true) ? $year : $currentYear;

$query = $_GET['q'] ?? '';
$filter = $_GET['status'] ?? 'alle';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
$query = is_string($query) && mb_check_encoding($query, 'UTF-8') ? $query : '';
$filter = is_string($filter) ? $filter : 'alle';

$stats = ProfitStats::year($year);
$previousRevenue = ProfitStats::year($year - 1)['revenue'];
$withoutInvoice = ProfitStats::subscriptionsWithoutInvoice($year);
$open = InvoiceAdmin::open($year);
$result = InvoiceAdmin::search($year, $query, $filter, $page);

$number = fn ($value): string => number_format((int) $value, 0, ',', '.');
// Centen enkel tonen als ze er zijn: "€ 200" en "€ 66,12".
$euro = function (float $value): string {
    $value = round($value, 2);
    return ($value < 0 ? '−' : '') . '€ ' . number_format(abs($value), floor($value) === $value ? 0 : 2, ',', '.');
};
$percent = fn (float $value): string => str_replace('-', '−', number_format($value * 100, 1, ',', '.')) . '%';

$months = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
// Jaartal enkel als het niet het gekozen jaar is: "16 dec" of "9 jan 2027".
$dateLabel = function (string $date) use ($months, $year): string {
    $time = strtotime($date);
    $label = date('j', $time) . ' ' . $months[(int) date('n', $time) - 1];
    return (int) date('Y', $time) === $year ? $label : $label . ' ' . date('Y', $time);
};

// Link naar deze lijst met behoud van jaar en zoekterm; een ander filter begint terug op pagina 1.
$listUrl = fn (string $filter, int $page = 1): string => 'financien.php?' . http_build_query(array_filter([
    'jaar'   => $year,
    'q'      => $result['query'],
    'status' => $filter === 'alle' ? '' : $filter,
    'page'   => $page > 1 ? $page : '',
], fn ($value) => $value !== ''));

// Paginanummers: eerste, laatste en die rond de huidige.
$pageNumbers = array_filter(
    range(1, $result['pages']),
    fn (int $p) => $p === 1 || $p === $result['pages'] || abs($p - $result['page']) <= 1
);

$growth = $previousRevenue > 0 ? $stats['revenue'] / $previousRevenue - 1 : null;
$sources = [
    ['label' => 'Abonnementen', 'class' => 'source-subscriptions', 'amount' => $stats['subscriptions']['amount']],
    ['label' => 'Extra oproepen', 'class' => 'source-extra', 'amount' => $stats['extra']['amount']],
];

$pageTitle = 'Financiën';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/financien.css">

<div class="admin-head">
    <div>
        <h1>Financiën</h1>
        <p>Facturen, omzet en uitbetalingen · <?= $year ?></p>
    </div>
    <div class="admin-actions finance-year">
        <?php // Hoort bij het zoekformulier onderaan, zodat jaar, zoekterm en filter samen verstuurd worden. ?>
        <select name="jaar" form="invoice-search" aria-label="Jaar">
            <?php foreach ($years as $option): ?>
                <option value="<?= $option ?>"<?= $option === $year ? ' selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit" form="invoice-search">Toon</button>
    </div>
</div>

<div class="tiles">
    <div class="tile">
        <div>
            <span class="tile-label">Omzet <?= $year ?></span>
            <strong class="tile-value"><?= e($euro($stats['revenue'])) ?></strong>
            <?php if ($growth !== null): ?>
                <span class="tile-sub<?= $growth > 0 ? ' up' : '' ?>"><?= $growth > 0 ? '+' : '' ?><?= e($percent($growth)) ?> t.o.v. <?= $year === $currentYear ? 'heel ' : '' ?><?= $year - 1 ?></span>
            <?php else: ?>
                <span class="tile-sub">excl. btw</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="tile">
        <div>
            <span class="tile-label">Uitbetalingen</span>
            <strong class="tile-value"><?= e($euro($stats['costs'])) ?></strong>
            <span class="tile-sub"><?= $number($stats['calls']) ?> <?= $stats['calls'] === 1 ? 'oproep' : 'oproepen' ?> × <?= e($euro(ProfitStats::COST_PER_CALL)) ?></span>
        </div>
    </div>
    <div class="tile">
        <div>
            <span class="tile-label">Openstaand (incl. btw)</span>
            <strong class="tile-value"><?= e($euro((float) $open['amount'])) ?></strong>
            <span class="tile-sub"><?= $number($open['count']) ?> <?= (int) $open['count'] === 1 ? 'factuur' : 'facturen' ?><?php if ($open['overdue'] > 0): ?>, <span class="is-overdue"><?= $number($open['overdue']) ?> vervallen</span><?php endif; ?></span>
            <?php if ($open['other_amount'] > 0): ?>
                <span class="tile-sub">+ <?= e($euro((float) $open['other_amount'])) ?> uit andere jaren</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="tile tile-dark">
        <div>
            <span class="tile-label"><?= $stats['profit'] < 0 ? 'Nettoverlies' : 'Nettowinst' ?></span>
            <strong class="tile-value"><?= e($euro($stats['profit'])) ?></strong>
            <span class="tile-sub"><?= $stats['margin'] !== null ? 'marge ' . e($percent($stats['margin'])) : 'geen omzet' ?></span>
        </div>
    </div>
</div>

<div class="grid-2 finance-grid">
    <section aria-label="Facturen">
        <div class="filters">
            <nav class="pills" aria-label="Filter op status">
                <?php foreach (InvoiceAdmin::FILTERS as $code => $label): ?>
                    <a class="pill<?= $code === $result['filter'] ? ' active' : '' ?>" href="<?= e($listUrl($code)) ?>"<?= $code === $result['filter'] ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span><?= $number($result['counts'][$code]) ?></span></a>
                <?php endforeach; ?>
            </nav>
            <form class="search" id="invoice-search" action="financien.php" method="get" role="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="<?= e($result['query']) ?>" maxlength="100" placeholder="Zoek factuur…" aria-label="Zoek op naam, e-mail of factuurnummer">
                <?php if ($result['filter'] !== 'alle'): ?><input type="hidden" name="status" value="<?= e($result['filter']) ?>"><?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table table-cards invoice-table">
                <thead>
                    <tr><th>Klant</th><th>Factuur</th><th>Datum</th><th>Vervalt</th><th>Bedrag</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if ($result['invoices'] === []): ?>
                        <tr><td class="table-empty" colspan="6">Geen facturen gevonden in <?= $year ?>.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($result['invoices'] as $invoice):
                        $initials = mb_strtoupper(mb_substr($invoice['firstname'], 0, 1) . mb_substr($invoice['lastname'], 0, 1));
                    ?>
                        <tr>
                            <td class="cell-wide" data-label="Klant">
                                <div class="cell-person">
                                    <span class="avatar avatar-soft" aria-hidden="true"><?= e($initials) ?></span>
                                    <div class="cell-two">
                                        <strong><a href="klant.php?id=<?= (int) $invoice['user_id'] ?>"><?= e($invoice['firstname'] . ' ' . $invoice['lastname']) ?></a></strong>
                                        <span><?= e($invoice['email']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="cell-two cell-wide" data-label="Factuur"><strong><?= e(Invoice::typeLabel($invoice['type'])) ?></strong><span><?= e(Invoice::number($invoice)) ?></span></td>
                            <td class="invoice-date" data-label="Datum"><?= e($dateLabel($invoice['invoice_date'])) ?></td>
                            <td class="invoice-date<?= $invoice['state'] === 'vervallen' ? ' is-overdue' : '' ?>" data-label="Vervalt"><?= e($dateLabel($invoice['due_date'])) ?></td>
                            <td class="cell-strong" data-label="Bedrag">€ <?= number_format(Invoice::amountIncl($invoice), 2, ',', '.') ?></td>
                            <td data-label="Status"><span class="badge badge-<?= e($invoice['state']) ?>"><?= e(InvoiceAdmin::FILTERS[$invoice['state']]) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['total'] > 0): ?>
            <div class="invoice-foot">
                <span><?= $number($result['offset'] + 1) ?>–<?= $number($result['offset'] + count($result['invoices'])) ?> van <?= $number($result['total']) ?> <?= $result['total'] === 1 ? 'factuur' : 'facturen' ?> · bedragen incl. btw</span>
                <?php if ($result['pages'] > 1): ?>
                    <nav class="pager" aria-label="Pagina's">
                        <?php if ($result['page'] > 1): ?><a href="<?= e($listUrl($result['filter'], $result['page'] - 1)) ?>" aria-label="Vorige pagina">‹</a><?php endif; ?>
                        <?php $previous = 0; ?>
                        <?php foreach ($pageNumbers as $p): ?>
                            <?php if ($p > $previous + 1): ?><span aria-hidden="true">…</span><?php endif; ?>
                            <?php if ($p === $result['page']): ?>
                                <span class="active" aria-current="page"><?= $p ?></span>
                            <?php else: ?>
                                <a href="<?= e($listUrl($result['filter'], $p)) ?>" aria-label="Pagina <?= $p ?>"><?= $p ?></a>
                            <?php endif; ?>
                            <?php $previous = $p; ?>
                        <?php endforeach; ?>
                        <?php if ($result['page'] < $result['pages']): ?><a href="<?= e($listUrl($result['filter'], $result['page'] + 1)) ?>" aria-label="Volgende pagina">›</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel sources">
        <div class="panel-head"><h2>Omzet per bron</h2></div>
        <?php if ($stats['revenue'] > 0): ?>
            <div class="source-bar" aria-hidden="true">
                <?php foreach ($sources as $source): ?>
                    <?php if ($source['amount'] > 0): ?><i class="<?= $source['class'] ?>" style="flex-grow: <?= round($source['amount'] / $stats['revenue'] * 100, 2) ?>"></i><?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <dl>
            <?php foreach ($sources as $source): ?>
                <div>
                    <dt><i class="<?= $source['class'] ?>" aria-hidden="true"></i><?= e($source['label']) ?></dt>
                    <dd><?= e($euro($source['amount'])) ?><?php if ($stats['revenue'] > 0): ?><span><?= e($percent($source['amount'] / $stats['revenue'])) ?></span><?php endif; ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        <p>Btw (21%) wordt apart doorgestort en zit niet in de omzet.</p>
        <?php if ($withoutInvoice > 0): ?>
            <p class="is-warning"><?= $number($withoutInvoice) ?> <?= $withoutInvoice === 1 ? 'abonnement heeft' : 'abonnementen hebben' ?> in <?= $year ?> geen factuur en <?= $withoutInvoice === 1 ? 'telt' : 'tellen' ?> dus niet mee.</p>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
