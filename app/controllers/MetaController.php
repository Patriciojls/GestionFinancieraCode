<?php
// MetaController.php — recibe los formularios de Metas (crear, actualizar, eliminar)
session_start();
require_once '../config/mensajes.php';
require_once '../models/Meta.php';

$destino = '../views/demo-cruds/anitacrud.php';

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
    $metaModel = new Meta();

    if ($accion == 'crear' || $accion == 'actualizar') {
        $nombre = trim($_POST['nombre']);
        $objetivo = trim($_POST['monto_objetivo']);
        $fecha = trim($_POST['fecha_limite']);

        // Validación en el servidor
        if (strlen($nombre) < 3 || strlen($nombre) > 255) {
            avisar('error', 'El nombre debe tener entre 3 y 255 caracteres.', $destino);
        }
        if (!is_numeric($objetivo) || $objetivo <= 0 || $objetivo > 99999999.99) {
            avisar('error', 'Escribe un monto objetivo mayor a 0.', $destino);
        }
        if ($fecha == '' || strtotime($fecha) === false) {
            avisar('error', 'Escribe una fecha límite válida.', $destino);
        }

        if ($accion == 'crear') {
            $metaModel->crear($idUsuario, $nombre, $objetivo, $fecha);
            avisar('exito', 'Meta guardada correctamente.', $destino);
        }

        $id = $_POST['id_meta'];
        $ahorrado = trim($_POST['monto_actual_ahorrado']);
        if (!$metaModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'La meta no existe.', $destino);
        }
        if (!is_numeric($ahorrado) || $ahorrado < 0) {
            avisar('error', 'Escribe un monto ahorrado de 0 o más.', $destino);
        }
        if ($ahorrado > $objetivo) {
            avisar('error', 'Lo ahorrado no puede ser mayor al monto objetivo.', $destino);
        }
        $metaModel->actualizar($id, $idUsuario, $nombre, $objetivo, $ahorrado, $fecha);
        avisar('exito', 'Meta actualizada correctamente.', $destino);

    } elseif ($accion == 'eliminar') {
        $id = $_POST['id_meta'];
        if (!$metaModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'La meta no existe.', $destino);
        }
        $metaModel->eliminar($id, $idUsuario);
        avisar('exito', 'Meta eliminada correctamente.', $destino);
    }

    header('Location: ' . $destino);
    exit;

} catch (PDOException $e) {
    error_log('MetaController: ' . $e->getMessage());
    avisar('error', 'Ocurrió un error en el servidor. Intenta más tarde.', $destino);
}
