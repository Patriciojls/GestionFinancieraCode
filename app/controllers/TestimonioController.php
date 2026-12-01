<?php
// TestimonioController.php — recibe los formularios de Testimonios (crear, actualizar, eliminar)
session_start();
require_once '../config/mensajes.php';
require_once '../models/Testimonio.php';

$destino = '../views/demo-cruds/patriciocrud.php';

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
    $testimonioModel = new Testimonio();

    if ($accion == 'crear' || $accion == 'actualizar') {
        $comentario = trim($_POST['comentario']);
        $calificacion = trim($_POST['calificacion']);

        // Validación en el servidor
        if (strlen($comentario) < 10 || strlen($comentario) > 1000) {
            avisar('error', 'El testimonio debe tener entre 10 y 1000 caracteres.', $destino);
        }
        if (!preg_match('/^[1-5]$/', $calificacion)) {
            avisar('error', 'La calificación debe ser de 1 a 5.', $destino);
        }

        if ($accion == 'crear') {
            $testimonioModel->crear($idUsuario, $comentario, $calificacion);
            avisar('exito', 'Testimonio guardado correctamente.', $destino);
        }

        $id = $_POST['id_testimonio'];
        if (!$testimonioModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'El testimonio no existe.', $destino);
        }
        $testimonioModel->actualizar($id, $idUsuario, $comentario, $calificacion);
        avisar('exito', 'Testimonio actualizado correctamente.', $destino);

    } elseif ($accion == 'eliminar') {
        $id = $_POST['id_testimonio'];
        if (!$testimonioModel->obtenerPorId($id, $idUsuario)) {
            avisar('error', 'El testimonio no existe.', $destino);
        }
        $testimonioModel->eliminar($id, $idUsuario);
        avisar('exito', 'Testimonio eliminado correctamente.', $destino);
    }

    header('Location: ' . $destino);
    exit;

} catch (PDOException $e) {
    error_log('TestimonioController: ' . $e->getMessage());
    avisar('error', 'Ocurrió un error en el servidor. Intenta más tarde.', $destino);
}
