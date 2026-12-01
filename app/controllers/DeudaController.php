<?php
/**
 * DeudaController — API JSON del módulo de Deudas.
 *   GET  ?accion=listar                 -> lista de deudas del usuario
 *   POST accion=crear                   -> registra una deuda nueva
 *   POST accion=abonar                  -> registra un pago (resta al saldo)
 *   POST accion=eliminar                -> borra una deuda
 * Los POST requieren la cabecera X-CSRF-Token. Todo se limita al usuario de la sesión.
 */
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../models/Deuda.php';

$idUsuario = iniciarApi();
$accion    = $_REQUEST['accion'] ?? '';

/** Quita comas/espacios y comprueba que sea un número positivo con máximo 2 decimales. */
function numeroValido(string $texto, float $maximo, bool $permitirCero = false): ?float
{
    $t = str_replace(',', '', trim($texto));
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $t)) return null;
    $n = (float) $t;
    if ($n > $maximo) return null;
    if ($n == 0 && !$permitirCero) return null;
    return $n;
}

/** Valida los datos de una deuda nueva. Devuelve [errores por campo, datos limpios]. */
function validarDeuda(array $in): array
{
    $errores = [];

    $nombre = trim((string) ($in['nombre'] ?? ''));
    if ($nombre === '') {
        $errores['nombre'] = 'El nombre es obligatorio.';
    } elseif (longitud($nombre) < 3 || longitud($nombre) > 100) {
        $errores['nombre'] = 'El nombre debe tener entre 3 y 100 caracteres.';
    }

    $montoTxt = trim((string) ($in['monto_total'] ?? ''));
    $monto = numeroValido($montoTxt, 99999999.99);
    if ($montoTxt === '') {
        $errores['monto_total'] = 'El monto total es obligatorio.';
    } elseif ($monto === null) {
        $errores['monto_total'] = 'Escribe un monto mayor a 0 (máximo 2 decimales).';
    }

    $tasaTxt = trim((string) ($in['tasa_interes_anual'] ?? ''));
    $tasa = numeroValido($tasaTxt, 100, true);
    if ($tasaTxt === '') {
        $errores['tasa_interes_anual'] = 'La tasa de interés es obligatoria.';
    } elseif ($tasa === null) {
        $errores['tasa_interes_anual'] = 'Escribe una tasa entre 0 y 100 (máximo 2 decimales).';
    }

    $pagoTxt = trim((string) ($in['pago_mensual'] ?? ''));
    $pago = numeroValido($pagoTxt, 99999999.99);
    if ($pagoTxt === '') {
        $errores['pago_mensual'] = 'El pago mensual es obligatorio.';
    } elseif ($pago === null) {
        $errores['pago_mensual'] = 'Escribe un pago mayor a 0 (máximo 2 decimales).';
    }

    $fecha = trim((string) ($in['fecha_inicio'] ?? ''));
    $f = DateTime::createFromFormat('Y-m-d', $fecha);
    if ($fecha === '') {
        $errores['fecha_inicio'] = 'La fecha de inicio es obligatoria.';
    } elseif (!$f || $f->format('Y-m-d') !== $fecha) {
        $errores['fecha_inicio'] = 'Escribe una fecha válida.';
    }

    return [$errores, [
        'nombre' => $nombre,
        'monto'  => (float) $monto,
        'tasa'   => (float) $tasa,
        'pago'   => (float) $pago,
        'fecha'  => $fecha,
    ]];
}

try {
    $modelo = new Deuda();

    switch ($accion) {

        case 'listar':
            exigirMetodo('GET');
            responder(200, ['exito' => true, 'deudas' => $modelo->obtenerPorUsuario($idUsuario)]);

        case 'crear':
            exigirMetodo('POST');
            [$errores, $d] = validarDeuda($_POST);
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $id = $modelo->crear($idUsuario, $d['nombre'], $d['monto'], $d['tasa'], $d['pago'], $d['fecha']);
            responder(201, ['exito' => true, 'mensaje' => 'Deuda registrada correctamente.', 'id' => $id]);

        case 'abonar':
            exigirMetodo('POST');
            $id    = (int) ($_POST['id_deuda'] ?? 0);
            $deuda = $id > 0 ? $modelo->obtenerPorId($id, $idUsuario) : null;
            if (!$deuda) {
                responder(404, ['exito' => false, 'mensaje' => 'La deuda no existe.', 'errores' => ['id_deuda' => 'Selecciona una deuda válida.']]);
            }
            $abonoTxt = trim((string) ($_POST['abono'] ?? ''));
            $abono    = numeroValido($abonoTxt, 99999999.99);
            if ($abonoTxt === '') {
                $error = 'El monto del abono es obligatorio.';
            } elseif ($abono === null) {
                $error = 'Escribe un abono mayor a 0 (máximo 2 decimales).';
            } elseif ($abono > (float) $deuda['saldo_pendiente']) {
                $error = 'El abono no puede ser mayor al saldo pendiente.';
            } else {
                $error = '';
            }
            if ($error !== '') responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => ['abono' => $error]]);

            $modelo->abonar($id, $idUsuario, $abono);
            $nuevo = $modelo->obtenerPorId($id, $idUsuario);
            responder(200, [
                'exito'   => true,
                'mensaje' => 'Pago registrado correctamente.',
                'saldo'   => (float) $nuevo['saldo_pendiente'],
            ]);

        case 'eliminar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_deuda'] ?? 0);
            if ($id <= 0 || !$modelo->obtenerPorId($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'La deuda no existe.']);
            }
            $modelo->eliminar($id, $idUsuario);
            responder(200, ['exito' => true, 'mensaje' => 'Deuda eliminada correctamente.']);

        default:
            responder(400, ['exito' => false, 'mensaje' => 'Acción no válida.']);
    }
} catch (Throwable $e) {
    error_log('DeudaController: ' . $e->getMessage());
    responder(500, ['exito' => false, 'mensaje' => 'Ocurrió un error en el servidor. Intenta más tarde.']);
}
