<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('pechverhelper');

$pageTitle = 'Oproepen';
include __DIR__ . '/../includes/header.php';
?>
<div class="page">
    <h1>Hoi <?= e($user->getFirstname()) ?></h1>
    <p class="muted">Hier komen de oproepen die aan jou zijn toegewezen.</p>

    <div class="card">
        <h2>Volgende stappen (zie het projectbord)</h2>
        <ul>
            <li>Mijn oproepen (Figma M3.1)</li>
            <li>Status onderweg / ter plaatse (M3.2 – M3.4)</li>
            <li>Dossier afsluiten (M3.5)</li>
        </ul>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
