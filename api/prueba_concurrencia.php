<?php

require_once __DIR__ . '/../config/database.php';

requireRole('ADMIN');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    sendJsonResponse(false, 'Método no disponible.', null, 405);
}

header('Cache-Control: no-store');

$number = filter_input(INPUT_GET, 'numero', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 24]
]);
$delay = filter_input(INPUT_GET, 'demora', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 100, 'max_range' => 1500]
]);
$simulateErrors = ($_GET['errores'] ?? '') === '1';

if (!$number || !$delay) {
    sendJsonResponse(false, 'Número o demora de la prueba fuera de rango.', null, 400);
}

// Simula trabajo de duración variable. El tiempo total del servidor se mide en el navegador.
$simulatedDelay = max(100, $delay - (($number - 1) % 3) * intdiv($delay, 4));
usleep($simulatedDelay * 1000);

if ($simulateErrors && $number % 3 === 0) {
    sendJsonResponse(false, 'Fallo simulado.', ['numero' => $number], 503);
}

sendJsonResponse(true, 'Petición completada.', ['numero' => $number]);
