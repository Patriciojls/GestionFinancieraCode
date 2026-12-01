<?php
// DeudaController.php — recibe los formularios de Deudas (crear, abonar, eliminar)
session_start();
require_once '../config/mensajes.php';
require_once '../models/Deuda.php';

$destino = '../views/demo-cruds/azrielcrud.php';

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
    $deudaModel = new Deuda();

    if ($accion == 'crear') {
        $nombre = trim($_POST['nombre']);
        $monto = trim($_POST['monto_total']);
        $tasa = trim($_POST['tasa_interes_anual']);
        $pago = trim($_POST['pago_mensual']);
        $fecha = trim($_POST['fecha_inicio']);

        // Validación en el servidor
        if (strlen($nombre) < 3 || strlen($nombre) > 100) {
            avisar('error', 'El nombre debe tener entre 3 y 100 caracteres.', $destino);
        }
        if (!is_numeric($monto) || $monto <= 0 || $monto > 99999999.99) {
            avisar('error', 'Escribe un monto total mayor a 0.', $destino);
        }
        if (!is_numeric($tasa) || $tasa < 0 || $tasa > 100) {
            avisar('error', 'Escribe una tasa de interés entre 0 y 100.', $destino);
        }
        if (!is_numeric($pago) || $pago <= 0 || $pago > 99999999.99) {
            avisar('error', 'Escribe un pago mensual mayor a 0.', $destino);
        }
        if ($fecha == '' || strtotime($fecha) === false) {
            avisar('error', 'Escribe una fecha de inicio válida.', $destino);
        }

        $deudaModel->crear($idUsuario, $nombre, $monto, $tasa, $pago, $fecha);
        avisar('exito', 'Deuda registrada correctamente.', $destino);

    } elseif ($accion == 'abonar') {
        $id = $_POST['id_deuda'];
        $abono = trim($_POST['abono']);

        $deuda = $deudaModel->obtenerPorId($id, $idUsuario);
        if (!$deuda) {
            avisar('error', 'La deuda no existe.', $destino);
        }
        if (!is_numeric($abono) || $abono <= 0) {
            avisar('error', 'Escribe un abono mayor a 0.', $destino);
        }
        if ($abono > $deuda['saldo_pendiente']) {
            avisar('error', 'El abono no puede ser mayor al saldo pendiente.', $destino);
        }

        $deudaModel->abonar($id, $idUsuario, $abono);
        avisar('exito', 'Pago registrado correctamente.', $destino);

    } elseif ($accion == 'eliminar') {
        $id = $_POST['id_deuda'];
        if (!$deudaModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'La deuda no existe.', $destino);
        }
        $deudaModel->eliminar($id, $idUsuario);
        avisar('exito', 'Deuda eliminada correctamente.', $destino);
    }

    header('Location: ' . $destino);
    exit;

} catch (PDOException $e) {
    error_log('DeudaController: ' . $e->getMessage());
    avisar('error', 'Ocurrió un error en el servidor. Intenta más tarde.', $destino);
}
