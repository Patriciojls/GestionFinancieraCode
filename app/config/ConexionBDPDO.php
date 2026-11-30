<?php
class ConexionBD {

    public function getConexion() {
        $host     = 'localhost';
        $bd       = 'gfi_db';
        $usuario  = 'root';
        $password = '';

        try {
            $conexion = new PDO("mysql:host=$host;dbname=$bd;charset=utf8mb4", $usuario, $password);
            $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $conexion;
        } catch (PDOException $e) {
            // El detalle técnico va al log del servidor, no al usuario
            error_log('Error de conexión GFI: ' . $e->getMessage());
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            die(json_encode(['exito' => false, 'mensaje' => 'No se pudo conectar con la base de datos']));
        }
    }
}
