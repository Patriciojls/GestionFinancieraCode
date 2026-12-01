<?php
// Clase que guarda los datos de conexión en un solo lugar
class ConexionBD {

    public function getConexion() {
        $host = 'localhost';
        $bd = 'gfi_db';
        $usuario = 'root';
        $password = '';

        // Si falla, el PDOException lo atrapa el try/catch de quien llame a este método
        $conexion = new PDO("mysql:host=$host;dbname=$bd;charset=utf8mb4", $usuario, $password);
        $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $conexion;
    }
}
