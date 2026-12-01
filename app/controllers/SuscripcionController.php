<?php
/**
 * SuscripcionController — API JSON del módulo de Suscripción.
 *   GET  ?accion=listar     -> planes, suscripción activa e historial
 *   POST accion=guardar     -> contrata un plan (o cambia el actual)
 *   POST accion=cancelar    -> cancela la suscripción activa
 * Los POST requieren la cabecera X-CSRF-Token. Todo se limita al usuario de la sesión.
 */
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../models/Suscripcion.php';

$idUsuario = iniciarApi();
$accion    = $_REQUEST['accion'] ?? '';

const METODOS_PAGO = ['Tarjeta', 'PayPal', 'OXXO'];

try {
    $modelo = new Suscripcion();

    switch ($accion) {

        case 'listar':
            exigirMetodo('GET');
            responder(200, [
                'exito'     => true,
                'planes'    => $modelo->planes(),
                'historial' => $modelo->historial($idUsuario),
            ]);

        case 'guardar':
            exigirMetodo('POST');
            $errores = [];

            $idPlan = (int) ($_POST['id_membresia'] ?? 0);
            $plan   = $idPlan > 0 ? $modelo->plan($idPlan) : null;
            if (trim((string) ($_POST['id_membresia'] ?? '')) === '') {
                $errores['id_membresia'] = 'Selecciona un plan.';
            } elseif (!$plan) {
                $errores['id_membresia'] = 'El plan seleccionado no existe.';
            }

            $metodo = trim((string) ($_POST['metodo_pago'] ?? ''));
            if ($metodo === '') {
                $errores['metodo_pago'] = 'Selecciona un método de pago.';
            } elseif (!in_array($metodo, METODOS_PAGO, true)) {
                $errores['metodo_pago'] = 'Método de pago no válido.';
            }

            if (!$errores) {
                $activa = $modelo->activa($idUsuario);
                if ($activa && (int) $activa['id_membresia'] === $idPlan) {
                    $errores['id_membresia'] = 'Ya tienes este plan. Elige otro para cambiarlo.';
                }
            }
            if ($errores) responder(422, ['exito' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);

            $cambio = $modelo->activa($idUsuario) !== null;
            $id = $modelo->contratar($idUsuario, $plan, $metodo);
            responder(201, [
                'exito'   => true,
                'mensaje' => $cambio ? 'Plan actualizado correctamente.' : 'Plan contratado correctamente.',
                'id'      => $id,
            ]);

        case 'cancelar':
            exigirMetodo('POST');
            if (!$modelo->activa($idUsuario)) {
                responder(404, ['exito' => false, 'mensaje' => 'No tienes una suscripción activa.']);
            }
            $modelo->cancelar($idUsuario);
            responder(200, ['exito' => true, 'mensaje' => 'Suscripción cancelada correctamente.']);

        default:
            responder(400, ['exito' => false, 'mensaje' => 'Acción no válida.']);
    }
} catch (Throwable $e) {
    error_log('SuscripcionController: ' . $e->getMessage());
    responder(500, ['exito' => false, 'mensaje' => 'Ocurrió un error en el servidor. Intenta más tarde.']);
}
