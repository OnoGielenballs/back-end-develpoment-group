<?php

use Pechpunt\Call;
use Pechpunt\CallTracking;
use Pechpunt\DutchDate;
use Pechpunt\Subscription;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

$filter = $_GET['toon'] ?? 'alle';
if (!is_string($filter) || !isset(CallTracking::FILTERS[$filter])) {
    $filter = 'alle';
}
$calls = CallTracking::historyForCustomer($user->getId(), $filter);

// Teller van het lopende abonnementsjaar.
$subscription = Subscription::findActiveByUser($user->getId());
$included = Subscription::INCLUDED_CALLS;
$used = $subscription
    ? Call::countForCustomerBetween($user->getId(), $subscription['start_date'], $subscription['end_date'])
    : 0;
$left = max(0, $included - $used);
$extra = max(0, $used - $included);

// Zelfde iconen als bij pech melden (Figma M1.2).
$icons = [
    'lege_batterij' => '<rect x="2" y="7" width="18" height="10" rx="2"/><path d="M22 11v2"/><path d="M6 12h4"/>',
    'lekke_band'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/>',
    'sleutels'      => '<circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 8.2-8.2"/><path d="m16 7 3 3"/>',
    'brandstof'     => '<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M3 21h12"/><path d="M14 10h2a2 2 0 0 1 2 2v4a1.5 1.5 0 0 0 3 0V8l-3-3"/><path d="M7 7h4"/>',
    'takelen'       => '<path d="M3 16V8h11v8"/><path d="M14 11h4l3 3v2h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
];
$defaultIcon = '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>';

$pageTitle = 'Mijn oproepen';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/mijn-oproepen.css">
<div class="page my-calls">
    <h1>Mijn oproepen</h1>

    <?php if ($subscription): ?>
        <section class="calls-counter">
            <div>
                <span class="counter-year">Abonnementsjaar <?= e(date('Y', strtotime($subscription['start_date'])) . '–' . date('Y', strtotime($subscription['end_date']))) ?></span>
                <strong><?= min($used, $included) ?> van <?= $included ?> gebruikt<?= $extra > 0 ? ' + ' . $extra . ' extra' : '' ?></strong>
                <span><?= $left > 0 ? 'Nog ' . $left . ' gratis · daarna € 80 per oproep' : 'Elke extra oproep kost € 80' ?></span>
            </div>
            <div class="counter-bars" aria-hidden="true">
                <?php for ($i = 1; $i <= $included; $i++): ?><i<?= $i <= $used ? ' class="on"' : '' ?>></i><?php endfor; ?>
            </div>
        </section>
    <?php endif; ?>

    <nav class="calls-filter" aria-label="Filter oproepen">
        <?php foreach (CallTracking::FILTERS as $code => [$label]): ?>
            <a href="oproepen.php?toon=<?= e($code) ?>"<?= $code === $filter ? ' class="active" aria-current="true"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($calls === []): ?>
        <p class="card muted center"><?= $filter === 'lopend' ? 'Je hebt geen lopende oproep.' : 'Nog geen oproepen.' ?></p>
    <?php else: ?>
        <ul class="card calls-list">
            <?php foreach ($calls as $call): [$cost, $costClass] = CallTracking::costLabel($call); ?>
                <li>
                    <a href="hulp-onderweg.php?id=<?= (int) $call['id'] ?>">
                        <span class="call-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icons[$call['problem_type']] ?? $defaultIcon ?></svg></span>
                        <span class="call-info">
                            <strong><?= e(Call::problemLabel($call['problem_type'])) ?></strong>
                            <span class="muted"><?= e(DutchDate::recent($call['created_at']) . ' · ' . $call['location']) ?></span>
                        </span>
                        <span class="call-state">
                            <span class="badge badge-<?= e($call['status']) ?>"><?= e($call['status'] === 'afgesloten' ? 'Afgerond' : Call::statusLabel($call['status'])) ?></span>
                            <span class="call-cost <?= e($costClass) ?>"><?= e($cost) ?></span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
