<?php
/**
 * IngresoController — API JSON del módulo de Ingresos.
 *   GET  ?accion=listar                     -> lista + resumen
 *   POST accion=crear|actualizar|eliminar   -> requiere cabecera X-CSRF-Token
 * Todas las operaciones se limitan al usuario de la sesión.
 */
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../models/Ingreso.php';

$idUsuario = iniciarApi();
$accion    = $_REQUEST['accion'] ?? '';

try {
    $modelo = new Ingreso();

    switch ($accion) {

        case 'listar':
            exigirMetodo('GET');
            responder(200, [
                'exito'    => true,
                'ingresos' => $modelo->obtenerPorUsuario($idUsuario),
                'resumen'  => $modelo->resumen($idUsuario),
            ]);

        case 'crear':
            exigirMetodo('POST');
            [$errores, $d] = validarMovimiento($_POST, Ingreso::CATEGORIAS, 'fuente');
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $id = $modelo->crear($idUsuario, $d['monto'], $d['fecha'], $d['categoria'], $d['descripcion']);
            responder(201, ['exito' => true, 'mensaje' => 'Ingreso agregado correctamente.', 'id' => $id]);

        case 'actualizar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_ingreso'] ?? 0);
            if ($id <= 0 || !$modelo->obtenerPorId($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'El ingreso no existe.']);
            }
            [$errores, $d] = validarMovimiento($_POST, Ingreso::CATEGORIAS, 'fuente');
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $modelo->actualizar($id, $idUsuario, $d['monto'], $d['fecha'], $d['categoria'], $d['descripcion']);
            responder(200, ['exito' => true, 'mensaje' => 'Ingreso actualizado correctamente.']);

        case 'eliminar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_ingreso'] ?? 0);
            if ($id <= 0 || !$modelo->obtenerPorId($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'El ingreso no existe.']);
            }
            $modelo->eliminar($id, $idUsuario);
            responder(200, ['exito' => true, 'mensaje' => 'Ingreso eliminado correctamente.']);

        default:
            responder(400, ['exito' => false, 'mensaje' => 'Acción no válida.']);
    }
} catch (Throwable $e) {
    error_log('IngresoController: ' . $e->getMessage());
    responder(500, ['exito' => false, 'mensaje' => 'Ocurrió un error en el servidor. Intenta más tarde.']);
}
