<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

/**
 * Metas de ahorro (tabla META).
 * En la tabla el nombre de la meta se guarda en la columna "descripcion";
 * aquí se devuelve como "nombre" para que coincida con el formulario.
 */
class Meta
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new ConexionBD())->getConexion();
    }

    /** Todas las metas del usuario, las de fecha límite más cercana primero. */
    public function obtenerPorUsuario(int $idUsuario): array
    {
        $sql = "SELECT id_meta, descripcion AS nombre, monto_objetivo,
                       monto_actual_ahorrado, fecha_limite
                FROM META
                WHERE id_usuario = :u
                ORDER BY fecha_limite ASC, id_meta ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll();
    }

    /** Una meta, solo si pertenece al usuario. */
    public function obtenerPorId(int $id, int $idUsuario): ?array
    {
        $sql = "SELECT id_meta, descripcion AS nombre, monto_objetivo,
                       monto_actual_ahorrado, fecha_limite
                FROM META
                WHERE id_meta = :id AND id_usuario = :u
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    /** Una meta nueva empieza con 0 ahorrado (valor por defecto de la tabla). */
    public function crear(int $idUsuario, string $nombre, float $objetivo, string $fecha): int
    {
        $sql = "INSERT INTO META (id_usuario, descripcion, monto_objetivo, fecha_limite)
                VALUES (:u, :nombre, :objetivo, :fecha)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u'        => $idUsuario,
            ':nombre'   => $nombre,
            ':objetivo' => $objetivo,
            ':fecha'    => $fecha,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, int $idUsuario, string $nombre, float $objetivo, float $ahorrado, string $fecha): void
    {
        $sql = "UPDATE META
                SET descripcion = :nombre, monto_objetivo = :objetivo,
                    monto_actual_ahorrado = :ahorrado, fecha_limite = :fecha
                WHERE id_meta = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre'   => $nombre,
            ':objetivo' => $objetivo,
            ':ahorrado' => $ahorrado,
            ':fecha'    => $fecha,
            ':id'       => $id,
            ':u'        => $idUsuario,
        ]);
    }

    public function eliminar(int $id, int $idUsuario): void
    {
        $stmt = $this->db->prepare("DELETE FROM META WHERE id_meta = :id AND id_usuario = :u");
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }
}
