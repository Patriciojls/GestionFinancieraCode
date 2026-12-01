<?php
/**
 * api.php — utilidades compartidas por los controladores JSON de cada módulo
 * (Ingresos, Egresos, ...): sesión, CSRF, respuestas y validación de movimientos.
 */

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Largo en caracteres; no depende de que la extensión mbstring esté activa
function longitud(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
}

/** Quita comas/espacios y comprueba que sea un número con máximo 2 decimales. Devuelve null si no es válido. */
function numeroValido(string $texto, float $maximo, bool $permitirCero = false): ?float
{
    $t = str_replace(',', '', trim($texto));
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $t)) return null;
    $n = (float) $t;
    if ($n > $maximo) return null;
    if ($n == 0 && !$permitirCero) return null;
    return $n;
}

/**
 * Inicia la sesión, envía cabeceras JSON y exige usuario autenticado.
 * Toda petición POST debe traer la cabecera X-CSRF-Token válida.
 * Devuelve el id del usuario de la sesión.
 */
function iniciarApi(): int
{
    session_start();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    if (!isset($_SESSION['id_usuario'])) {
        responder(401, ['exito' => false, 'sesion_expirada' => true, 'mensaje' => 'Tu sesión expiró. Inicia sesión de nuevo.']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
            responder(403, ['exito' => false, 'mensaje' => 'Solicitud no autorizada. Recarga la página.']);
        }
    }

    return (int) $_SESSION['id_usuario'];
}

function exigirMetodo(string $esperado): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $esperado) {
        responder(405, ['exito' => false, 'mensaje' => 'Método no permitido.']);
    }
}

/**
 * Valida un movimiento (monto, fecha, categoría, descripción).
 * Devuelve [errores por campo, datos limpios].
 */
function validarMovimiento(array $in, array $categoriasValidas, string $nombreCategoria): array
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
        $errores['categoria'] = "Selecciona una $nombreCategoria.";
    } elseif (!in_array($categoria, $categoriasValidas, true)) {
        $errores['categoria'] = "La $nombreCategoria seleccionada no es válida.";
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
