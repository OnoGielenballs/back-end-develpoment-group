<?php

use Pechpunt\Vehicle;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Enkel een eigen voertuig: een onbekend id of dat van iemand anders geeft dezelfde melding.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$vehicle = Vehicle::findForCustomer($id, $user->getId());

$error = null;
$old = [];

if ($vehicle === null) {
    http_response_code(404);
} else {
    // Formulier vullen met de huidige gegevens; na een fout met wat de klant typte.
    $old = [
        'plate' => $vehicle->getPlate(),
        'brand' => $vehicle->getBrand(),
        'model' => $vehicle->getModel(),
        'year'  => (string) $vehicle->getYear(),
        'fuel'  => (string) $vehicle->getFuel(),
    ];
}

if ($vehicle !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $delete = ($_POST['action'] ?? '') === 'delete';
    if (!$delete) {
        foreach ($old as $field => $value) {
            $input = $_POST[$field] ?? '';
            $old[$field] = is_string($input) ? trim($input) : '';
        }
    }
    $csrf = $_POST['csrf'] ?? '';

    if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
        $error = 'Je sessie is verlopen. Probeer opnieuw.';
    } else {
        try {
            if ($delete) {
                $vehicle->deleteForCustomer();
                $message = 'is verwijderd van je abonnement.';
            } else {
                $vehicle->setPlate($old['plate'])
                    ->setBrand($old['brand'])
                    ->setModel($old['model'])
                    ->setYear($old['year'])
                    ->setFuel($old['fuel'])
                    ->updateForCustomer();
                $message = 'is gewijzigd.';
            }

            $_SESSION['flash'] = $vehicle->getBrand() . ' ' . $vehicle->getModel() . ' ' . $message;
            header('Location: index.php');
            exit;
        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            $error = ($delete ? 'Verwijderen' : 'Opslaan') . ' is mislukt. Probeer het later opnieuw.';
        }
    }
}

$blocked = $vehicle?->deleteBlockedReason();

$pageTitle = 'Voertuig wijzigen';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/voertuig.css">
<?php if ($vehicle === null): ?>
<div class="page vehicle-form">
    <div class="alert alert-error" role="alert">Dit voertuig bestaat niet of staat niet op je abonnement.</div>
    <a href="index.php">Terug naar home</a>
</div>
<?php else: ?>
<form class="page vehicle-form" method="post" action="voertuig-wijzigen.php?id=<?= $id ?>">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

    <header class="vehicle-head">
        <a class="icon-btn" href="index.php" aria-label="Terug">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <h1>Voertuig wijzigen</h1>
    </header>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <label class="field"><span>Nummerplaat</span>
        <input class="plate-input" type="text" name="plate" value="<?= e($old['plate']) ?>" placeholder="1-…" maxlength="15" autocapitalize="characters" autocomplete="off" spellcheck="false" required>
    </label>
    <div class="field-pair">
        <label class="field"><span>Merk</span>
            <input type="text" name="brand" value="<?= e($old['brand']) ?>" placeholder="Bv. Volkswagen" maxlength="50" required>
        </label>
        <label class="field"><span>Model</span>
            <input type="text" name="model" value="<?= e($old['model']) ?>" placeholder="Bv. Golf" maxlength="50" required>
        </label>
    </div>
    <label class="field"><span>Bouwjaar</span>
        <input type="number" name="year" value="<?= e($old['year']) ?>" placeholder="Bv. 2019" min="1950" max="<?= date('Y') + 1 ?>" required>
    </label>

    <fieldset class="fuels">
        <legend>Brandstof</legend>
        <?php foreach (Vehicle::FUELS as $fuel): ?>
            <label class="fuel">
                <input type="radio" name="fuel" value="<?= e($fuel) ?>" <?= $old['fuel'] === $fuel ? 'checked' : '' ?> required>
                <?= e(ucfirst($fuel)) ?>
            </label>
        <?php endforeach; ?>
    </fieldset>

    <!-- Verwijderen: eigen formulier (onderaan), zodat Enter in een veld altijd opslaat -->
    <?php if ($blocked !== null): ?>
        <div class="vehicle-delete">
            <strong>Voertuig verwijderen</strong>
            <p><?= e($blocked) ?></p>
        </div>
    <?php else: ?>
        <details class="vehicle-delete">
            <summary><strong>Voertuig verwijderen</strong></summary>
            <p>Ben je zeker? Dit kan je niet ongedaan maken.</p>
            <button type="submit" form="delete-form" class="btn btn-small">Ja, verwijderen</button>
        </details>
    <?php endif; ?>

    <footer class="vehicle-foot">
        <button type="submit" class="btn btn-primary btn-block">Wijzigingen opslaan</button>
    </footer>
</form>
<form id="delete-form" method="post" action="voertuig-wijzigen.php?id=<?= $id ?>">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="delete">
</form>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
