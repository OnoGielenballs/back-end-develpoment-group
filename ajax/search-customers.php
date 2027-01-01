<?php
// AJAX: klanten zoeken en filteren (issue 1.7). GET met q, status en page. Antwoordt altijd met JSON.
// Leest alleen, dus geen CSRF-token nodig; wel de rolcheck.

use Pechpunt\CustomerAdmin;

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
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respond(405, ['status' => 'error', 'message' => 'Gebruik GET.']);
}

$query = $_GET['q'] ?? '';
$status = $_GET['status'] ?? 'alle';
if (!is_string($query) || !is_string($status) || !mb_check_encoding($query, 'UTF-8')) {
    respond(400, ['status' => 'error', 'message' => 'Ongeldige zoekopdracht.']);
}

try {
    $result = CustomerAdmin::search($query, $status, (int) ($_GET['page'] ?? 1));
} catch (PDOException $ex) {
    respond(500, ['status' => 'error', 'message' => 'Zoeken is mislukt. Probeer opnieuw.']);
}

ob_start();
include __DIR__ . '/../includes/klanten-tabel.php';
respond(200, ['status' => 'success', 'total' => $result['total'], 'html' => ob_get_clean()]);
