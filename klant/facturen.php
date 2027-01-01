<?php

use Pechpunt\Invoice;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

// Altijd de facturen van de ingelogde klant: er komt geen id uit de URL.
$invoices = Invoice::findByUser($user->getId());
$openTotal = Invoice::openTotal($invoices);

/** Bedrag in het Nederlands, bv. "€ 1.242,00". */
function euro(float $amount): string
{
    return '€ ' . number_format($amount, 2, ',', '.');
}

$pageTitle = 'Facturen';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/facturen.css">
<div class="page invoices">
    <h1>Facturen</h1>

    <?php if ($invoices === []): ?>
        <p class="card muted center">Nog geen facturen</p>
    <?php else: ?>
        <section class="card">
            <div class="invoice-row">
                <span class="muted small">Openstaand</span>
                <span class="badge <?= $openTotal > 0 ? 'badge-nieuw' : 'badge-afgesloten' ?>"><?= $openTotal > 0 ? 'Te betalen' : 'Betaald' ?></span>
            </div>
            <strong class="open-total"><?= e(euro($openTotal)) ?></strong>
            <p class="muted small"><?= $openTotal > 0 ? 'Totaal incl. btw van je openstaande facturen.' : 'Alles betaald.' ?></p>
        </section>

        <ul class="card invoice-list">
            <?php foreach ($invoices as $invoice): ?>
                <li>
                    <div class="invoice-row">
                        <strong><?= e(Invoice::typeLabel($invoice['type'])) ?></strong>
                        <strong><?= e(euro(Invoice::amountIncl($invoice))) ?></strong>
                    </div>
                    <div class="invoice-row">
                        <span class="muted small"><?= e(Invoice::number($invoice)) ?> · <?= e(date('d/m/Y', strtotime($invoice['invoice_date']))) ?></span>
                        <span class="badge <?= $invoice['status'] === 'betaald' ? 'badge-afgesloten' : 'badge-nieuw' ?>"><?= e(ucfirst($invoice['status'])) ?></span>
                    </div>
                    <dl class="invoice-details small">
                        <div><dt>Excl. btw</dt><dd><?= e(euro((float) $invoice['amount_excl'])) ?></dd></div>
                        <div><dt>Btw</dt><dd><?= e(euro((float) $invoice['vat'])) ?></dd></div>
                        <div><dt>Vervaldatum</dt><dd><?= e(date('d/m/Y', strtotime($invoice['due_date']))) ?></dd></div>
                    </dl>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <a href="index.php">Terug naar home</a>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
