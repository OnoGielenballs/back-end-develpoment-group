<?php
// AJAX: een medewerker activeert het abonnement van een klant (issue 1.6).
// Verwacht POST met customer_id en csrf. Antwoordt altijd met JSON.

use Pechpunt\Subscription;
use Pechpunt\User;

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

function respond(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$admin = currentUser();
if ($admin === null || $admin->getRole() !== 'admin') {
    respond(403, ['status' => 'error', 'message' => 'Geen toegang.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['status' => 'error', 'message' => 'Gebruik POST.']);
}
if (!csrfIsValid()) {
    respond(419, ['status' => 'error', 'message' => 'Je sessie is verlopen. Herlaad de pagina.']);
}

$customer = User::findById((int) ($_POST['customer_id'] ?? 0));
if ($customer === null || $customer->getRole() !== 'klant') {
    respond(404, ['status' => 'error', 'message' => 'Klant niet gevonden.']);
}

try {
    $subscription = Subscription::activate($customer->getId());
    respond(200, [
        'status'  => 'success',
        'message' => $customer->getFullName() . ' is geactiveerd en kan nu inloggen.',
        'endDate' => date('d/m/Y', strtotime($subscription['end_date'])),
    ]);
} catch (InvalidArgumentException $ex) {
    respond(400, ['status' => 'error', 'message' => $ex->getMessage()]);
} catch (PDOException $ex) {
    respond(500, ['status' => 'error', 'message' => 'Activeren is mislukt. Probeer opnieuw.']);
}
