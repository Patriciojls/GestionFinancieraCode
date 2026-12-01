<?php
// ContactoController.php — recibe el formulario de contacto de la portada (index.html)
require_once '../models/Contacto.php';

$nombre = trim($_POST['nombre']);
$correo = trim($_POST['correo']);
$telefono = trim($_POST['telefono']);
$mensaje = trim($_POST['mensaje']);

// Validación en el servidor
$error = '';
if ($nombre == '' || strlen($nombre) < 3 || strlen($nombre) > 100) {
    $error = 'nombre';
} elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $error = 'correo';
} elseif ($telefono != '' && !preg_match('/^[0-9]{10}$/', $telefono)) {
    $error = 'telefono';
} elseif (strlen($mensaje) < 10 || strlen($mensaje) > 500) {
    $error = 'mensaje';
}

if ($error != '') {
    header('Location: ../views/index.html?contacto=error#contacto');
    exit;
}

try {
    $contactoModel = new Contacto();
    $contactoModel->guardar($nombre, $correo, $telefono, $mensaje);
    header('Location: ../views/index.html?contacto=ok#contacto');
} catch (PDOException $e) {
    header('Location: ../views/index.html?contacto=error#contacto');
}
exit;
