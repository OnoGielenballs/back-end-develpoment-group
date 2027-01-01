<?php
// AJAX: inhoud van het zijpaneel "Pechverhelper uitsturen" (issue 2.4). GET, antwoordt altijd met JSON.
// Leest alleen, dus geen CSRF-token nodig; wel de rolcheck.

use Pechpunt\CallAdmin;

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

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
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respond(405, ['status' => 'error', 'message' => 'Gebruik GET.']);
}

try {
    $call = CallAdmin::findOpen((int) ($_GET['call_id'] ?? 0));
    if ($call === null || $call['status'] !== 'nieuw') {
        respond(409, ['status' => 'error', 'message' => CallAdmin::NOT_WAITING]);
    }
    $helpers = CallAdmin::availableHelpers();
} catch (PDOException $ex) {
    respond(500, ['status' => 'error', 'message' => 'De pechverhelpers konden niet geladen worden.']);
}

ob_start();
include __DIR__ . '/../includes/uitsturen-paneel.php';
$html = ob_get_clean();

respond(200, ['status' => 'success', 'number' => CallAdmin::number($call), 'html' => $html]);
