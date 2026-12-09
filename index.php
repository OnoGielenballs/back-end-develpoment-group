<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Startpunt van de site: ingelogd → je eigen startpagina, anders → inloggen.
$user = currentUser();
header('Location: ' . ($user ? homeFor($user) : 'login.php'));
exit;
