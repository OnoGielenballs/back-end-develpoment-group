<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$error = null;
$old = [
    'phone'  => $user->getPhone() ?? '',
    'street' => $user->getStreet() ?? '',
    'number' => $user->getNumber() ?? '',
    'zip'    => $user->getZip() ?? '',
    'city'   => $user->getCity() ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Na een fout blijft staan wat de klant typte.
    foreach ($old as $field => $value) {
        $input = $_POST[$field] ?? '';
        $old[$field] = is_string($input) ? trim($input) : '';
    }
    $csrf = $_POST['csrf'] ?? '';

    if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
        $error = 'Je sessie is verlopen. Probeer opnieuw.';
    } else {
        try {
            $user->updateContact($old['phone'], $old['street'], $old['number'], $old['zip'], $old['city']);
            $_SESSION['flash'] = 'Je gegevens zijn bewaard.';
            header('Location: profiel.php');
            exit;
        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            $error = 'Opslaan is mislukt. Probeer het later opnieuw.';
        }
    }
}

$pageTitle = 'Persoonlijke gegevens';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/profiel.css">
<div class="page profile">
    <header class="sub-head">
        <a class="back-btn" href="profiel.php" aria-label="Terug naar profiel">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <h1>Persoonlijke gegevens</h1>
    </header>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="card">
        <dl class="facts">
            <div><dt>Naam</dt><dd><?= e($user->getFullName()) ?></dd></div>
            <div><dt>E-mailadres</dt><dd><?= e($user->getEmail()) ?></dd></div>
        </dl>
        <p class="muted small">Klopt je naam of e-mailadres niet? Een medewerker past dat voor je aan.</p>
    </section>

    <form class="card contact-form" method="post" action="gegevens.php">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <label class="field"><span>Telefoonnummer</span>
            <input type="tel" name="phone" value="<?= e($old['phone']) ?>" maxlength="30" autocomplete="tel" required>
        </label>
        <div class="field-row">
            <label class="field"><span>Straat</span>
                <input type="text" name="street" value="<?= e($old['street']) ?>" maxlength="150" autocomplete="address-line1" required>
            </label>
            <label class="field"><span>Nummer</span>
                <input type="text" name="number" value="<?= e($old['number']) ?>" maxlength="10" required>
            </label>
        </div>
        <div class="field-row field-row-zip">
            <label class="field"><span>Postcode</span>
                <input type="text" name="zip" value="<?= e($old['zip']) ?>" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" title="Een postcode heeft 4 cijfers" autocomplete="postal-code" required>
            </label>
            <label class="field"><span>Gemeente</span>
                <input type="text" name="city" value="<?= e($old['city']) ?>" maxlength="100" autocomplete="address-level2" required>
            </label>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Gegevens opslaan</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
