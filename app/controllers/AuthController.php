<?php
// AuthController.php — recibe los formularios de login, registro y logout
session_start();
require_once '../models/Usuario.php';

$accion = '';
if (isset($_POST['accion'])) {
    $accion = $_POST['accion'];
}

if ($accion == 'login') {
    $correo = trim($_POST['correo']);
    $password = $_POST['password'];

    // Validación en el servidor
    if ($correo == '' || $password == '') {
        avisar('error', 'Completa todos los campos', '../views/login.php');
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        avisar('error', 'Escribe un correo válido', '../views/login.php');
    }

    try {
        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->verificarLogin($correo, $password);
    } catch (PDOException $e) {
        avisar('error', 'No se pudo iniciar sesión. Intenta más tarde', '../views/login.php');
    }

    if ($usuario) {
        // Guardamos los datos del usuario en la sesión
        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        header('Location: ../views/dashboard.php');
        exit;
    }
    avisar('error', 'Correo o contraseña incorrectos', '../views/login.php');

} elseif ($accion == 'registro') {
    $nombre = trim($_POST['nombre']);
    $correo = trim($_POST['correo']);
    $password = $_POST['password'];
    $confirmar = $_POST['confirmar'];

    // Validación en el servidor
    if ($nombre == '' || $correo == '' || $password == '' || $confirmar == '') {
        avisar('error', 'Completa todos los campos', '../views/registro.php');
    }
    if (strlen($nombre) < 3 || strlen($nombre) > 100) {
        avisar('error', 'El nombre debe tener entre 3 y 100 caracteres', '../views/registro.php');
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        avisar('error', 'Escribe un correo válido', '../views/registro.php');
    }
    if (strlen($password) < 8) {
        avisar('error', 'La contraseña debe tener mínimo 8 caracteres', '../views/registro.php');
    }
    if ($password != $confirmar) {
        avisar('error', 'Las contraseñas no coinciden', '../views/registro.php');
    }

    try {
        $usuarioModel = new Usuario();
        $usuarioModel->registrar($nombre, $correo, $password);
        avisar('exito', 'Cuenta creada correctamente. ¡Inicia sesión!', '../views/login.php');
    } catch (PDOException $e) {
        // 23000 = correo repetido (UNIQUE)
        if ($e->getCode() == 23000) {
            avisar('error', 'El correo ya está registrado', '../views/registro.php');
        }
        avisar('error', 'No se pudo crear la cuenta. Intenta más tarde', '../views/registro.php');
    }

} elseif ($accion == 'logout') {
    // 1) Vaciar las variables de sesión
    session_unset();
    // 2) Destruir la sesión en el servidor
    session_destroy();
    // 3) Caducar la cookie en el navegador
    setcookie(session_name(), '', time() - 3600, '/');
    header('Location: ../views/login.php');
    exit;

} else {
    header('Location: ../views/login.php');
    exit;
}

// Guarda el mensaje en la sesión y regresa a la página indicada
function avisar($tipo, $mensaje, $destino)
{
    $_SESSION['tipo'] = $tipo;
    $_SESSION['mensaje'] = $mensaje;
    header('Location: ' . $destino);
    exit;
}
