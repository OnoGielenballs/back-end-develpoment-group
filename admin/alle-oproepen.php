<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireRole('admin');

$query = $_GET['q'] ?? '';
$filter = $_GET['status'] ?? 'alle';
$month = $_GET['maand'] ?? '';
$query = is_string($query) && mb_check_encoding($query, 'UTF-8') ? $query : '';
$filter = is_string($filter) ? $filter : 'alle';
$month = is_string($month) ? $month : '';

$result = CallAdmin::search($query, $filter, $month, (int) ($_GET['page'] ?? 1));
$year = CallAdmin::closedThisYear();

$number = fn ($value): string => number_format((int) $value, 0, ',', '.');

// Link naar deze lijst met behoud van zoekterm en maand; een ander filter begint terug op pagina 1.
$listUrl = fn (string $filter, int $page = 1): string => 'alle-oproepen.php?' . http_build_query(array_filter([
    'q'      => $result['query'],
    'status' => $filter === 'alle' ? '' : $filter,
    'maand'  => $result['month'],
    'page'   => $page > 1 ? $page : '',
], fn ($value) => $value !== ''));

$months = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
$monthLabel = fn (string $value): string => ucfirst($months[(int) substr($value, 5, 2) - 1]) . ' ' . substr($value, 0, 4);

// 'vandaag', '1 dec' of '1 dec 2025' (jaartal enkel als het niet dit jaar is).
$dateLabel = function (string $date, string $now) use ($months): string {
    if (substr($date, 0, 10) === substr($now, 0, 10)) {
        return 'vandaag';
    }
    $time = strtotime($date);
    $label = date('j', $time) . ' ' . $months[(int) date('n', $time) - 1];
    return substr($date, 0, 4) === substr($now, 0, 4) ? $label : $label . ' ' . date('Y', $time);
};

// Kost voor de klant: [css-klasse, tekst].
$cost = function (array $call): array {
    if ($call['status'] === 'geannuleerd') {
        return ['cost-none', 'Telt niet'];
    }
    $nr = (int) $call['call_number'];
    if ($call['is_extra']) {
        return ['cost-extra', ($nr > 0 ? "Oproep $nr" : 'Extra') . ' · € ' . number_format(Call::EXTRA_PRICE, 0, ',', '.')];
    }
    return ['cost-free', ($nr > 0 ? $nr . '/' . Subscription::INCLUDED_CALLS . ' · ' : '') . '€ 0'];
};

// Badge zoals in Figma: 'Wacht' en 'Afgerond' in plaats van de statusnaam uit de database.
$badges = ['nieuw' => ['wacht', 'Wacht'], 'afgesloten' => ['afgerond', 'Afgerond']];

// Paginanummers: eerste, laatste en die rond de huidige.
$pageNumbers = array_filter(
    range(1, $result['pages']),
    fn (int $p) => $p === 1 || $p === $result['pages'] || abs($p - $result['page']) <= 1
);

$pageTitle = 'Alle oproepen';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/alle-oproepen.css">

<div class="admin-head">
    <div>
        <h1>Alle oproepen</h1>
        <p><?= (int) $year['year'] ?> · <?= $number($year['closed']) ?> afgehandeld</p>
    </div>
    <div class="admin-actions">
        <form class="search" id="call-search" action="alle-oproepen.php" method="get" role="search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" value="<?= e($result['query']) ?>" maxlength="100" placeholder="Zoek klant, oproep, nummerplaat…" aria-label="Zoek op klant, oproepnummer, nummerplaat, locatie of pechverhelper">
            <?php if ($result['filter'] !== 'alle'): ?><input type="hidden" name="status" value="<?= e($result['filter']) ?>"><?php endif; ?>
        </form>
        <a class="btn btn-secondary btn-sm" href="oproepen.php">Live oproepen</a>
    </div>
</div>

<div class="filters">
    <nav class="pills" aria-label="Filter op status">
        <?php foreach (CallAdmin::FILTERS as $code => [$label]): ?>
            <a class="pill<?= $code === $result['filter'] ? ' active' : '' ?>" href="<?= e($listUrl($code)) ?>"<?= $code === $result['filter'] ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span><?= $number($result['counts'][$code]) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <div class="call-filter">
        <?php // Hoort bij het zoekformulier hierboven, zodat zoekterm en maand samen verstuurd worden. ?>
        <select name="maand" form="call-search" aria-label="Maand">
            <option value="">Alle maanden</option>
            <?php foreach ($result['months'] as $value): ?>
                <option value="<?= e($value) ?>"<?= $value === $result['month'] ? ' selected' : '' ?>><?= e($monthLabel($value)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit" form="call-search">Filteren</button>
        <?php if ($result['query'] !== '' || $result['month'] !== '' || $result['filter'] !== 'alle'): ?>
            <a class="btn btn-ghost btn-sm" href="alle-oproepen.php">Wissen</a>
        <?php endif; ?>
    </div>
</div>

<div class="table-wrap">
    <table class="table call-table">
        <thead>
            <tr><th>Oproep</th><th>Klant</th><th>Probleem &amp; locatie</th><th>Pechverhelper</th><th>Status</th><th>Kost klant</th><th>Datum</th></tr>
        </thead>
        <tbody>
            <?php if ($result['calls'] === []): ?>
                <tr><td class="table-empty" colspan="7">Geen oproepen gevonden.</td></tr>
            <?php endif; ?>
            <?php foreach ($result['calls'] as $call):
                [$badge, $status] = $badges[$call['status']] ?? [$call['status'], Call::statusLabel($call['status'])];
                [$costClass, $costText] = $cost($call);
            ?>
                <tr>
                    <td class="cell-strong"><?= e(CallAdmin::number($call)) ?></td>
                    <td><a href="klant.php?id=<?= (int) $call['customer_id'] ?>"><?= e($call['firstname'] . ' ' . $call['lastname']) ?></a></td>
                    <td class="cell-two call-problem"><strong><?= e(Call::problemLabel($call['problem_type'])) ?></strong><span><?= e($call['location']) ?></span></td>
                    <td><?= $call['driver_id'] ? e($call['driver_firstname'] . ' ' . $call['driver_lastname']) : '—' ?></td>
                    <td><span class="badge badge-<?= e($badge) ?>"><?= e($status) ?></span></td>
                    <td class="cost <?= $costClass ?>"><?= e($costText) ?></td>
                    <td class="call-date"><?= e($dateLabel($call['created_at'], $call['now'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($result['total'] > 0): ?>
    <div class="call-foot">
        <span><?= $number($result['offset'] + 1) ?>–<?= $number($result['offset'] + count($result['calls'])) ?> van <?= $number($result['total']) ?> <?= $result['total'] === 1 ? 'oproep' : 'oproepen' ?></span>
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
<?php include __DIR__ . '/../includes/footer.php'; ?>
