<?php

use Pechpunt\Vehicle;

require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$error = null;

// Ingevulde waarden bewaren als er een fout is, zodat de klant niet alles opnieuw moet typen.
$old = array_fill_keys(['plate', 'brand', 'model', 'year', 'fuel'], '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $input = $_POST[$field] ?? '';
        $old[$field] = is_string($input) ? trim($input) : '';
    }
    $csrf = $_POST['csrf'] ?? '';

    if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
        $error = 'Je sessie is verlopen. Probeer opnieuw.';
    } else {
        try {
            $vehicle = new Vehicle();
            $vehicle->setPlate($old['plate'])
                ->setBrand($old['brand'])
                ->setModel($old['model'])
                ->setYear($old['year'])
                ->setFuel($old['fuel'])
                ->addForCustomer($user->getId());

            $_SESSION['flash'] = $vehicle->getBrand() . ' ' . $vehicle->getModel() . ' is toegevoegd aan je abonnement.';
            header('Location: index.php');
            exit;
        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            $error = 'Opslaan is mislukt. Probeer het later opnieuw.';
        }
    }
}

$pageTitle = 'Voertuig toevoegen';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/voertuig.css">
<form class="page vehicle-form" id="vehicle-form" method="post" action="voertuig-toevoegen.php">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

    <header class="vehicle-head">
        <a class="icon-btn" href="index.php" aria-label="Terug">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <h1>Voertuig toevoegen</h1>
    </header>

    <div class="plate-card">
        <span class="plate-big" aria-hidden="true"><span class="plate-country">B</span><span data-plate-preview><?= e($old['plate'] !== '' ? strtoupper($old['plate']) : '1-ABC-123') ?></span></span>
        <span class="small">Typ je nummerplaat zoals op je auto</span>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <label class="field"><span>Nummerplaat</span>
        <input type="text" name="plate" value="<?= e($old['plate']) ?>" placeholder="1-…" maxlength="15" autocapitalize="characters" autocomplete="off" spellcheck="false" required>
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

    <footer class="vehicle-foot">
        <button type="submit" class="btn btn-primary btn-block">Voertuig opslaan</button>
    </footer>
</form>
<script src="<?= base() ?>js/voertuig.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
