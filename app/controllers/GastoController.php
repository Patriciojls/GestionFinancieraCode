<?php
/**
 * GastoController — API JSON del módulo de Egresos (tabla GASTO_PERSONAL).
 *   GET  ?accion=listar                     -> lista + resumen
 *   POST accion=crear|actualizar|eliminar   -> requiere cabecera X-CSRF-Token
 * Todas las operaciones se limitan al usuario de la sesión.
 */
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../models/Gasto.php';

$idUsuario = iniciarApi();
$accion    = $_REQUEST['accion'] ?? '';

try {
    $modelo = new Gasto();

    switch ($accion) {

        case 'listar':
            exigirMetodo('GET');
            responder(200, [
                'exito'    => true,
                'egresos' => $modelo->obtenerPorUsuario($idUsuario),
                'resumen'  => $modelo->resumen($idUsuario),
            ]);

        case 'crear':
            exigirMetodo('POST');
            [$errores, $d] = validarMovimiento($_POST, Gasto::CATEGORIAS, 'categoría');
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $id = $modelo->crear($idUsuario, $d['monto'], $d['fecha'], $d['categoria'], $d['descripcion']);
            responder(201, ['exito' => true, 'mensaje' => 'Egreso agregado correctamente.', 'id' => $id]);

        case 'actualizar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_gasto'] ?? 0);
            if ($id <= 0 || !$modelo->obtenerPorId($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'El egreso no existe.']);
            }
            [$errores, $d] = validarMovimiento($_POST, Gasto::CATEGORIAS, 'categoría');
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $modelo->actualizar($id, $idUsuario, $d['monto'], $d['fecha'], $d['categoria'], $d['descripcion']);
            responder(200, ['exito' => true, 'mensaje' => 'Egreso actualizado correctamente.']);

        case 'eliminar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_gasto'] ?? 0);
            if ($id <= 0 || !$modelo->obtenerPorId($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'El egreso no existe.']);
            }
            $modelo->eliminar($id, $idUsuario);
            responder(200, ['exito' => true, 'mensaje' => 'Egreso eliminado correctamente.']);

        default:
            responder(400, ['exito' => false, 'mensaje' => 'Acción no válida.']);
    }
} catch (Throwable $e) {
    error_log('GastoController: ' . $e->getMessage());
    responder(500, ['exito' => false, 'mensaje' => 'Ocurrió un error en el servidor. Intenta más tarde.']);
}
