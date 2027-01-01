<?php
// Het live gedeelte van klant/hulp-onderweg.php (Figma M1.6 en M1.7).
// Gebruikt door de pagina zelf en door ajax/call-status.php. Verwacht $call (CallTracking::findForCustomer()).

use Pechpunt\Call;
use Pechpunt\CallAdmin;
use Pechpunt\CallTracking;
use Pechpunt\Subscription;

$driverName = trim(($call['driver_firstname'] ?? '') . ' ' . ($call['driver_lastname'] ?? ''));
$callNumber = (int) $call['call_number'];
$included = Subscription::INCLUDED_CALLS;
?>
<?php if ($call['status'] === 'afgesloten'): ?>
    <section class="track-done">
        <span class="done-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span>
        <h1><?= e(CallTracking::headline($call)) ?></h1>
        <p class="muted">
            <?php if ($call['resolution'] === 'hersteld' && $driverName !== ''): ?><?= e($call['driver_firstname']) ?> heeft je pech verholpen.<br><?php endif; ?>
            Dossier <?= e(CallAdmin::number($call)) ?> is afgesloten.
        </p>
        <dl class="track-facts">
            <div><dt>Oplossing</dt><dd><?= e(CallTracking::resolutionLabel($call)) ?></dd></div>
            <?php if ($driverName !== ''): ?>
                <div><dt>Pechverhelper</dt><dd><?= e($driverName) ?></dd></div>
            <?php endif; ?>
            <?php if ($call['arrived_at'] && $call['closed_at']): ?>
                <div><dt>Ter plaatse</dt><dd><?= e(date('H:i', strtotime($call['arrived_at'])) . ' – ' . date('H:i', strtotime($call['closed_at']))) ?></dd></div>
            <?php endif; ?>
            <div><dt>Te betalen</dt><dd class="<?= $call['is_extra'] ? 'is-extra' : 'is-free' ?>">€ <?= number_format(CallTracking::price($call), 2, ',', '.') ?></dd></div>
        </dl>
        <p class="muted small">
            <?php if ($call['is_extra']): ?>
                Extra oproep. De factuur staat bij <a href="facturen.php">Facturen</a>.
            <?php elseif ($callNumber > 0): ?>
                Oproep <?= $callNumber ?> van <?= $included ?> · inbegrepen in je abonnement
            <?php else: ?>
                Inbegrepen in je abonnement
            <?php endif; ?>
        </p>
        <a class="btn btn-primary btn-block" href="index.php">Terug naar home</a>
    </section>
<?php elseif ($call['status'] === 'geannuleerd'): ?>
    <section class="card track-card">
        <span class="badge badge-geannuleerd">Geannuleerd</span>
        <h1><?= e(CallTracking::headline($call)) ?></h1>
        <p class="muted">Deze oproep telt niet mee voor je gratis oproepen.</p>
        <a class="btn btn-primary btn-block" href="index.php">Terug naar home</a>
    </section>
<?php else: ?>
    <section class="card track-card">
        <span class="badge badge-<?= e($call['status']) ?>"><?= e(Call::statusLabel($call['status'])) ?></span>
        <h1><?= e(CallTracking::headline($call)) ?></h1>
        <p class="muted small"><?= e(Call::problemLabel($call['problem_type'])) ?> · <?= e($call['location']) ?></p>

        <?php if ($driverName !== ''): ?>
            <div class="driver">
                <span class="driver-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($call['driver_firstname'], 0, 1) . mb_substr($call['driver_lastname'], 0, 1))) ?></span>
                <div>
                    <strong><?= e($driverName) ?></strong>
                    <span class="muted small"><?= $call['truck_plate'] ? 'Takelwagen · ' . e($call['truck_plate']) : 'Je pechverhelper' ?></span>
                </div>
                <?php if ($call['driver_phone']): ?>
                    <a class="driver-call" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $call['driver_phone'])) ?>" aria-label="Bel <?= e($driverName) ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <ol class="timeline">
            <?php foreach (CallTracking::steps($call) as $step): ?>
                <li class="is-<?= e($step['state']) ?>"<?= $step['state'] === 'current' ? ' aria-current="step"' : '' ?>>
                    <span class="dot"><?php if ($step['state'] === 'done'): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg><?php endif; ?></span>
                    <span><?= e($step['label']) ?></span>
                    <time><?= e($step['time'] ?? ($step['state'] === 'todo' ? '—' : '')) ?></time>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>
