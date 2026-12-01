<?php
/**
 * TestimonioController — API JSON de Testimonios.
 *   GET  ?accion=listar | POST accion=crear | actualizar | eliminar
 * Los POST requieren la cabecera X-CSRF-Token. Todo se limita al usuario de la sesión.
 */
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../models/Testimonio.php';

$idUsuario = iniciarApi();
$accion    = $_REQUEST['accion'] ?? '';

/** Valida comentario (10-1000 caracteres) y calificación (1 a 5). */
function validarTestimonio(array $in): array
{
    $errores = [];
    $comentario = trim((string) ($in['comentario'] ?? ''));
    if ($comentario === '') {
        $errores['comentario'] = 'El testimonio es obligatorio.';
    } elseif (longitud($comentario) < 10 || longitud($comentario) > 1000) {
        $errores['comentario'] = 'El testimonio debe tener entre 10 y 1000 caracteres.';
    }

    $califTxt = trim((string) ($in['calificacion'] ?? ''));
    if ($califTxt === '') {
        $errores['calificacion'] = 'Selecciona una calificación.';
    } elseif (!preg_match('/^[1-5]$/', $califTxt)) {
        $errores['calificacion'] = 'La calificación debe ser de 1 a 5.';
    }
    return [$errores, ['comentario' => $comentario, 'calificacion' => (int) $califTxt]];
}

try {
    $modelo = new Testimonio();

    switch ($accion) {
        case 'listar':
            exigirMetodo('GET');
            responder(200, ['exito' => true, 'testimonios' => $modelo->obtenerPorUsuario($idUsuario)]);

        case 'crear':
            exigirMetodo('POST');
            [$errores, $d] = validarTestimonio($_POST);
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $id = $modelo->crear($idUsuario, $d['comentario'], $d['calificacion']);
            responder(201, ['exito' => true, 'mensaje' => 'Testimonio guardado correctamente.', 'id' => $id]);

        case 'actualizar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_testimonio'] ?? 0);
            if ($id <= 0 || !$modelo->existe($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'El testimonio no existe.']);
            }
            [$errores, $d] = validarTestimonio($_POST);
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $modelo->actualizar($id, $idUsuario, $d['comentario'], $d['calificacion']);
            responder(200, ['exito' => true, 'mensaje' => 'Testimonio actualizado correctamente.']);

        case 'eliminar':
            exigirMetodo('POST');
            $id = (int) ($_POST['id_testimonio'] ?? 0);
            if ($id <= 0 || !$modelo->existe($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'El testimonio no existe.']);
            }
            $modelo->eliminar($id, $idUsuario);
            responder(200, ['exito' => true, 'mensaje' => 'Testimonio eliminado correctamente.']);

        default:
            responder(400, ['exito' => false, 'mensaje' => 'Acción no válida.']);
    }
} catch (Throwable $e) {
    error_log('TestimonioController: ' . $e->getMessage());
    responder(500, ['exito' => false, 'mensaje' => 'Ocurrió un error en el servidor. Intenta más tarde.']);
}
