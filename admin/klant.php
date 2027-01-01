<?php

use Pechpunt\Subscription;
use Pechpunt\User;
use Pechpunt\Vehicle;

require_once __DIR__ . '/../includes/bootstrap.php';
requireRole('admin');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$customer = User::findById((int) ($_GET['id'] ?? 0));
if ($customer === null || $customer->getRole() !== 'klant') {
    http_response_code(404);
    exit('Klant niet gevonden.');
}

$subscription = Subscription::findLatestByUser($customer->getId());
$isActive = Subscription::hasActive($customer->getId());
$vehicles = Vehicle::findByUser($customer->getId());

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle = $customer->getFullName();
include __DIR__ . '/../includes/header.php';
?>
<div class="page">
    <p><a href="index.php">← Terug naar dashboard</a></p>
    <h1><?= e($customer->getFullName()) ?></h1>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= e($flash) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Jaarabonnement</h2>
        <p>
            Status:
            <?php if ($isActive): ?>
                <span class="badge badge-afgesloten" data-status-for="<?= $customer->getId() ?>">
                    actief tot <?= e(date('d/m/Y', strtotime($subscription['end_date']))) ?>
                </span>
            <?php else: ?>
                <span class="badge badge-nieuw" data-status-for="<?= $customer->getId() ?>">
                    <?= e(str_replace('_', ' ', $subscription['status'] ?? 'geen abonnement')) ?>
                </span>
            <?php endif; ?>
        </p>
        <p class="muted small">€ <?= number_format(Subscription::PRICE_EXCL, 2, ',', '.') ?> excl. btw · <?= Subscription::INCLUDED_CALLS ?> oproepen per jaar inbegrepen</p>

        <div data-feedback-for="<?= $customer->getId() ?>"></div>

        <?php if (!$isActive && $subscription !== null): ?>
            <button type="button" class="btn btn-primary"
                    data-activate-customer="<?= $customer->getId() ?>"
                    data-csrf="<?= e($_SESSION['csrf']) ?>"
                    data-url="<?= base() ?>ajax/activate-customer.php">
                Activeren
            </button>
            <p class="muted small">Activeer pas als de betaling binnen is. Het abonnement loopt dan één jaar vanaf vandaag.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Gegevens</h2>
        <p><?= e($customer->getEmail()) ?><br>
            <?= e($customer->getPhone() ?? '') ?><br>
            <?= e($customer->getAddress()) ?></p>
    </div>

    <div class="card">
        <h2>Voertuigen</h2>
        <?php if ($vehicles === []): ?>
            <p class="muted">Nog geen voertuigen.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($vehicles as $vehicle): ?>
                    <li>
                        <span class="plate"><?= e($vehicle->getPlate()) ?></span>
                        <?= e($vehicle->getBrand() . ' ' . $vehicle->getModel()) ?>
                        <?= $vehicle->getYear() ? '(' . $vehicle->getYear() . ')' : '' ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
<script src="<?= base() ?>js/activate-customer.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
