<?php

use Pechpunt\Call;
use Pechpunt\DutchDate;
use Pechpunt\Subscription;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
        $error = 'Je sessie is verlopen. Probeer opnieuw.';
    } else {
        try {
            $cancelled = Subscription::cancel($user->getId());
            $_SESSION['flash'] = 'Je abonnement is opgezegd. Je hebt pechhulp tot en met ' . DutchDate::short($cancelled['end_date']) . '.';
            header('Location: abonnement.php');
            exit;
        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            $error = 'Opzeggen is mislukt. Probeer het later opnieuw.';
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$subscription = Subscription::findActiveByUser($user->getId());
$isCancelled = $subscription !== null && $subscription['status'] === 'opgezegd';
$used = $subscription
    ? Call::countForCustomerBetween($user->getId(), $subscription['start_date'], $subscription['end_date'])
    : 0;

$pageTitle = 'Abonnement';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/profiel.css">
<div class="page profile">
    <header class="sub-head">
        <a class="back-btn" href="profiel.php" aria-label="Terug naar profiel">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <h1>Abonnement</h1>
    </header>

    <?php if ($flash): ?>
        <div class="alert alert-success" role="status"><?= e($flash) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="price-card">
        <span class="price-label">Jaarabonnement</span>
        <p><strong>€ <?= number_format(Subscription::PRICE_EXCL, 0, ',', '.') ?></strong> / jaar excl. btw · € <?= number_format(Subscription::priceIncl(), 0, ',', '.') ?> incl.</p>
        <span class="price-check">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
            <?= Subscription::INCLUDED_CALLS ?> oproepen per jaar · extra oproep € <?= number_format(Call::EXTRA_PRICE, 0, ',', '.') ?>
        </span>
    </section>

    <?php if ($subscription === null): ?>
        <p class="card muted">Je hebt geen actief abonnement. Een medewerker kan het voor je activeren.</p>
    <?php else: ?>
        <section class="card">
            <dl class="facts facts-lined">
                <div><dt>Status</dt><dd><span class="badge <?= $isCancelled ? 'badge-geannuleerd' : 'badge-afgesloten' ?>"><?= $isCancelled ? 'Opgezegd' : 'Actief' ?></span></dd></div>
                <div><dt>Startdatum</dt><dd><?= e(DutchDate::short($subscription['start_date'])) ?></dd></div>
                <div><dt><?= $isCancelled ? 'Stopt na' : 'Geldig tot' ?></dt><dd><?= e(DutchDate::short($subscription['end_date'])) ?></dd></div>
                <div><dt>Oproepen gebruikt</dt><dd><?= $used ?> / <?= Subscription::INCLUDED_CALLS ?></dd></div>
            </dl>
        </section>

        <?php if (!$isCancelled): ?>
            <button type="button" class="btn btn-danger" id="cancel-open">Abonnement opzeggen</button>

            <!-- Bevestiging (Figma M5.1) -->
            <dialog class="confirm" id="cancel-dialog" aria-labelledby="cancel-title">
                <span class="confirm-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></span>
                <h2 id="cancel-title">Abonnement opzeggen?</h2>
                <p class="muted">Je abonnement loopt nog tot <?= e(DutchDate::short($subscription['end_date'])) ?>. Daarna stopt het en heb je geen pechhulp meer. Betaalde bedragen worden niet terugbetaald.</p>
                <form method="post" action="abonnement.php">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <button type="button" class="btn btn-secondary" id="cancel-close" autofocus>Behouden</button>
                    <button type="submit" class="btn btn-confirm">Ja, opzeggen</button>
                </form>
            </dialog>
            <script>
                const dialog = document.querySelector('#cancel-dialog');
                document.querySelector('#cancel-open').addEventListener('click', () => dialog.showModal());
                document.querySelector('#cancel-close').addEventListener('click', () => dialog.close());
            </script>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
