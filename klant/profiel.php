<?php

use Pechpunt\Call;
use Pechpunt\CustomerAdmin;
use Pechpunt\DutchDate;
use Pechpunt\Subscription;
use Pechpunt\Vehicle;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

$subscription = Subscription::findActiveByUser($user->getId());
$vehicles = Vehicle::findByUser($user->getId());
$used = $subscription
    ? Call::countForCustomerBetween($user->getId(), $subscription['start_date'], $subscription['end_date'])
    : 0;
$initials = mb_strtoupper(mb_substr($user->getFirstname(), 0, 1) . mb_substr($user->getLastname(), 0, 1));

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$icon = fn (string $path): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
$chevron = $icon('<path d="m9 18 6-6-6-6"/>');

$pageTitle = 'Profiel';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/profiel.css">
<div class="page profile">
    <header class="profile-head">
        <span class="profile-avatar" aria-hidden="true"><?= e($initials) ?></span>
        <div>
            <h1><?= e($user->getFullName()) ?></h1>
            <span class="muted small"><?= e($user->getEmail() . ' · ' . CustomerAdmin::number($user->getId())) ?></span>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="alert alert-success" role="status"><?= e($flash) ?></div>
    <?php endif; ?>

    <section class="card">
        <div class="profile-title">
            <h2>Jaarabonnement</h2>
            <?php $isActive = $subscription !== null && $subscription['status'] === 'actief'; ?>
            <span class="badge <?= $isActive ? 'badge-afgesloten' : 'badge-geannuleerd' ?>"><?= $isActive ? 'Actief' : ($subscription ? 'Opgezegd' : 'Niet actief') ?></span>
        </div>
        <?php if ($subscription): ?>
            <dl class="facts">
                <div><dt>Loopt van</dt><dd><?= e(DutchDate::short($subscription['start_date'])) ?></dd></div>
                <div><dt>Geldig tot</dt><dd><?= e(DutchDate::short($subscription['end_date'])) ?></dd></div>
                <div><dt>Oproepen gebruikt</dt><dd class="blue"><?= $used ?> / <?= Subscription::INCLUDED_CALLS ?></dd></div>
            </dl>
        <?php endif; ?>
        <a class="profile-link" href="abonnement.php">
            <span class="link-icon"><?= $icon('<path d="M6 4v16M12 4v16M18 4v16M3.5 9h5M9.5 15h5M15.5 8h5"/>') ?></span>
            <span><strong>Abonnement beheren</strong><span class="muted">Prijs, geldigheid, opzeggen</span></span>
            <?= $chevron ?>
        </a>
    </section>

    <section class="card">
        <div class="profile-title">
            <h2>Mijn voertuigen</h2>
            <a href="voertuig-toevoegen.php">+ Toevoegen</a>
        </div>
        <?php foreach ($vehicles as $vehicle): ?>
            <a class="profile-link" href="voertuig-wijzigen.php?id=<?= (int) $vehicle->getId() ?>">
                <span class="link-icon link-icon-grey"><?= $icon('<path d="M3 13l2-6h14l2 6v5H3zM3 13h18"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>') ?></span>
                <span>
                    <strong><?= e($vehicle->getBrand() . ' ' . $vehicle->getModel()) ?></strong>
                    <span class="muted"><?= e(implode(' · ', array_filter([$vehicle->getYear(), ucfirst($vehicle->getFuel() ?? '')]))) ?></span>
                </span>
                <span class="plate"><?= e($vehicle->getPlate()) ?></span>
            </a>
        <?php endforeach; ?>
    </section>

    <section class="card">
        <a class="profile-link" href="gegevens.php">
            <span class="link-icon"><?= $icon('<circle cx="12" cy="8" r="4"/><path d="M5 21c0-4 3-6 7-6s7 2 7 6"/>') ?></span>
            <span><strong>Persoonlijke gegevens</strong></span>
            <?= $chevron ?>
        </a>
        <a class="profile-link is-danger" href="<?= base() ?>logout.php">
            <span class="link-icon"><?= $icon('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>') ?></span>
            <span><strong>Uitloggen</strong></span>
            <?= $chevron ?>
        </a>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
