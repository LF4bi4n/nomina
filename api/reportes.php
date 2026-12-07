<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/ReportPdf.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    sendJsonResponse(false, 'Método no soportado.', null, 405);
}

$usuario = requireRole(['ADMIN', 'RH', 'AUDITOR']);
$tipo = $_GET['tipo'] ?? '';
if (!in_array($tipo, ['nomina', 'incidencias', 'facturacion'], true)) {
    sendJsonResponse(false, 'El tipo de reporte debe ser nomina, incidencias o facturacion.', null, 400);
}
if ($tipo === 'incidencias' && $usuario['rol'] === 'AUDITOR') {
    sendJsonResponse(false, 'Acceso denegado: permisos insuficientes.', null, 403);
}

$pdo = getDBConnection();
$money = static fn($amount): string => number_format((float)$amount, 2, '.', ',');

if ($tipo === 'nomina') {
    $id = filter_var($_GET['nomina_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        sendJsonResponse(false, 'Indica el ID de un periodo de nómina válido.', null, 400);
    }
    $stmt = $pdo->prepare("
        SELECT n.periodo, n.fecha_inicio, n.fecha_fin, n.estatus, e.nombre,
               d.dias_trabajados, d.sueldo_base + d.pago_horas_extra + d.bonos AS percepciones,
               d.deduccion_isr + d.deduccion_imss + d.deduccion_infonavit + d.deduccion_prestamo AS deducciones,
               d.ajuste_manual, d.sueldo_neto
        FROM nominas n
        LEFT JOIN detalle_nomina d ON d.nomina_id = n.id
        LEFT JOIN empleados e ON e.id = d.empleado_id
        WHERE n.id = ?
        ORDER BY e.nombre, d.id
    ");
    $stmt->execute([$id]);
    $periodo = $stmt->fetch();
    if (!$periodo) {
        sendJsonResponse(false, 'El periodo de nómina solicitado no existe.', null, 404);
    }

    $title = 'Reporte de nómina';
    $scope = "{$periodo['periodo']} | {$periodo['fecha_inicio']} al {$periodo['fecha_fin']} | {$periodo['estatus']}";
    $columns = [['Empleado', 145], ['Días', 45, true], ['Percepciones', 90, true],
        ['Deducciones', 90, true], ['Ajuste', 80, true], ['Neto', 90, true]];
    $rows = [];
    $totalNeto = 0.0;
    $registro = $periodo;
    do {
        if ($registro['nombre'] !== null) {
            $rows[] = [$registro['nombre'], (string)$registro['dias_trabajados'], $money($registro['percepciones']),
                $money($registro['deducciones']), $money($registro['ajuste_manual']), $money($registro['sueldo_neto'])];
            $totalNeto += (float)$registro['sueldo_neto'];
        }
    } while ($registro = $stmt->fetch());

    $summary = 'Registros: ' . count($rows) . ' | Total neto: ' . $money($totalNeto) . ' MXN';
    $filename = "reporte-nomina-$id.pdf";
} else {
    $inicio = $_GET['fecha_inicio'] ?? null;
    $fin = $_GET['fecha_fin'] ?? null;
    $scope = 'Todas las fechas';
    $params = [];
    if ($inicio !== null || $fin !== null) {
        if (!esFechaDeReporte($inicio) || !esFechaDeReporte($fin) || $inicio > $fin) {
            sendJsonResponse(false, 'Indica un rango válido con fecha_inicio y fecha_fin en formato AAAA-MM-DD.', null, 400);
        }
        $scope = "$inicio al $fin";
        $params = [$inicio, $fin];
    }

    if ($tipo === 'incidencias') {
        $title = 'Reporte de asistencias e incidencias';
        $columns = [['Fecha', 74], ['Empleado', 154], ['Tipo', 87], ['Modalidad', 82], ['Horas extra', 63, true], ['Estatus', 80]];
        $sql = 'SELECT i.fecha, e.nombre, i.tipo, i.modalidad, i.horas_extra, i.estatus
                FROM incidencias i INNER JOIN empleados e ON e.id = i.empleado_id'
            . ($params ? ' WHERE i.fecha BETWEEN ? AND ?' : '') . ' ORDER BY i.fecha DESC, i.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        while ($registro = $stmt->fetch()) {
            $rows[] = [$registro['fecha'], $registro['nombre'], $registro['tipo'], $registro['modalidad'],
                $money($registro['horas_extra']), $registro['estatus']];
        }
        $filename = 'reporte-incidencias.pdf';
    } else {
        $title = 'Reporte de facturación';
        $columns = [['Fecha', 74], ['Folio', 75], ['Cliente', 160], ['Estatus', 72], ['Moneda', 47], ['Total', 112, true]];
        $sql = 'SELECT DATE(fecha_emision) AS fecha, serie, folio, cliente_nombre, estatus, moneda, total FROM facturas'
            . ($params ? " WHERE fecha_emision >= ? AND fecha_emision <= CONCAT(?, ' 23:59:59.999999')" : '')
            . ' ORDER BY fecha_emision DESC, id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        while ($registro = $stmt->fetch()) {
            $rows[] = [$registro['fecha'], $registro['serie'] . '-' . $registro['folio'], $registro['cliente_nombre'],
                $registro['estatus'], $registro['moneda'], $money($registro['total'])];
        }
        $filename = 'reporte-facturacion.pdf';
    }
    $summary = 'Registros: ' . count($rows);
}

$pdf = ReportPdf::render($title, $scope, $summary, $columns, $rows);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $pdf;

function esFechaDeReporte($value): bool
{
    if (!is_string($value) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
        return false;
    }
    [$year, $month, $day] = explode('-', $value);
    return (int)$year >= 1000 && checkdate((int)$month, (int)$day, (int)$year);
}
