<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('klant');

$pageTitle = 'Home';
include __DIR__ . '/../includes/header.php';
?>
<div class="page">
    <h1>Hallo <?= e($user->getFirstname()) ?></h1>
    <p class="muted">Je jaarabonnement is actief. Hier komt je lidkaart en de knop om een pechverhelper op te roepen.</p>

    <div class="card">
        <h2>Volgende stappen (zie het projectbord)</h2>
        <ul>
            <li>Home met lidkaart en teller x/3 (Figma M1.1)</li>
            <li>Pech melden in 3 stappen (M1.2 – M1.4)</li>
            <li>Hulp onderweg live volgen (M1.6)</li>
        </ul>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
