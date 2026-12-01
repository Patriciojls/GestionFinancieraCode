<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

/** Testimonios del usuario (tabla TESTIMONIOS). El autor se toma de USUARIO. */
class Testimonio
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new ConexionBD())->getConexion();
    }

    public function obtenerPorUsuario(int $idUsuario): array
    {
        $stmt = $this->db->prepare("SELECT t.id_testimonio, u.nombre, t.comentario, t.calificacion, t.fecha_publicacion
                                    FROM TESTIMONIOS t JOIN USUARIO u ON u.id_usuario = t.id_usuario
                                    WHERE t.id_usuario = :u
                                    ORDER BY t.fecha_publicacion DESC, t.id_testimonio DESC");
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll();
    }

    public function existe(int $id, int $idUsuario): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM TESTIMONIOS WHERE id_testimonio = :id AND id_usuario = :u");
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        return (bool) $stmt->fetchColumn();
    }

    public function crear(int $idUsuario, string $comentario, int $calificacion): int
    {
        $stmt = $this->db->prepare("INSERT INTO TESTIMONIOS (id_usuario, comentario, calificacion, fecha_publicacion)
                                    VALUES (:u, :c, :k, CURDATE())");
        $stmt->execute([':u' => $idUsuario, ':c' => $comentario, ':k' => $calificacion]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, int $idUsuario, string $comentario, int $calificacion): void
    {
        $stmt = $this->db->prepare("UPDATE TESTIMONIOS SET comentario = :c, calificacion = :k
                                    WHERE id_testimonio = :id AND id_usuario = :u");
        $stmt->execute([':c' => $comentario, ':k' => $calificacion, ':id' => $id, ':u' => $idUsuario]);
    }

    public function eliminar(int $id, int $idUsuario): void
    {
        $stmt = $this->db->prepare("DELETE FROM TESTIMONIOS WHERE id_testimonio = :id AND id_usuario = :u");
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }
}
