<?php
// ========================================================
// SISTEMA DE NÓMINAS Y GESTIÓN DE PERSONAL
// Archivo: api/v2/notificaciones.php
// Servicio de Notificaciones v2.0 (JSON estructurado + Timeout + Retry + Fallback)
// ========================================================

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/ResilienceHelper.php';

$currentUser = requireAuth();
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    ResilienceHelper::sendV2Response(false, 'En v2.0 este endpoint soporta consultas GET.', null, [
        'provider' => 'Notificaciones-v2',
        'attempts' => 1,
    ], 405);
}

$simulateFail = isset($_GET['simulate_fail']) && $_GET['simulate_fail'] === '1';
$simulateSlow = isset($_GET['simulate_slow']) && $_GET['simulate_slow'] === '1';

$resilience = ResilienceHelper::execute(
    // SERVICIO PRINCIPAL: Bandeja de notificaciones en MySQL con Timeout de 2000ms
    function (int $attempt, int $timeoutMs) use ($currentUser, $simulateFail, $simulateSlow) {
        if ($simulateFail) {
            throw new RuntimeException("Fallo simulado en Notificaciones v2 (intento #{$attempt})");
        }
        if ($simulateSlow) {
            usleep(($timeoutMs + 150) * 1000);
            throw new RuntimeException("Timeout simulado en Notificaciones v2");
        }

        $pdo = getDBConnection();
        $userId = $currentUser['id'];
        $empId  = $currentUser['empleado_id'];
        $rol    = $currentUser['rol'];

        if ($rol === 'ADMIN' || $rol === 'RH') {
            $stmt = $pdo->prepare("
                SELECT id, titulo, mensaje, tipo_evento, leido, created_at
                FROM notificaciones
                WHERE usuario_id = ? OR usuario_id IS NULL OR tipo_evento IN ('NUEVA_SOLICITUD', 'NominaAprobada', 'DispersionEjecutada')
                ORDER BY created_at DESC
                LIMIT 30
            ");
            $stmt->execute([$userId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT id, titulo, mensaje, tipo_evento, leido, created_at
                FROM notificaciones
                WHERE usuario_id = ? OR empleado_id = ? OR usuario_id IS NULL
                ORDER BY created_at DESC
                LIMIT 20
            ");
            $stmt->execute([$userId, $empId]);
        }

        $rows = $stmt->fetchAll();
        $unread = 0;
        $alerts = [];

        foreach ($rows as $r) {
            $isRead = (bool)$r['leido'];
            if (!$isRead) $unread++;
            $alerts[] = [
                'id'        => (int)$r['id'],
                'title'     => $r['titulo'] ?? 'Notificación del sistema',
                'message'   => $r['mensaje'] ?? '',
                'eventType' => $r['tipo_evento'] ?? 'GENERAL',
                'priority'  => in_array($r['tipo_evento'], ['DispersionEjecutada', 'NominaAprobada'], true) ? 'HIGH' : 'NORMAL',
                'isRead'    => $isRead,
                'createdAt' => $r['created_at'],
            ];
        }

        return [
            'counts' => [
                'total'  => count($alerts),
                'unread' => $unread,
                'read'   => count($alerts) - $unread,
            ],
            'channels' => ['portal', 'email', 'push'],
            'alerts'   => $alerts,
        ];
    },
    // SERVICIO ALTERNO (FALLBACK): Notificaciones de contingencia en memoria
    function (string $lastError) {
        return [
            'counts' => [
                'total'  => 1,
                'unread' => 1,
                'read'   => 0,
            ],
            'channels' => ['portal'],
            'alerts'   => [
                [
                    'id'        => 0,
                    'title'     => 'Servicio de Notificaciones en modo respaldo',
                    'message'   => 'El servicio principal presentó una falla temporal y fue atendido por el servicio alterno.',
                    'eventType' => 'SYSTEM_FALLBACK',
                    'priority'  => 'HIGH',
                    'isRead'    => false,
                    'createdAt' => date('Y-m-d H:i:s'),
                ],
            ],
        ];
    },
    [
        'timeoutMs'    => 2000,
        'maxRetries'   => 2,
        'retryDelayMs' => 150,
        'primaryName'  => 'Notificaciones-MySQL-v2',
        'fallbackName' => 'Notificaciones-Fallback-v2',
    ]
);

$msg = $resilience['fallbackUsed']
    ? 'Notificaciones v2.0 servidas desde Fallback tras fallo del servicio principal.'
    : 'Notificaciones v2.0 recuperadas correctamente.';

ResilienceHelper::sendV2Response($resilience['ok'], $msg, $resilience['data'], $resilience, 200);
