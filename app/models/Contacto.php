<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

class Contacto {
    private $db;

    public function __construct() {
        $conexionBD = new ConexionBD();
        $this->db = $conexionBD->getConexion();
    }

    public function guardar($nombre, $correo, $telefono, $mensaje) {
        $sql = "INSERT INTO CONTACTO (nombre, correo, telefono, mensaje, fecha_envio)
                VALUES (:nombre, :correo, :telefono, :mensaje, CURDATE())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':correo' => $correo,
            ':telefono' => $telefono,
            ':mensaje' => $mensaje
        ]);
        return $this->db->lastInsertId();
    }
}
