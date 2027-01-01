<?php
// Inhoud van het zijpaneel "Pechverhelper uitsturen" (Figma D2.3), geladen via ajax/assign-panel.php.
// Verwacht $call (CallAdmin::findOpen()) en $helpers (CallAdmin::availableHelpers()).

use Pechpunt\Call;
use Pechpunt\CallAdmin;
use Pechpunt\CustomerAdmin;

$icon = fn (string $path): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">' . $path . '</svg>';
$number = (int) $call['call_number'];
$price = '€ ' . number_format(Call::EXTRA_PRICE, 0, ',', '.');
?>
<form class="assign-form" id="assign-form">
    <div class="drawer-body">
        <div id="assign-error" class="alert alert-error" role="alert" hidden></div>

        <div class="info-box">
            <div class="info-row">
                <?= $icon('<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>') ?>
                <div><strong><?= e(Call::problemLabel($call['problem_type'])) ?></strong><?php if ($call['description']): ?><span class="call-description"><?= e($call['description']) ?></span><?php endif; ?></div>
            </div>
            <div class="info-row">
                <?= $icon('<circle cx="12" cy="8" r="4"/><path d="M5 21c0-4 3-6 7-6s7 2 7 6"/>') ?>
                <div><strong><?= e($call['firstname'] . ' ' . $call['lastname']) ?> · klant <?= e(CustomerAdmin::number((int) $call['customer_id'])) ?></strong><span><?= $call['phone'] ? e($call['phone']) : 'Geen telefoonnummer' ?></span></div>
            </div>
            <div class="info-row">
                <?= $icon('<path d="M3 13l2-6h14l2 6v5H3zM3 13h18"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>') ?>
                <div><strong><?= e($call['brand'] . ' ' . $call['model'] . ' · ' . $call['plate']) ?></strong><span><?= e(ucfirst(implode(' · ', array_filter([$call['fuel'], $call['year']])))) ?></span></div>
            </div>
            <div class="info-row">
                <?= $icon('<path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>') ?>
                <div><strong><?= e($call['location']) ?></strong><span>Wacht sinds <?= e(CallAdmin::time($call['created_at'], $call['now'])) ?> (<?= e(CallAdmin::duration((int) $call['wait_minutes'])) ?>)</span></div>
            </div>
        </div>

        <?php if ($call['is_extra']): ?>
            <p class="alert alert-warning"><?= $number > 0 ? $number . 'e oproep dit jaar' : 'Extra oproep' ?>: klant betaalt <?= e($price) ?> (bevestigd bij melden).</p>
        <?php endif; ?>

        <div class="panel-head">
            <h2 id="assign-helpers">Beschikbare pechverhelpers</h2>
            <?php if (count($helpers) > 1): ?><span class="muted small">Minst bezet eerst</span><?php endif; ?>
        </div>
        <?php if ($helpers === []): ?>
            <p class="alert alert-info">Er is nu geen pechverhelper beschikbaar. Probeer het straks opnieuw.</p>
        <?php endif; ?>
        <div class="choice-list" role="radiogroup" aria-labelledby="assign-helpers">
            <?php foreach ($helpers as $i => $helper):
                $today = (int) $helper['today'];
                $running = (int) $helper['running'];
                $info = array_filter([
                    $helper['city'],
                    $today . ($today === 1 ? ' oproep' : ' oproepen') . ' vandaag',
                    $running > 0 ? "$running nog lopend" : null,
                ]);
            ?>
                <label class="choice">
                    <span class="avatar avatar-soft" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($helper['firstname'], 0, 1) . mb_substr($helper['lastname'], 0, 1))) ?></span>
                    <div><strong><?= e($helper['firstname'] . ' ' . $helper['lastname']) ?></strong><span><?= e(implode(' · ', $info)) ?></span></div>
                    <input type="radio" name="driver_id" value="<?= (int) $helper['id'] ?>" data-name="<?= e($helper['firstname']) ?>" required<?= $i === 0 ? ' checked' : '' ?>>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="drawer-foot">
        <button class="btn btn-secondary" type="button" data-close>Annuleren</button>
        <button class="btn btn-primary" type="submit" id="assign-submit"<?= $helpers === [] ? ' disabled' : '' ?>><?= $helpers === [] ? 'Uitsturen' : e($helpers[0]['firstname']) . ' uitsturen' ?></button>
    </div>
</form>
