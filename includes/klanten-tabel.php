<?php
// Filterpillen + tabel + paginering van de klantenlijst (Figma D3.1).
// Gebruikt door admin/klanten.php en ajax/search-customers.php, zodat de HTML maar één keer bestaat.
// Verwacht $result = CustomerAdmin::search(...). De links zijn relatief aan admin/.

use Pechpunt\CustomerAdmin;
use Pechpunt\Subscription;

$listUrl = fn (string $status, int $page = 1): string => 'klanten.php?' . http_build_query(array_filter([
    'q'      => $result['query'],
    'status' => $status === 'alle' ? '' : $status,
    'page'   => $page > 1 ? $page : '',
], fn ($value) => $value !== ''));
$months = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
?>
<div class="filters">
    <nav class="pills" aria-label="Filter op abonnement">
        <?php foreach (CustomerAdmin::STATUSES as $code => $label): ?>
            <a class="pill<?= $code === $result['status'] ? ' active' : '' ?>" href="<?= e($listUrl($code)) ?>"
               data-list-link="status-<?= e($code) ?>"<?= $code === $result['status'] ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span><?= number_format($result['counts'][$code], 0, ',', '.') ?></span></a>
        <?php endforeach; ?>
    </nav>
</div>
<div class="table-wrap">
    <table class="table table-cards">
        <thead>
            <tr>
                <th>Klant</th><th>Klantnr.</th><th>Voertuig</th><th>Abonnement</th><th>Geldig tot</th><th>Oproepen</th><th>Openstaand</th>
                <th><span class="visually-hidden">Acties</span></th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result['customers'] === []): ?>
                <tr><td class="table-empty" colspan="8">Geen klanten gevonden.</td></tr>
            <?php endif; ?>
            <?php foreach ($result['customers'] as $customer):
                $name = $customer['firstname'] . ' ' . $customer['lastname'];
                $initials = mb_strtoupper(mb_substr($customer['firstname'], 0, 1) . mb_substr($customer['lastname'], 0, 1));
                $used = (int) $customer['used'];
                $endDate = $customer['end_date'] !== null ? strtotime($customer['end_date']) : null;
            ?>
                <tr>
                    <td class="cell-wide">
                        <div class="cell-person">
                            <span class="avatar avatar-soft" aria-hidden="true"><?= e($initials) ?></span>
                            <div class="cell-two">
                                <strong><a href="klant.php?id=<?= (int) $customer['id'] ?>"><?= e($name) ?></a></strong>
                                <span><?= e($customer['email']) ?></span>
                            </div>
                        </div>
                    </td>
                    <td class="customer-number" data-label="Klantnr."><?= e(CustomerAdmin::number((int) $customer['id'])) ?></td>
                    <td data-label="Voertuig">
                        <?php foreach ($customer['vehicles'] as $vehicle): ?>
                            <div class="customer-vehicle"><?= e($vehicle['brand'] . ' ' . $vehicle['model']) ?> <span class="plate"><?= e($vehicle['plate']) ?></span></div>
                        <?php endforeach; ?>
                        <?= $customer['vehicles'] === [] ? '—' : '' ?>
                    </td>
                    <td data-label="Abonnement"><span class="badge badge-<?= e($customer['sub_status']) ?>"><?= e(CustomerAdmin::STATUSES[$customer['sub_status']]) ?></span></td>
                    <td class="customer-date" data-label="Geldig tot"><?= $endDate !== null ? e(date('j', $endDate) . ' ' . $months[(int) date('n', $endDate) - 1] . ' ' . date('Y', $endDate)) : '—' ?></td>
                    <td data-label="Oproepen">
                        <span class="uses<?= $used > Subscription::INCLUDED_CALLS ? ' over' : '' ?>">
                            <?php for ($i = 1; $i <= Subscription::INCLUDED_CALLS; $i++): ?><i<?= $i <= $used ? ' class="on"' : '' ?>></i><?php endfor; ?>
                            <b><?= $used ?> / <?= Subscription::INCLUDED_CALLS ?></b>
                        </span>
                    </td>
                    <td class="cost<?= $customer['open_amount'] > 0 ? ' cost-extra' : '' ?>" data-label="Openstaand">€ <?= number_format((float) $customer['open_amount'], 2, ',', '.') ?></td>
                    <td class="customer-actions"><a class="customer-more" href="klant.php?id=<?= (int) $customer['id'] ?>" title="Klant bekijken" aria-label="<?= e($name) ?> bekijken">⋯</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($result['total'] > 0): ?>
    <div class="customer-foot">
        <span><?= $result['offset'] + 1 ?>–<?= $result['offset'] + count($result['customers']) ?> van <?= number_format($result['total'], 0, ',', '.') ?> <?= $result['total'] === 1 ? 'klant' : 'klanten' ?></span>
        <?php if ($result['pages'] > 1): ?>
            <nav class="pager" aria-label="Pagina's">
                <?php if ($result['page'] > 1): ?>
                    <a href="<?= e($listUrl($result['status'], $result['page'] - 1)) ?>" data-list-link="previous">Vorige</a>
                <?php endif; ?>
                <span class="active" aria-current="page"><?= $result['page'] ?> / <?= $result['pages'] ?></span>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a href="<?= e($listUrl($result['status'], $result['page'] + 1)) ?>" data-list-link="next">Volgende</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
<?php endif; ?>
