<?php
// AJAX: status van een eigen oproep (issue 49). GET met id, antwoordt altijd met JSON.
// Leest alleen, dus geen CSRF-token nodig; wel de rolcheck en enkel eigen oproepen.

use Pechpunt\CallTracking;

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function respond(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$user = currentUser();
if ($user === null || $user->getRole() !== 'klant') {
    respond(403, ['status' => 'error', 'message' => 'Je bent uitgelogd. Log opnieuw in om je oproep te volgen.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respond(405, ['status' => 'error', 'message' => 'Gebruik GET.']);
}

try {
    $call = CallTracking::findForCustomer(filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0, $user->getId());
} catch (PDOException $ex) {
    respond(500, ['status' => 'error', 'message' => 'De status kon niet geladen worden.']);
}
if ($call === null) {
    respond(404, ['status' => 'error', 'message' => 'Deze oproep bestaat niet.']);
}

ob_start();
include __DIR__ . '/../includes/hulp-onderweg.php';
$html = ob_get_clean();

respond(200, [
    'status'     => 'success',
    'callStatus' => $call['status'],
    'headline'   => CallTracking::headline($call),
    'open'       => CallTracking::isOpen($call),
    'html'       => $html,
]);
