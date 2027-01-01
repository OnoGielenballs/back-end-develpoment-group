<?php
// Het live gedeelte van admin/oproepen.php: tegels, inkomend en lopend.
// Gebruikt door de pagina zelf en door ajax/live-calls.php. Verwacht $live (CallAdmin::live()).

use Pechpunt\Call;
use Pechpunt\CallAdmin;
use Pechpunt\CustomerAdmin;
use Pechpunt\Subscription;

$waitingCount = count($live['waiting']);
$runningCount = count($live['running']);

$problemIcons = [
    'lege_batterij' => '<rect x="2" y="7" width="18" height="12" rx="2"/><path d="M22 11v4M6 11v4M10 13h4"/>',
    'lekke_band'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 3v6M12 15v6M3 12h6M15 12h6"/>',
    'sleutels'      => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
    'brandstof'     => '<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M2 21h14M4 11h10M14 8l4 3v6a2 2 0 0 0 4 0V9l-3-3"/>',
    'takelen'       => '<path d="M2 6h12v11H2zM14 10h5l3 3v4h-8"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
];
$defaultIcon = '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>';

$cost = function (array $call): string {
    $number = (int) $call['call_number'];
    $label = $number > 0 ? "Oproep $number van " . Subscription::INCLUDED_CALLS . ' · ' : '';
    return $label . ($call['is_extra'] ? '€ ' . number_format(Call::EXTRA_PRICE, 0, ',', '.') . ' extra' : 'inbegrepen');
};
?>
<div class="tiles">
    <div class="tile">
        <span class="tile-icon tile-icon-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        <div><span class="tile-label">Wachten op pechverhelper</span><span class="tile-value"><?= $waitingCount ?></span></div>
    </div>
    <div class="tile">
        <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $problemIcons['takelen'] ?></svg></span>
        <div><span class="tile-label">Lopende oproepen</span><span class="tile-value"><?= $runningCount ?></span></div>
    </div>
    <div class="tile">
        <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/></svg></span>
        <div><span class="tile-label">Beschikbare pechverhelpers</span><span class="tile-value"><?= (int) $live['available'] ?></span></div>
    </div>
    <div class="tile">
        <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        <div><span class="tile-label">Ø wachttijd vandaag</span><span class="tile-value"><?= $live['averageWait'] === null ? '—' : e(CallAdmin::duration($live['averageWait'])) ?></span></div>
    </div>
</div>

<div class="grid-2">
    <section>
        <h2 class="section-title">Inkomend
            <?php if ($waitingCount > 0): ?><span class="badge badge-count"><?= $waitingCount ?> <?= $waitingCount === 1 ? 'wacht' : 'wachten' ?></span><?php endif; ?>
        </h2>
        <?php if ($waitingCount === 0): ?>
            <p class="panel table-empty">Geen wachtende oproepen.</p>
        <?php endif; ?>
        <?php foreach ($live['waiting'] as $i => $call): ?>
            <?php // data-call: js/oproepen.js houdt open details en de focus bij het verversen. ?>
            <article class="call-card<?= $i === 0 ? ' is-first' : '' ?>" data-call="<?= (int) $call['id'] ?>">
                <div class="call-top">
                    <span class="avatar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $problemIcons[$call['problem_type']] ?? $defaultIcon ?></svg></span>
                    <div>
                        <strong><?= e(Call::problemLabel($call['problem_type'])) ?></strong> <span class="badge badge-nieuw">Nieuw</span>
                        <span class="call-meta"><?= e($call['firstname'] . ' ' . $call['lastname']) ?> · <?= e($call['brand'] . ' ' . $call['model']) ?> · <span class="plate"><?= e($call['plate']) ?></span></span>
                    </div>
                    <p class="call-wait"><?= e(CallAdmin::duration((int) $call['wait_minutes'])) ?><span>wachttijd</span></p>
                </div>
                <div class="call-loc">
                    <span><?= e($call['location']) ?></span>
                    <span class="cost <?= $call['is_extra'] ? 'cost-extra' : 'cost-free' ?>"><?= e($cost($call)) ?></span>
                </div>
                <div class="call-actions">
                <details class="call-details">
                    <summary>Details</summary>
                    <dl>
                        <dt>Oproep</dt><dd><?= e(CallAdmin::number($call)) ?>, gemeld om <?= e(CallAdmin::time($call['created_at'], $live['now'])) ?></dd>
                        <dt>Klant</dt><dd><a href="<?= base() ?>admin/klant.php?id=<?= (int) $call['customer_id'] ?>"><?= e($call['firstname'] . ' ' . $call['lastname']) ?></a> (<?= e(CustomerAdmin::number((int) $call['customer_id'])) ?>)</dd>
                        <dt>Telefoon</dt><dd><?= $call['phone'] ? e($call['phone']) : 'niet ingevuld' ?></dd>
                        <dt>Voertuig</dt><dd><?= e(implode(' · ', array_filter([$call['brand'] . ' ' . $call['model'], $call['year'], $call['fuel']]))) ?></dd>
                        <dt>Extra info</dt><dd class="call-description"><?= $call['description'] ? e($call['description']) : 'geen' ?></dd>
                    </dl>
                    <?php if ($call['photo']): ?>
                        <img src="<?= base() ?>uploads/<?= e($call['photo']) ?>" alt="Foto bij de oproep">
                    <?php endif; ?>
                </details>
                <button class="btn btn-primary btn-sm" type="button" data-assign="<?= (int) $call['id'] ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $problemIcons['takelen'] ?></svg> Pechverhelper uitsturen
                </button>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Lopend</h2>
            <span class="muted small"><?= $runningCount ?> <?= $runningCount === 1 ? 'oproep' : 'oproepen' ?></span>
        </div>
        <?php if ($runningCount === 0): ?>
            <p class="muted small">Geen lopende oproepen.</p>
        <?php endif; ?>
        <?php foreach ($live['running'] as $call):
            // Voor 'onderweg' bestaat geen eigen tijdstip: dan het uur van uitsturen tonen.
            $since = $call['status'] === 'ter_plaatse' ? $call['arrived_at'] : $call['assigned_at'];
            $sinceLabel = $call['status'] === 'ter_plaatse' ? 'ter plaatse sinds' : 'uitgestuurd om';
        ?>
            <div class="list-row">
                <div>
                    <strong><?= e(Call::problemLabel($call['problem_type'])) ?> · <?= e($call['firstname'] . ' ' . $call['lastname']) ?></strong>
                    <span><?= $call['driver_id'] ? e($call['driver_firstname'] . ' ' . $call['driver_lastname']) : 'Geen pechverhelper' ?><?= $since ? ' · ' . $sinceLabel . ' ' . e(CallAdmin::time($since, $live['now'])) : '' ?></span>
                </div>
                <div class="right"><span class="badge badge-<?= e($call['status']) ?>"><?= e(Call::statusLabel($call['status'])) ?></span></div>
            </div>
        <?php endforeach; ?>
    </section>
</div>
