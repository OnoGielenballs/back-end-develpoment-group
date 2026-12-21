<?php
// AJAX: een klant meldt pech (issue 2.2). Verwacht POST, antwoordt altijd met JSON.

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

function respond(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$user = currentUser();
if ($user === null || $user->getRole() !== 'klant') {
    respond(403, ['status' => 'error', 'message' => 'Log in als klant om pech te melden.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['status' => 'error', 'message' => 'Gebruik POST.']);
}
// Is het verzoek groter dan post_max_size, dan maakt PHP $_POST en $_FILES leeg (ook het CSRF-token).
if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    respond(413, ['status' => 'error', 'message' => Photo::TOO_BIG]);
}
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    respond(419, ['status' => 'error', 'message' => 'Je sessie is verlopen. Herlaad de pagina.']);
}

try {
    $callId = Call::create(
        $user->getId(),
        (int) ($_POST['vehicle_id'] ?? 0),
        (string) ($_POST['problem_type'] ?? ''),
        (string) ($_POST['location'] ?? ''),
        $_POST['description'] ?? null,
        ($_POST['accept_extra'] ?? '') === '1',
        $_FILES['photo'] ?? null
    );
    respond(201, [
        'status'   => 'success',
        'message'  => 'Je oproep is verstuurd. We zoeken een pechverhelper.',
        'callId'   => $callId,
        'redirect' => 'index.php',
    ]);
} catch (DomainException $ex) {
    // 4e of latere oproep zonder akkoord: de pagina toont de pop-up (Figma M1.5).
    respond(409, ['status' => 'confirm', 'message' => $ex->getMessage()]);
} catch (InvalidArgumentException $ex) {
    respond(400, ['status' => 'error', 'message' => $ex->getMessage()]);
} catch (RuntimeException $ex) {
    // Databasefout (PDOException) of foto niet bewaard.
    respond(500, ['status' => 'error', 'message' => 'Je oproep kon niet verstuurd worden. Probeer opnieuw of bel ons.']);
}
