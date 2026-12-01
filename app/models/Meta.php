<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

// Metas de ahorro (tabla META).
// En la tabla el nombre de la meta se guarda en la columna "descripcion";
// aquí se devuelve como "nombre" para que coincida con el formulario.
class Meta {
    private $db;

    public function __construct() {
        $conexionBD = new ConexionBD();
        $this->db = $conexionBD->getConexion();
    }

    // Todas las metas del usuario (las de fecha límite más cercana primero)
    public function obtenerPorUsuario($idUsuario) {
        $sql = "SELECT id_meta, descripcion AS nombre, monto_objetivo,
                       monto_actual_ahorrado, fecha_limite
                FROM META
                WHERE id_usuario = :u
                ORDER BY fecha_limite ASC, id_meta ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una meta, solo si pertenece al usuario
    public function obtenerPorId($id, $idUsuario) {
        $sql = "SELECT id_meta FROM META WHERE id_meta = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Una meta nueva empieza con 0 ahorrado (valor por defecto de la tabla)
    public function crear($idUsuario, $nombre, $objetivo, $fecha) {
        $sql = "INSERT INTO META (id_usuario, descripcion, monto_objetivo, fecha_limite)
                VALUES (:u, :nombre, :objetivo, :fecha)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u' => $idUsuario,
            ':nombre' => $nombre,
            ':objetivo' => $objetivo,
            ':fecha' => $fecha
        ]);
        return $this->db->lastInsertId();
    }

    public function actualizar($id, $idUsuario, $nombre, $objetivo, $ahorrado, $fecha) {
        $sql = "UPDATE META
                SET descripcion = :nombre, monto_objetivo = :objetivo,
                    monto_actual_ahorrado = :ahorrado, fecha_limite = :fecha
                WHERE id_meta = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':objetivo' => $objetivo,
            ':ahorrado' => $ahorrado,
            ':fecha' => $fecha,
            ':id' => $id,
            ':u' => $idUsuario
        ]);
    }

    public function eliminar($id, $idUsuario) {
        $sql = "DELETE FROM META WHERE id_meta = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }
}
