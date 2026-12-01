<?php
// IngresoController.php — recibe los formularios de Ingresos (crear, actualizar, eliminar)
session_start();
require_once '../config/mensajes.php';
require_once '../models/Ingreso.php';

$destino = '../views/demo-cruds/aldrickcrud.php';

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
    $ingresoModel = new Ingreso();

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
        if (!array_key_exists($categoria, $ingresoModel->categorias)) {
            avisar('error', 'Selecciona una fuente válida.', $destino);
        }
        if (strlen($descripcion) > 255) {
            avisar('error', 'La descripción no puede pasar de 255 caracteres.', $destino);
        }

        if ($accion == 'crear') {
            $ingresoModel->crear($idUsuario, $monto, $fecha, $categoria, $descripcion);
            avisar('exito', 'Ingreso agregado correctamente.', $destino);
        }

        $id = $_POST['id_ingreso'];
        if (!$ingresoModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'El ingreso no existe.', $destino);
        }
        $ingresoModel->actualizar($id, $idUsuario, $monto, $fecha, $categoria, $descripcion);
        avisar('exito', 'Ingreso actualizado correctamente.', $destino);

    } elseif ($accion == 'eliminar') {
        $id = $_POST['id_ingreso'];
        if (!$ingresoModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'El ingreso no existe.', $destino);
        }
        $ingresoModel->eliminar($id, $idUsuario);
        avisar('exito', 'Ingreso eliminado correctamente.', $destino);
    }

    header('Location: ' . $destino);
    exit;

} catch (PDOException $e) {
    error_log('IngresoController: ' . $e->getMessage());
    avisar('error', 'Ocurrió un error en el servidor. Intenta más tarde.', $destino);
}
