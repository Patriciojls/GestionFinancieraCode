<?php
/**
 * MetaController — API JSON del módulo de Metas de ahorro.
 *   GET  ?accion=listar                  -> metas del usuario
 *   POST accion=crear                    -> meta nueva (empieza con 0 ahorrado)
 *   POST accion=actualizar               -> cambia nombre, objetivo, ahorrado y fecha
 *   POST accion=eliminar                 -> borra una meta
 * Los POST requieren la cabecera X-CSRF-Token. Todo se limita al usuario de la sesión.
 */
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../models/Meta.php';

$idUsuario = iniciarApi();
$accion    = $_REQUEST['accion'] ?? '';

/**
 * Valida los datos de una meta. Devuelve [errores por campo, datos limpios].
 * Si $conAhorrado es true (al editar) también valida el monto ahorrado.
 */
function validarMeta(array $in, bool $conAhorrado): array
{
    $errores = [];

    $nombre = trim((string) ($in['nombre'] ?? ''));
    if ($nombre === '') {
        $errores['nombre'] = 'El nombre de la meta es obligatorio.';
    } elseif (longitud($nombre) < 3 || longitud($nombre) > 255) {
        $errores['nombre'] = 'El nombre debe tener entre 3 y 255 caracteres.';
    }

    $objetivoTxt = trim((string) ($in['monto_objetivo'] ?? ''));
    $objetivo = numeroValido($objetivoTxt, 99999999.99);
    if ($objetivoTxt === '') {
        $errores['monto_objetivo'] = 'El monto objetivo es obligatorio.';
    } elseif ($objetivo === null) {
        $errores['monto_objetivo'] = 'Escribe un monto mayor a 0 (máximo 2 decimales).';
    }

    $ahorrado = 0.0;
    if ($conAhorrado) {
        $ahorradoTxt = trim((string) ($in['monto_actual_ahorrado'] ?? ''));
        $a = numeroValido($ahorradoTxt, 99999999.99, true);
        if ($ahorradoTxt === '') {
            $errores['monto_actual_ahorrado'] = 'El monto ahorrado es obligatorio (puede ser 0).';
        } elseif ($a === null) {
            $errores['monto_actual_ahorrado'] = 'Escribe un monto de 0 o más (máximo 2 decimales).';
        } elseif ($objetivo !== null && $a > $objetivo) {
            $errores['monto_actual_ahorrado'] = 'Lo ahorrado no puede ser mayor al monto objetivo.';
        } else {
            $ahorrado = $a;
        }
    }

    $fecha = trim((string) ($in['fecha_limite'] ?? ''));
    $f = DateTime::createFromFormat('Y-m-d', $fecha);
    if ($fecha === '') {
        $errores['fecha_limite'] = 'La fecha límite es obligatoria.';
    } elseif (!$f || $f->format('Y-m-d') !== $fecha) {
        $errores['fecha_limite'] = 'Escribe una fecha válida.';
    }

    return [$errores, [
        'nombre'   => $nombre,
        'objetivo' => (float) $objetivo,
        'ahorrado' => $ahorrado,
        'fecha'    => $fecha,
    ]];
}

try {
    $modelo = new Meta();

    switch ($accion) {

        case 'listar':
            exigirMetodo('GET');
            responder(200, ['exito' => true, 'metas' => $modelo->obtenerPorUsuario($idUsuario)]);

        case 'crear':
            exigirMetodo('POST');
            [$errores, $d] = validarMeta($_POST, false);
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $id = $modelo->crear($idUsuario, $d['nombre'], $d['objetivo'], $d['fecha']);
            responder(201, ['exito' => true, 'mensaje' => 'Meta guardada correctamente.', 'id' => $id]);

        case 'actualizar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_meta'] ?? 0);
            if ($id <= 0 || !$modelo->obtenerPorId($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'La meta no existe.', 'errores' => ['id_meta' => 'Selecciona una meta válida.']]);
            }
            [$errores, $d] = validarMeta($_POST, true);
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $modelo->actualizar($id, $idUsuario, $d['nombre'], $d['objetivo'], $d['ahorrado'], $d['fecha']);
            responder(200, ['exito' => true, 'mensaje' => 'Meta actualizada correctamente.']);

        case 'eliminar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_meta'] ?? 0);
            if ($id <= 0 || !$modelo->obtenerPorId($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'La meta no existe.']);
            }
            $modelo->eliminar($id, $idUsuario);
            responder(200, ['exito' => true, 'mensaje' => 'Meta eliminada correctamente.']);

        default:
            responder(400, ['exito' => false, 'mensaje' => 'Acción no válida.']);
    }
} catch (Throwable $e) {
    error_log('MetaController: ' . $e->getMessage());
    responder(500, ['exito' => false, 'mensaje' => 'Ocurrió un error en el servidor. Intenta más tarde.']);
}
