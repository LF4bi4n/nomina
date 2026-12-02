<?php
// ========================================================
// SISTEMA DE NÓMINAS Y GESTIÓN DE PERSONAL
// Archivo: api/v2/empleados.php
// Servicio HR Core v2.0 (JSON estructurado + Timeout + Retry + Fallback)
// ========================================================

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/ResilienceHelper.php';

$currentUser = requireAuth();
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    ResilienceHelper::sendV2Response(false, 'En v2.0 este endpoint soporta consultas GET.', null, [
        'provider' => 'Empleados-v2',
        'attempts' => 1,
    ], 405);
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(50, max(1, (int)($_GET['per_page'] ?? 10)));
$simulateFail = isset($_GET['simulate_fail']) && $_GET['simulate_fail'] === '1';
$simulateSlow = isset($_GET['simulate_slow']) && $_GET['simulate_slow'] === '1';

function maskClabeV2(?string $clabe): string
{
    $clean = preg_replace('/\D/', '', (string)$clabe);
    if (strlen($clean) < 4) return '****';
    return str_repeat('*', max(0, strlen($clean) - 4)) . substr($clean, -4);
}

$resilience = ResilienceHelper::execute(
    // SERVICIO PRINCIPAL: Consulta estructurada a MySQL con Timeout de 2000ms
    function (int $attempt, int $timeoutMs) use ($currentUser, $page, $perPage, $simulateFail, $simulateSlow) {
        if ($simulateFail) {
            throw new RuntimeException("Fallo simulado de base de datos en Empleados v2 (intento #{$attempt})");
        }
        if ($simulateSlow) {
            usleep(($timeoutMs + 150) * 1000);
            throw new RuntimeException("Timeout simulado en Empleados v2");
        }

        $pdo = getDBConnection();
        $pdo->setAttribute(PDO::ATTR_TIMEOUT, max(1, (int)ceil($timeoutMs / 1000)));

        $where = '';
        $params = [];
        if ($currentUser['rol'] === 'EMPLEADO') {
            $where = 'WHERE e.id = ?';
            $params[] = (int)$currentUser['empleado_id'];
        }

        $stmt = $pdo->prepare("
            SELECT e.id, e.nombre, e.rfc, e.curp, e.nss, e.puesto, e.departamento,
                   e.fecha_ingreso, e.tipo_contrato, e.salario_diario, e.cuenta_clabe, e.estatus
            FROM empleados e
            {$where}
            ORDER BY e.id ASC
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $total = count($rows);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;
        $sliced = array_slice($rows, $offset, $perPage);

        $deptCounts = [];
        $nominaDiaria = 0.0;
        $activos = 0;

        foreach ($rows as $r) {
            $dept = $r['departamento'] ?: 'Sin Departamento';
            $deptCounts[$dept] = ($deptCounts[$dept] ?? 0) + 1;
            $nominaDiaria += (float)$r['salario_diario'];
            if (strtoupper((string)$r['estatus']) === 'ACTIVO') {
                $activos++;
            }
        }

        $items = array_map(function ($r) {
            $diario = round((float)$r['salario_diario'], 2);
            return [
                'id'       => (int)$r['id'],
                'fullName' => $r['nombre'],
                'identity' => [
                    'rfc'  => $r['rfc'],
                    'curp' => $r['curp'],
                    'nss'  => $r['nss'],
                ],
                'employment' => [
                    'position'     => $r['puesto'],
                    'department'   => $r['departamento'],
                    'hireDate'     => $r['fecha_ingreso'],
                    'contractType' => $r['tipo_contrato'] ?? 'TIEMPO INDETERMINADO',
                ],
                'compensation' => [
                    'dailySalary'            => $diario,
                    'estimatedMonthlySalary' => round($diario * 30, 2),
                    'clabeMasked'            => maskClabeV2($r['cuenta_clabe'] ?? ''),
                ],
                'status' => $r['estatus'],
            ];
        }, $sliced);

        return [
            'summary' => [
                'totalEmployees'   => $total,
                'activeEmployees'  => $activos,
                'dailyPayrollSum'  => round($nominaDiaria, 2),
                'departmentsCount' => $deptCounts,
            ],
            'pagination' => [
                'page'       => $page,
                'perPage'    => $perPage,
                'totalPages' => $totalPages,
            ],
            'items' => $items,
        ];
    },
    // SERVICIO ALTERNO (FALLBACK): Catálogo de contingencia para no interrumpir la operación
    function (string $lastError) use ($currentUser, $page, $perPage) {
        return [
            'summary' => [
                'totalEmployees'   => 1,
                'activeEmployees'  => 1,
                'dailyPayrollSum'  => 0.0,
                'departmentsCount' => ['Contingencia' => 1],
            ],
            'pagination' => [
                'page'       => $page,
                'perPage'    => $perPage,
                'totalPages' => 1,
            ],
            'items' => [
                [
                    'id'       => (int)($currentUser['empleado_id'] ?? 0),
                    'fullName' => $currentUser['nombre'] ?? 'Usuario en Sesión',
                    'identity' => ['rfc' => 'N/D', 'curp' => 'N/D', 'nss' => 'N/D'],
                    'employment' => [
                        'position'     => 'Modo Contingencia',
                        'department'   => 'Respaldo Local',
                        'hireDate'     => date('Y-m-d'),
                        'contractType' => 'SISTEMA',
                    ],
                    'compensation' => [
                        'dailySalary'            => 0.0,
                        'estimatedMonthlySalary' => 0.0,
                        'clabeMasked'            => '****',
                    ],
                    'status' => 'DEGRADED_FALLBACK',
                ],
            ],
        ];
    },
    [
        'timeoutMs'    => 2000,
        'maxRetries'   => 2,
        'retryDelayMs' => 150,
        'primaryName'  => 'Empleados-MySQL-v2',
        'fallbackName' => 'Empleados-FallbackCatalog-v2',
    ]
);

$msg = $resilience['fallbackUsed']
    ? 'Catálogo de empleados v2.0 servido desde Fallback por indisponibilidad temporal.'
    : 'Catálogo de empleados v2.0 recuperado correctamente.';

ResilienceHelper::sendV2Response($resilience['ok'], $msg, $resilience['data'], $resilience, 200);
