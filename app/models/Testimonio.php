<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

// Testimonios del usuario (tabla TESTIMONIOS). El autor se toma de USUARIO.
class Testimonio {
    private $db;

    public function __construct() {
        $conexionBD = new ConexionBD();
        $this->db = $conexionBD->getConexion();
    }

    // Todos los testimonios del usuario (del más reciente al más antiguo)
    public function obtenerPorUsuario($idUsuario) {
        $sql = "SELECT t.id_testimonio, u.nombre, t.comentario, t.calificacion, t.fecha_publicacion
                FROM TESTIMONIOS t
                JOIN USUARIO u ON u.id_usuario = t.id_usuario
                WHERE t.id_usuario = :u
                ORDER BY t.fecha_publicacion DESC, t.id_testimonio DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un testimonio, solo si pertenece al usuario
    public function obtenerPorId($id, $idUsuario) {
        $sql = "SELECT id_testimonio FROM TESTIMONIOS WHERE id_testimonio = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($idUsuario, $comentario, $calificacion) {
        $sql = "INSERT INTO TESTIMONIOS (id_usuario, comentario, calificacion, fecha_publicacion)
                VALUES (:u, :comentario, :calificacion, CURDATE())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u' => $idUsuario,
            ':comentario' => $comentario,
            ':calificacion' => $calificacion
        ]);
        return $this->db->lastInsertId();
    }

    public function actualizar($id, $idUsuario, $comentario, $calificacion) {
        $sql = "UPDATE TESTIMONIOS
                SET comentario = :comentario, calificacion = :calificacion
                WHERE id_testimonio = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':comentario' => $comentario,
            ':calificacion' => $calificacion,
            ':id' => $id,
            ':u' => $idUsuario
        ]);
    }

    public function eliminar($id, $idUsuario) {
        $sql = "DELETE FROM TESTIMONIOS WHERE id_testimonio = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }
}
