<?php
require_once __DIR__ . '/../models/Usuario.php';

// Largo en caracteres; no depende de que la extensión mbstring esté activa
function longitud(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
}

class AuthController
{
    private ?Usuario $usuarioModel = null;

    public function __construct()
    {
        // Iniciamos sesión si no está activa para poder mover los mensajes entre páginas
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // El modelo (y su conexión a la BD) se crea solo cuando se necesita:
    // así cerrar sesión funciona aunque la base de datos no responda.
    private function modelo(): Usuario
    {
        if ($this->usuarioModel === null) {
            $this->usuarioModel = new Usuario();
        }
        return $this->usuarioModel;
    }

    /**
     * Punto de entrada: lee "accion" del POST y despacha
     * al método correspondiente de la clase.
     */
    public function manejarPeticion(): void
    {
        // Solo se aceptan peticiones POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('../views/login.php', 'error', 'Acción no válida');
            return;
        }

        $accion = $_POST['accion'] ?? '';

        match ($accion) {
            'login'    => $this->login(),
            'registro' => $this->registro(),
            'logout'   => $this->logout(),
            default    => $this->redirigir('../views/login.php', 'error', 'Acción no válida'),
        };
    }

    private function login(): void
    {
        $correo   = trim($_POST['correo'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($correo === '' || $password === '') {
            $this->redirigir('../views/login.php', 'error', 'Completa todos los campos');
            return;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->redirigir('../views/login.php', 'error', 'Escribe un correo válido');
            return;
        }

        $usuario = $this->modelo()->verificarLogin($correo, $password);

        if ($usuario) {
            // Evita session fixation: nuevo ID de sesión al autenticar
            session_regenerate_id(true);

            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            $_SESSION['nombre']     = $usuario['nombre'];
            
            // Redirección directa al Dashboard al tener éxito
            header("Location: ../views/dashboard.php");
            exit;
        } else {
            $this->redirigir('../views/login.php', 'error', 'Correo o contraseña incorrectos');
        }
    }

    private function registro(): void
    {
        $nombre    = trim($_POST['nombre'] ?? '');
        $correo    = trim($_POST['correo'] ?? '');
        $password  = $_POST['password']  ?? '';
        $confirmar = $_POST['confirmar'] ?? '';

        if ($nombre === '' || $correo === '' || $password === '' || $confirmar === '') {
            $this->redirigir('../views/registro.php', 'error', 'Completa todos los campos');
            return;
        }

        if (longitud($nombre) < 3 || longitud($nombre) > 100) {
            $this->redirigir('../views/registro.php', 'error', 'El nombre debe tener entre 3 y 100 caracteres');
            return;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 150) {
            $this->redirigir('../views/registro.php', 'error', 'Escribe un correo válido');
            return;
        }

        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $this->redirigir('../views/registro.php', 'error', 'La contraseña debe tener mínimo 8 caracteres, con letras y números');
            return;
        }

        if ($password !== $confirmar) {
            $this->redirigir('../views/registro.php', 'error', 'Las contraseñas no coinciden');
            return;
        }

        try {
            $this->modelo()->registrar($nombre, $correo, $password);

            // Si se registra bien, mandamos el mensaje de éxito hacia el login
            $this->redirigir('../views/login.php', 'exito', 'Cuenta creada correctamente. ¡Inicia sesión!');
        } catch (PDOException $e) {
            // 23000 = violación de restricción (correo UNIQUE duplicado)
            if ($e->getCode() === '23000') {
                $this->redirigir('../views/registro.php', 'error', 'El correo ya está registrado');
            } else {
                $this->redirigir('../views/registro.php', 'error', 'No se pudo crear la cuenta. Intenta más tarde');
            }
        }
    }

    private function logout(): void
    {
        // 1) Vaciar los datos de la sesión
        $_SESSION = [];

        // 2) Borrar la cookie de sesión del navegador
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        // 3) Destruir la sesión en el servidor
        session_destroy();

        header("Location: ../views/login.php");
        exit;
    }

    /**
     * Reemplaza al viejo método "responder". 
     * Guarda el mensaje en la sesión y redirige a la vista correspondiente.
     */
    private function redirigir(string $url, string $tipo, string $mensaje): void
    {
        $_SESSION['status_tipo']    = $tipo;
        $_SESSION['status_mensaje'] = $mensaje;
        header("Location: " . $url);
        exit;
    }
}

// ===== Ejecución =====
$controller = new AuthController();
$controller->manejarPeticion();