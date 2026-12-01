<?php
/**
 * ResumenController — datos del dashboard (solo lectura).
 *   GET ?accion=resumen -> totales del mes, deuda pendiente y avance de metas del usuario.
 */
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../config/ConexionBDPDO.php';

$idUsuario = iniciarApi();
exigirMetodo('GET');

try {
    $db = (new ConexionBD())->getConexion();

    // Suma de una tabla de movimientos dentro del mes actual
    $sumaMes = function (string $tabla) use ($db, $idUsuario): float {
        $stmt = $db->prepare("SELECT COALESCE(SUM(monto), 0) FROM $tabla
                              WHERE id_usuario = :u
                                AND YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE())");
        $stmt->execute([':u' => $idUsuario]);
        return (float) $stmt->fetchColumn();
    };
    $ingresos = $sumaMes('INGRESO');
    $egresos  = $sumaMes('GASTO_PERSONAL');

    $stmt = $db->prepare("SELECT COALESCE(SUM(saldo_pendiente), 0) FROM DEUDA WHERE id_usuario = :u");
    $stmt->execute([':u' => $idUsuario]);
    $deuda = (float) $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT descripcion AS nombre, monto_objetivo, monto_actual_ahorrado, fecha_limite
                          FROM META WHERE id_usuario = :u ORDER BY fecha_limite ASC, id_meta ASC LIMIT 5");
    $stmt->execute([':u' => $idUsuario]);

    responder(200, [
        'exito'    => true,
        'ingresos' => $ingresos,
        'egresos'  => $egresos,
        'balance'  => $ingresos - $egresos,
        'deuda'    => $deuda,
        'metas'    => $stmt->fetchAll(),
    ]);
} catch (Throwable $e) {
    error_log('ResumenController: ' . $e->getMessage());
    responder(500, ['exito' => false, 'mensaje' => 'Ocurrió un error en el servidor. Intenta más tarde.']);
}
