<?php

use Pechpunt\Call;
use Pechpunt\CallAdmin;
use Pechpunt\CallTracking;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

// Met ?id= een bepaalde oproep, anders de lopende oproep. Altijd enkel een eigen oproep.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
    ?: (int) (Call::findOpenForCustomer($user->getId())['id'] ?? 0);
$call = CallTracking::findForCustomer($id, $user->getId());
if ($call === null) {
    header('Location: index.php');
    exit;
}
$isOpen = CallTracking::isOpen($call);

$pageTitle = 'Hulp onderweg';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/hulp-onderweg.css">
<div class="page track">
    <p class="live-pill" id="track-pill"<?= $isOpen ? '' : ' hidden' ?>><span><span id="track-state">Live</span> · <?= e(CallAdmin::number($call)) ?></span></p>
    <div class="alert alert-error" id="track-error" role="alert" hidden></div>
    <p class="sr-only" id="track-announce" role="status"></p>
    <div id="track" data-url="<?= base() ?>ajax/call-status.php?id=<?= (int) $call['id'] ?>" data-status="<?= e($call['status']) ?>" data-open="<?= $isOpen ? '1' : '0' ?>">
        <?php include __DIR__ . '/../includes/hulp-onderweg.php'; ?>
    </div>
</div>
<script src="<?= base() ?>js/hulp-onderweg.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
