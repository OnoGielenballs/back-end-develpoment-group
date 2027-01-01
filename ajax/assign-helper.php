<?php
// AJAX: een pechverhelper uitsturen naar een wachtende oproep (issue 2.4). Verwacht POST, antwoordt altijd met JSON.

use Pechpunt\CallAdmin;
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
    respond(403, ['status' => 'error', 'message' => 'Geen toegang. Log opnieuw in als beheerder.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['status' => 'error', 'message' => 'Gebruik POST.']);
}
$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !hash_equals($_SESSION['csrf'] ?? '', $csrf) || $csrf === '') {
    respond(419, ['status' => 'error', 'message' => 'Je sessie is verlopen. Herlaad de pagina.']);
}

$callId = filter_var($_POST['call_id'] ?? null, FILTER_VALIDATE_INT);
$driverId = filter_var($_POST['driver_id'] ?? null, FILTER_VALIDATE_INT);
if (!$callId || !$driverId) {
    respond(400, ['status' => 'error', 'message' => 'Kies een pechverhelper.']);
}

try {
    CallAdmin::assign($callId, $driverId);
    $driver = User::findById($driverId);
    respond(200, [
        'status'  => 'success',
        'message' => $driver->getFullName() . ' is uitgestuurd.',
    ]);
} catch (DomainException $ex) {
    // Intussen veranderd: oproep niet meer nieuw of pechverhelper niet meer beschikbaar.
    respond(409, ['status' => 'error', 'message' => $ex->getMessage()]);
} catch (PDOException $ex) {
    respond(500, ['status' => 'error', 'message' => 'Het uitsturen is mislukt. Probeer opnieuw.']);
}
