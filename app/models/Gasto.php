<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

class Gasto
{
    // Categorías permitidas (clave guardada en la BD)
    public const CATEGORIAS = ['renta', 'alimentacion', 'transporte', 'servicios', 'entretenimiento', 'otros'];

    private PDO $db;

    public function __construct()
    {
        $this->db = (new ConexionBD())->getConexion();
    }

    /** Todos los egresos del usuario, del más reciente al más antiguo. */
    public function obtenerPorUsuario(int $idUsuario): array
    {
        $sql = "SELECT id_gasto_pers AS id_gasto, monto, fecha, descripcion, categoria
                FROM GASTO_PERSONAL
                WHERE id_usuario = :u
                ORDER BY fecha DESC, id_gasto_pers DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll();
    }

    /** Un egreso, solo si pertenece al usuario. */
    public function obtenerPorId(int $id, int $idUsuario): ?array
    {
        $sql = "SELECT id_gasto_pers AS id_gasto, monto, fecha, descripcion, categoria
                FROM GASTO_PERSONAL
                WHERE id_gasto_pers = :id AND id_usuario = :u
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function crear(int $idUsuario, float $monto, string $fecha, string $categoria, ?string $descripcion): int
    {
        $sql = "INSERT INTO GASTO_PERSONAL (id_usuario, monto, categoria, fecha, descripcion)
                VALUES (:u, :monto, :cat, :fecha, :desc)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u'     => $idUsuario,
            ':monto' => $monto,
            ':cat'   => $categoria,
            ':fecha' => $fecha,
            ':desc'  => $descripcion,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, int $idUsuario, float $monto, string $fecha, string $categoria, ?string $descripcion): void
    {
        $sql = "UPDATE GASTO_PERSONAL
                SET monto = :monto, fecha = :fecha, descripcion = :desc, categoria = :cat
                WHERE id_gasto_pers = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':monto' => $monto,
            ':fecha' => $fecha,
            ':desc'  => $descripcion,
            ':cat'   => $categoria,
            ':id'    => $id,
            ':u'     => $idUsuario,
        ]);
    }

    public function eliminar(int $id, int $idUsuario): void
    {
        $stmt = $this->db->prepare("DELETE FROM GASTO_PERSONAL WHERE id_gasto_pers = :id AND id_usuario = :u");
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }

    /** Totales para las tarjetas de resumen. */
    public function resumen(int $idUsuario): array
    {
        $sql = "SELECT
                  COALESCE(SUM(CASE WHEN YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE()) THEN monto END), 0) AS total_mes,
                  COALESCE(AVG(CASE WHEN YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE()) THEN monto END), 0) AS promedio_mes,
                  COALESCE(SUM(CASE WHEN YEAR(fecha) = YEAR(CURDATE()) THEN monto END), 0) AS total_anio
                FROM GASTO_PERSONAL
                WHERE id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        $r = $stmt->fetch();
        return [
            'total_mes'    => (float) $r['total_mes'],
            'promedio_mes' => (float) $r['promedio_mes'],
            'total_anio'   => (float) $r['total_anio'],
        ];
    }
}
