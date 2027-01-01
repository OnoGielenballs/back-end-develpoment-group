<?php

use Pechpunt\Call;
use Pechpunt\Photo;
use Pechpunt\Subscription;
use Pechpunt\Vehicle;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

// Al een lopende oproep of geen actief abonnement? Dan kan je niet opnieuw melden.
$subscription = Subscription::findActiveByUser($user->getId());
if ($subscription === null || Call::findOpenForCustomer($user->getId()) !== null) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$vehicles = Vehicle::findByUser($user->getId());

// Kost van deze oproep (Figma K07): inbegrepen tot en met de 3e, daarna € 80.
$included = Subscription::INCLUDED_CALLS;
$used = Call::countForCustomerBetween($user->getId(), $subscription['start_date'], $subscription['end_date']);
$callNumber = $used + 1;
$isExtra = $callNumber > $included;
$leftAfter = max(0, $included - $callNumber);
$validUntil = date('j/n/Y', strtotime($subscription['end_date']));
$extraUsed = max(0, $used - $included); // eerdere extra oproepen dit abonnementsjaar

$icons = [
    'lege_batterij' => '<rect x="2" y="7" width="18" height="10" rx="2"/><path d="M22 11v2"/><path d="M6 12h4"/>',
    'lekke_band'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/>',
    'sleutels'      => '<circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 8.2-8.2"/><path d="m16 7 3 3"/>',
    'brandstof'     => '<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M3 21h12"/><path d="M14 10h2a2 2 0 0 1 2 2v4a1.5 1.5 0 0 0 3 0V8l-3-3"/><path d="M7 7h4"/>',
    'motorpech'     => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
    'takelen'       => '<path d="M3 16V8h11v8"/><path d="M14 11h4l3 3v2h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
];

$pageTitle = 'Pechverhelper oproepen';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/pech-melden.css">
<form class="page wizard" id="call-form" data-url="<?= base() ?>ajax/create-call.php" data-extra="<?= $isExtra ? '1' : '0' ?>" novalidate>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="accept_extra" value="0">

    <header class="wizard-head">
        <a class="icon-btn" href="index.php" data-back aria-label="Terug">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <strong>Pechverhelper oproepen</strong>
        <span class="muted small"><span data-step-number>1</span>/3</span>
    </header>
    <div class="steps-bar" aria-hidden="true"><span class="is-done"></span><span></span><span></span></div>

    <div class="alert alert-error" data-error hidden></div>

    <!-- Stap 1 · Wat is er aan de hand? (K05) -->
    <section class="step" data-step="1">
        <h1>Wat is er aan de hand?</h1>
        <p class="muted">Kies wat het best past. Zo neemt de pechverhelper het juiste materiaal mee.</p>
        <div class="problem-grid">
            <?php foreach (Call::PROBLEMS as $code => [$title, $hint]): ?>
                <label class="tile">
                    <input type="radio" name="problem_type" value="<?= e($code) ?>" data-label="<?= e($title) ?>">
                    <span class="tile-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icons[$code] ?></svg></span>
                    <strong><?= e($title) ?></strong>
                    <span class="muted small"><?= e($hint) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="info-box">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <span>Op de snelweg? Trek je fluovestje aan, zet de gevarendriehoek en wacht achter de vangrail.</span>
        </div>
    </section>

    <!-- Stap 2 · Waar sta je? (K06) -->
    <section class="step" data-step="2" hidden>
        <h1>Waar sta je?</h1>
        <div class="location-card">
            <div class="map" aria-hidden="true"><span class="map-pin"></span></div>
            <label class="location-input">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <input type="text" name="location" maxlength="255" placeholder="Straat, nummer en gemeente" autocomplete="street-address">
            </label>
            <button type="button" class="link-btn" data-gps>Gebruik mijn locatie</button>
            <span class="muted small" data-gps-status></span>
        </div>

        <h2>Welk voertuig?</h2>
        <?php foreach ($vehicles as $i => $vehicle): ?>
            <label class="vehicle-option">
                <input type="radio" name="vehicle_id" value="<?= $vehicle->getId() ?>" <?= $i === 0 ? 'checked' : '' ?>
                       data-label="<?= e($vehicle->getBrand() . ' ' . $vehicle->getModel() . ' · ' . $vehicle->getPlate()) ?>">
                <span>
                    <strong><?= e($vehicle->getBrand() . ' ' . $vehicle->getModel()) ?></strong>
                    <span class="muted small"><?= e(trim(ucfirst($vehicle->getFuel() ?? '') . ($vehicle->getYear() ? ' · ' . $vehicle->getYear() : ''), ' ·')) ?></span>
                </span>
                <span class="plate"><?= e($vehicle->getPlate()) ?></span>
            </label>
        <?php endforeach; ?>

        <label class="field"><span>Extra info <span class="muted">(optioneel)</span></span>
            <textarea name="description" rows="3" maxlength="1000" placeholder="Bv. sta op de pechstrook na afrit 14."></textarea>
        </label>

        <!-- Optionele foto (issue #27) -->
        <div class="photo-field" data-photo data-max="<?= Photo::MAX_BYTES ?>">
            <label class="photo-pick">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><circle cx="12" cy="13.5" r="3.5"/></svg>
                <span><strong>Foto toevoegen</strong> <span class="muted small">(optioneel, max. 8 MB)</span></span>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            </label>
            <div class="photo-preview" data-photo-preview hidden>
                <img alt="Je gekozen foto">
                <span class="small" data-photo-name></span>
                <button type="button" class="link-btn" data-photo-remove>Verwijder</button>
            </div>
            <p class="photo-error small" data-photo-error role="alert" hidden></p>
        </div>
    </section>

    <!-- Stap 3 · Klopt alles? (K07) -->
    <section class="step" data-step="3" hidden>
        <h1>Klopt alles?</h1>
        <div class="card summary">
            <div class="summary-row">
                <span class="muted small">Probleem</span><strong data-summary="problem_type"></strong>
                <button type="button" class="link-btn" data-goto="1">Wijzig</button>
            </div>
            <div class="summary-row">
                <span class="muted small">Locatie</span><strong data-summary="location"></strong>
                <button type="button" class="link-btn" data-goto="2">Wijzig</button>
            </div>
            <div class="summary-row">
                <span class="muted small">Voertuig</span><strong data-summary="vehicle_id"></strong>
                <button type="button" class="link-btn" data-goto="2">Wijzig</button>
            </div>
            <div class="summary-row">
                <span class="muted small">Foto</span><strong data-summary="photo"></strong>
                <button type="button" class="link-btn" data-goto="2">Wijzig</button>
            </div>
            <div class="summary-row">
                <span class="muted small">Bereikbaar op</span><strong><?= e($user->getPhone() ?? '–') ?></strong>
            </div>
        </div>

        <div class="cost-card <?= $isExtra ? 'is-extra' : '' ?>">
            <div class="row-between">
                <span class="cost-label">Kost van deze oproep</span>
                <span class="pill"><?= $isExtra ? 'Oproep ' . $callNumber . ' · extra' : 'Oproep ' . $callNumber . ' van ' . $included ?></span>
            </div>
            <strong class="cost-amount">€ <?= $isExtra ? number_format(Call::EXTRA_PRICE, 2, ',', '.') : '0,00' ?></strong>
            <div class="segments" aria-hidden="true">
                <?php for ($i = 1; $i <= $included; $i++): ?>
                    <span class="<?= $i <= $callNumber ? 'is-used' : '' ?>"></span>
                <?php endfor; ?>
            </div>
            <p class="small">
                <?php if ($isExtra): ?>
                    Je <?= $included ?> inbegrepen oproepen zijn op. Deze oproep kost € 80,00 incl. btw en komt op je volgende factuur.
                <?php elseif ($leftAfter > 0): ?>
                    Inbegrepen in je jaarabonnement. Hierna heb je nog <?= $leftAfter ?> gratis <?= $leftAfter === 1 ? 'oproep' : 'oproepen' ?> tot <?= e($validUntil) ?>.
                <?php else: ?>
                    Inbegrepen in je jaarabonnement. Dit is je laatste gratis oproep tot <?= e($validUntil) ?>.
                <?php endif; ?>
            </p>
        </div>
    </section>

    <footer class="wizard-foot">
        <button type="button" class="btn btn-primary" data-next>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            Volgende
        </button>
        <button type="submit" class="btn btn-primary" data-submit hidden>Bevestig oproep</button>
    </footer>

    <!-- Pop-up bij de 4e of latere oproep (Figma M1.5) -->
    <dialog class="sheet" data-extra-dialog aria-labelledby="extra-title">
        <span class="sheet-handle" aria-hidden="true"></span>
        <span class="sheet-icon" aria-hidden="true">€</span>
        <h2 id="extra-title">Je <?= $included ?> gratis oproepen zijn op</h2>
        <p class="muted">Je abonnement dekt <?= $included ?> oproepen per jaar. Deze extra oproep kost € <?= number_format(Call::EXTRA_PRICE, 0, ',', '.') ?> (incl. btw) en komt op je volgende factuur.</p>
        <div class="sheet-rows">
            <div class="row-between"><span>Gebruikt in <?= date('Y') ?></span><strong><?= $included ?> / <?= $included ?></strong></div>
            <?php if ($extraUsed > 0): ?>
                <div class="row-between"><span>Eerdere extra oproepen</span><strong><?= $extraUsed ?></strong></div>
            <?php endif; ?>
            <div class="row-between"><span>Extra oproep</span><strong class="sheet-price">€ <?= number_format(Call::EXTRA_PRICE, 2, ',', '.') ?></strong></div>
        </div>
        <button type="button" class="btn btn-primary" data-extra-accept>Akkoord, roep hulp in</button>
        <button type="button" class="btn btn-ghost" data-extra-cancel>Annuleren</button>
    </dialog>
</form>
<script src="<?= base() ?>js/pech-melden.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
