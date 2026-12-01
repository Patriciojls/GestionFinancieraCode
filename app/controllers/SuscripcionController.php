<?php
// SuscripcionController.php — recibe los formularios de Suscripción (guardar plan y cancelar)
session_start();
require_once '../config/mensajes.php';
require_once '../models/Suscripcion.php';

$destino = '../views/demo-cruds/valentincrud.php';

// Protección: sin sesión se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../views/login.php');
    exit;
}

$idUsuario = $_SESSION['id_usuario'];
$accion = '';
if (isset($_POST['accion'])) {
    $accion = $_POST['accion'];
}

try {
    $suscripcionModel = new Suscripcion();

    if ($accion == 'guardar') {
        $idPlan = trim($_POST['id_membresia']);
        $metodo = trim($_POST['metodo_pago']);

        // Validación en el servidor
        $plan = $suscripcionModel->plan($idPlan);
        if (!$plan) {
            avisar('error', 'Selecciona un plan válido.', $destino);
        }
        if (!in_array($metodo, $suscripcionModel->metodos)) {
            avisar('error', 'Selecciona un método de pago válido.', $destino);
        }

        // Si ya tiene este mismo plan activo, no tiene caso contratarlo otra vez
        $activa = $suscripcionModel->activa($idUsuario);
        if ($activa && $activa['id_membresia'] == $idPlan) {
            avisar('error', 'Ya tienes este plan. Elige otro para cambiarlo.', $destino);
        }

        $suscripcionModel->contratar($idUsuario, $idPlan, $plan['duracion_meses'], $metodo);
        if ($activa) {
            avisar('exito', 'Plan actualizado correctamente.', $destino);
        }
        avisar('exito', 'Plan contratado correctamente.', $destino);

    } elseif ($accion == 'cancelar') {
        if (!$suscripcionModel->activa($idUsuario)) {
            avisar('error', 'No tienes una suscripción activa.', $destino);
        }
        $suscripcionModel->cancelar($idUsuario);
        avisar('exito', 'Suscripción cancelada correctamente.', $destino);
    }

    header('Location: ' . $destino);
    exit;

} catch (PDOException $e) {
    error_log('SuscripcionController: ' . $e->getMessage());
    avisar('error', 'Ocurrió un error en el servidor. Intenta más tarde.', $destino);
}
