<?php

use Pechpunt\Db;
use Pechpunt\Subscription;
use Pechpunt\User;
use Pechpunt\Vehicle;

require_once __DIR__ . '/../includes/bootstrap.php';
requireRole('admin');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$error = null;
$success = null;
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $success = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
}

// Ingevulde waarden bewaren als er een fout is, zodat de admin niet alles opnieuw moet typen.
$fields = ['firstname', 'lastname', 'email', 'phone', 'street', 'number', 'zip', 'city', 'plate', 'brand', 'model', 'year', 'fuel'];
$old = array_fill_keys($fields, '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) {
        $old[$field] = trim(postText($field));
    }

    if (!csrfIsValid()) {
        $error = 'Je sessie is verlopen. Probeer opnieuw.';
    } else {
        $conn = Db::getConnection();
        try {
            $customer = new User();
            $customer->setRole('klant')
                ->setFirstname($old['firstname'])
                ->setLastname($old['lastname'])
                ->setEmail($old['email'])
                ->setPassword(postText('password'))
                ->setPhone($old['phone'])
                ->setAddress($old['street'], $old['number'], $old['zip'], $old['city']);

            $vehicle = new Vehicle();
            $vehicle->setPlate($old['plate'])
                ->setBrand($old['brand'])
                ->setModel($old['model'])
                ->setYear($old['year'])
                ->setFuel($old['fuel']);

            if (User::emailExists($customer->getEmail())) {
                throw new InvalidArgumentException('Er bestaat al een account met dit e-mailadres.');
            }

            // Alles of niets: klant, abonnement en voertuig samen opslaan.
            $conn->beginTransaction();
            $customer->save();
            Subscription::createForUser($customer->getId());
            $vehicle->setUserId($customer->getId())->save();
            $conn->commit();

            $_SESSION['flash'] = $customer->getFullName() . ' is toegevoegd. Het abonnement staat nog op niet actief.';
            header('Location: klant.php?id=' . $customer->getId());
            exit;
        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = 'Opslaan is mislukt. Probeer het later opnieuw.';
        }
    }
}

$pageTitle = 'Klant toevoegen';
include __DIR__ . '/../includes/header.php';
?>
<div class="page">
    <h1>Klant toevoegen</h1>
    <p class="muted">Schrijf een nieuwe klant in. Het jaarabonnement (€ 200 excl. btw) staat eerst op <strong>niet actief</strong> tot de betaling binnen is.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="post" action="klant-toevoegen.php" class="card">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

        <h2>Gegevens</h2>
        <label class="field"><span>Voornaam</span>
            <input type="text" name="firstname" value="<?= e($old['firstname']) ?>" required>
        </label>
        <label class="field"><span>Achternaam</span>
            <input type="text" name="lastname" value="<?= e($old['lastname']) ?>" required>
        </label>
        <label class="field"><span>E-mailadres</span>
            <input type="email" name="email" value="<?= e($old['email']) ?>" required>
        </label>
        <label class="field"><span>Telefoon</span>
            <input type="tel" name="phone" value="<?= e($old['phone']) ?>" placeholder="+32 470 12 34 56">
        </label>
        <label class="field"><span>Tijdelijk wachtwoord (min. 8 tekens)</span>
            <input type="password" name="password" minlength="8" required autocomplete="new-password">
        </label>

        <h2>Adres</h2>
        <label class="field"><span>Straat</span>
            <input type="text" name="street" value="<?= e($old['street']) ?>" required>
        </label>
        <label class="field"><span>Nummer</span>
            <input type="text" name="number" value="<?= e($old['number']) ?>" required>
        </label>
        <label class="field"><span>Postcode</span>
            <input type="text" name="zip" value="<?= e($old['zip']) ?>" pattern="\d{4}" required>
        </label>
        <label class="field"><span>Gemeente</span>
            <input type="text" name="city" value="<?= e($old['city']) ?>" required>
        </label>

        <h2>Voertuig</h2>
        <label class="field"><span>Nummerplaat</span>
            <input type="text" name="plate" value="<?= e($old['plate']) ?>" placeholder="1-ABC-123" required>
        </label>
        <label class="field"><span>Merk</span>
            <input type="text" name="brand" value="<?= e($old['brand']) ?>" required>
        </label>
        <label class="field"><span>Model</span>
            <input type="text" name="model" value="<?= e($old['model']) ?>" required>
        </label>
        <label class="field"><span>Bouwjaar</span>
            <input type="number" name="year" value="<?= e($old['year']) ?>" min="1950" max="<?= date('Y') + 1 ?>">
        </label>
        <label class="field"><span>Brandstof</span>
            <select name="fuel">
                <option value="">Kies…</option>
                <?php foreach (Vehicle::FUELS as $fuel): ?>
                    <option value="<?= e($fuel) ?>" <?= $old['fuel'] === $fuel ? 'selected' : '' ?>><?= e(ucfirst($fuel)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit" class="btn btn-primary btn-block">Klant toevoegen</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
