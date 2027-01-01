<?php

use Pechpunt\Call;
use Pechpunt\Subscription;
use Pechpunt\Vehicle;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

$subscription = Subscription::findActiveByUser($user->getId());
$openCall = Call::findOpenForCustomer($user->getId());
$vehicles = Vehicle::findByUser($user->getId());

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Teller "x van 3 gebruikt": oproepen binnen het lopende abonnementsjaar.
$included = Subscription::INCLUDED_CALLS;
$used = $subscription
    ? Call::countForCustomerBetween($user->getId(), $subscription['start_date'], $subscription['end_date'])
    : 0;
$left = max(0, $included - $used);

// Begroeting volgens het uur van de dag.
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Goeiemorgen' : ($hour < 18 ? 'Goeiemiddag' : 'Goeienavond');
$initials = strtoupper(mb_substr($user->getFirstname(), 0, 1) . mb_substr($user->getLastname(), 0, 1));

/** Datum in het Nederlands, bv. "1 december 2027". */
function dutchDate(string $date): string
{
    $months = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli',
        'augustus', 'september', 'oktober', 'november', 'december'];
    $time = strtotime($date);
    return date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] . ' ' . date('Y', $time);
}

$pageTitle = 'Home';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/klant.css">
<div class="page klant-home">
    <header class="home-head">
        <span class="avatar"><?= e($initials) ?></span>
        <div>
            <span class="muted small"><?= $greeting ?>,</span>
            <strong><?= e($user->getFirstname()) ?></strong>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="alert alert-success" role="status"><?= e($flash) ?></div>
    <?php endif; ?>

    <?php if ($openCall): ?>
        <section class="card open-call">
            <div class="row-between">
                <h2>Je lopende oproep</h2>
                <span class="badge badge-<?= e($openCall['status']) ?>"><?= e(Call::statusLabel($openCall['status'])) ?></span>
            </div>
            <p>
                <span class="plate"><?= e($openCall['plate']) ?></span>
                <?= e($openCall['brand'] . ' ' . $openCall['model']) ?> · <?= e($openCall['location']) ?>
            </p>
            <p class="muted small">Gemeld op <?= e(date('d/m/Y \o\m H:i', strtotime($openCall['created_at']))) ?></p>
            <?php if ($openCall['photo']): ?>
                <img class="call-photo" src="<?= base() ?>uploads/<?= e($openCall['photo']) ?>" alt="Foto bij je oproep">
            <?php endif; ?>
            <a class="btn btn-primary btn-block" href="hulp-onderweg.php">Volg je hulp live</a>
        </section>
    <?php else: ?>
        <section class="hero">
            <span class="hero-label">24/7 pechverhelping</span>
            <h1>In panne?</h1>
            <p>Roep in 3 stappen een pechverhelper op. Je ziet live wanneer hij aankomt.</p>
            <a class="btn btn-hero" href="pech-melden.php">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                Pechverhelper oproepen
            </a>
        </section>
    <?php endif; ?>

    <section class="card subscription">
        <div class="row-between">
            <h2>Jaarabonnement <?= $subscription ? 'actief' : 'niet actief' ?></h2>
            <?php if ($subscription): ?>
                <span class="badge badge-afgesloten">Actief</span>
            <?php endif; ?>
        </div>
        <?php if ($subscription): ?>
            <p class="muted small">Geldig tot <?= e(dutchDate($subscription['end_date'])) ?></p>
        <?php endif; ?>

        <div class="row-between counter-row">
            <span>Oproepen inbegrepen</span>
            <strong><?= min($used, $included) ?> van <?= $included ?> gebruikt<?= $used > $included ? ' + ' . ($used - $included) . ' extra' : '' ?></strong>
        </div>
        <div class="segments" role="progressbar" aria-valuemin="0" aria-valuemax="<?= $included ?>" aria-valuenow="<?= min($used, $included) ?>">
            <?php for ($i = 1; $i <= $included; $i++): ?>
                <span class="<?= $i <= $used ? 'is-used' : '' ?>"></span>
            <?php endfor; ?>
        </div>
        <p class="muted small">
            <?php if ($left > 0): ?>
                Nog <?= $left ?> gratis <?= $left === 1 ? 'oproep' : 'oproepen' ?>. Daarna € 80 per oproep.
            <?php else: ?>
                Je gratis oproepen zijn op. Elke extra oproep kost € 80.
            <?php endif; ?>
        </p>
    </section>

    <!-- Mijn voertuigen (Figma M1.10) -->
    <section class="card vehicles">
        <div class="row-between">
            <h2>Mijn voertuigen</h2>
            <a class="vehicles-add" href="voertuig-toevoegen.php">+ Toevoegen</a>
        </div>
        <?php foreach ($vehicles as $vehicle): ?>
            <a class="row-between vehicle-row" href="voertuig-wijzigen.php?id=<?= $vehicle->getId() ?>">
                <span>
                    <strong><?= e($vehicle->getBrand() . ' ' . $vehicle->getModel()) ?></strong>
                    <span class="muted small"><?= e(implode(' · ', array_filter([$vehicle->getYear(), ucfirst($vehicle->getFuel() ?? '')]))) ?></span>
                </span>
                <span class="plate"><?= e($vehicle->getPlate()) ?></span>
            </a>
        <?php endforeach; ?>
    </section>

    <a class="card row-between invoices-link" href="facturen.php">
        <strong>Mijn facturen</strong>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
    </a>

    <div class="alert alert-error emergency">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
        <span>Gewonden of gevaarlijke situatie? Bel eerst <a href="tel:112">112</a>.</span>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
