<?php
// GastoController.php — recibe los formularios de Egresos (crear, actualizar, eliminar)
session_start();
require_once '../config/mensajes.php';
require_once '../models/Gasto.php';

$destino = '../views/demo-cruds/egresoscrud.php';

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
    $gastoModel = new Gasto();

    if ($accion == 'crear' || $accion == 'actualizar') {
        $monto = trim($_POST['monto']);
        $fecha = trim($_POST['fecha']);
        $categoria = trim($_POST['categoria']);
        $descripcion = trim($_POST['descripcion']);

        // Validación en el servidor
        if (!is_numeric($monto) || $monto <= 0 || $monto > 99999999.99) {
            avisar('error', 'Escribe un monto válido mayor a 0.', $destino);
        }
        if ($fecha == '' || strtotime($fecha) === false) {
            avisar('error', 'Escribe una fecha válida.', $destino);
        }
        if (!array_key_exists($categoria, $gastoModel->categorias)) {
            avisar('error', 'Selecciona una categoría válida.', $destino);
        }
        if (strlen($descripcion) > 255) {
            avisar('error', 'La descripción no puede pasar de 255 caracteres.', $destino);
        }

        if ($accion == 'crear') {
            $gastoModel->crear($idUsuario, $monto, $fecha, $categoria, $descripcion);
            avisar('exito', 'Egreso agregado correctamente.', $destino);
        }

        $id = $_POST['id_gasto'];
        if (!$gastoModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'El egreso no existe.', $destino);
        }
        $gastoModel->actualizar($id, $idUsuario, $monto, $fecha, $categoria, $descripcion);
        avisar('exito', 'Egreso actualizado correctamente.', $destino);

    } elseif ($accion == 'eliminar') {
        $id = $_POST['id_gasto'];
        if (!$gastoModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'El egreso no existe.', $destino);
        }
        $gastoModel->eliminar($id, $idUsuario);
        avisar('exito', 'Egreso eliminado correctamente.', $destino);
    }

    header('Location: ' . $destino);
    exit;

} catch (PDOException $e) {
    error_log('GastoController: ' . $e->getMessage());
    avisar('error', 'Ocurrió un error en el servidor. Intenta más tarde.', $destino);
}
