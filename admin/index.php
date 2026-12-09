<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('admin');

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="page">
    <h1>Dashboard</h1>
    <p class="muted">Welkom, <?= e($user->getFirstname()) ?>. Hier komen de live oproepen, klanten, pechverhelpers en winstgevendheid.</p>

    <div class="card">
        <h2>Volgende stappen (zie het projectbord)</h2>
        <ul>
            <li>Klant toevoegen en activeren (Figma D3.2, D3.3)</li>
            <li>Live oproepen + pechverhelper uitsturen (D2.2, D2.3)</li>
            <li>Dashboard winstgevendheid (D2.1)</li>
        </ul>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
