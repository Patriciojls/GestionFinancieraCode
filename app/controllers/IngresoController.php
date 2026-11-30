<?php
/**
 * IngresoController — API JSON del módulo de Ingresos.
 *   GET  ?accion=listar                     -> lista + resumen
 *   POST accion=crear|actualizar|eliminar   -> requiere cabecera X-CSRF-Token
 * Todas las operaciones se limitan al usuario de la sesión.
 */
require_once __DIR__ . '/../models/Ingreso.php';

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// ----- 1) Sesión -----
if (!isset($_SESSION['id_usuario'])) {
    responder(401, ['exito' => false, 'sesion_expirada' => true, 'mensaje' => 'Tu sesión expiró. Inicia sesión de nuevo.']);
}
$idUsuario = (int) $_SESSION['id_usuario'];
$metodo    = $_SERVER['REQUEST_METHOD'];
$accion    = $_REQUEST['accion'] ?? '';

// ----- 2) CSRF en toda operación que modifica datos -----
if ($metodo === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        responder(403, ['exito' => false, 'mensaje' => 'Solicitud no autorizada. Recarga la página.']);
    }
}

// Largo en caracteres; no depende de que la extensión mbstring esté activa
function longitud(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
}

// ----- 3) Validación en servidor (repite la del cliente) -----
function validarIngreso(array $in): array
{
    $errores = [];

    $monto = str_replace(',', '', trim((string) ($in['monto'] ?? '')));
    if ($monto === '') {
        $errores['monto'] = 'El monto es obligatorio.';
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $monto) || (float) $monto <= 0) {
        $errores['monto'] = 'Escribe un monto mayor a 0 (máximo 2 decimales).';
    } elseif ((float) $monto > 99999999.99) {
        $errores['monto'] = 'El monto es demasiado grande.';
    }

    $fecha = trim((string) ($in['fecha'] ?? ''));
    $f = DateTime::createFromFormat('Y-m-d', $fecha);
    if ($fecha === '') {
        $errores['fecha'] = 'La fecha es obligatoria.';
    } elseif (!$f || $f->format('Y-m-d') !== $fecha) {
        $errores['fecha'] = 'Escribe una fecha válida.';
    }

    $categoria = trim((string) ($in['categoria'] ?? ''));
    if ($categoria === '') {
        $errores['categoria'] = 'Selecciona una fuente.';
    } elseif (!in_array($categoria, Ingreso::CATEGORIAS, true)) {
        $errores['categoria'] = 'La fuente seleccionada no es válida.';
    }

    $descripcion = trim((string) ($in['descripcion'] ?? ''));
    if (longitud($descripcion) > 255) {
        $errores['descripcion'] = 'La descripción no puede pasar de 255 caracteres.';
    }

    return [$errores, [
        'monto'       => (float) $monto,
        'fecha'       => $fecha,
        'categoria'   => $categoria,
        'descripcion' => $descripcion === '' ? null : $descripcion,
    ]];
}

try {
    $modelo = new Ingreso();

    switch ($accion) {

        case 'listar':
            if ($metodo !== 'GET') responder(405, ['exito' => false, 'mensaje' => 'Método no permitido.']);
            responder(200, [
                'exito'    => true,
                'ingresos' => $modelo->obtenerPorUsuario($idUsuario),
                'resumen'  => $modelo->resumen($idUsuario),
            ]);

        case 'crear':
            if ($metodo !== 'POST') responder(405, ['exito' => false, 'mensaje' => 'Método no permitido.']);
            [$errores, $d] = validarIngreso($_POST);
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $id = $modelo->crear($idUsuario, $d['monto'], $d['fecha'], $d['categoria'], $d['descripcion']);
            responder(201, ['exito' => true, 'mensaje' => 'Ingreso agregado correctamente.', 'id' => $id]);

        case 'actualizar':
            if ($metodo !== 'POST') responder(405, ['exito' => false, 'mensaje' => 'Método no permitido.']);
            $id = (int) ($_POST['id_ingreso'] ?? 0);
            if ($id <= 0 || !$modelo->obtenerPorId($id, $idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'El ingreso no existe.']);
            }
            [$errores, $d] = validarIngreso($_POST);
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
            $modelo->actualizar($id, $idUsuario, $d['monto'], $d['fecha'], $d['categoria'], $d['descripcion']);
            responder(200, ['exito' => true, 'mensaje' => 'Ingreso actualizado correctamente.']);

        case 'eliminar':
            if ($metodo !== 'POST') responder(405, ['exito' => false, 'mensaje' => 'Método no permitido.']);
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
