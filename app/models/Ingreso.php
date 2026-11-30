<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

class Ingreso
{
    // Categorías permitidas (clave guardada en la BD)
    public const CATEGORIAS = ['salario', 'freelance', 'ventas', 'inversiones', 'otros'];

    private PDO $db;

    public function __construct()
    {
        $this->db = (new ConexionBD())->getConexion();
    }

    /** Todos los ingresos del usuario, del más reciente al más antiguo. */
    public function obtenerPorUsuario(int $idUsuario): array
    {
        $sql = "SELECT id_ingreso, monto, fecha, descripcion, categoria
                FROM INGRESO
                WHERE id_usuario = :u
                ORDER BY fecha DESC, id_ingreso DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll();
    }

    /** Un ingreso, solo si pertenece al usuario. */
    public function obtenerPorId(int $id, int $idUsuario): ?array
    {
        $sql = "SELECT id_ingreso, monto, fecha, descripcion, categoria
                FROM INGRESO
                WHERE id_ingreso = :id AND id_usuario = :u
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function crear(int $idUsuario, float $monto, string $fecha, string $categoria, ?string $descripcion): int
    {
        $sql = "INSERT INTO INGRESO (id_usuario, monto, fecha, descripcion, categoria)
                VALUES (:u, :monto, :fecha, :desc, :cat)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u'     => $idUsuario,
            ':monto' => $monto,
            ':fecha' => $fecha,
            ':desc'  => $descripcion,
            ':cat'   => $categoria,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, int $idUsuario, float $monto, string $fecha, string $categoria, ?string $descripcion): void
    {
        $sql = "UPDATE INGRESO
                SET monto = :monto, fecha = :fecha, descripcion = :desc, categoria = :cat
                WHERE id_ingreso = :id AND id_usuario = :u";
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
        $stmt = $this->db->prepare("DELETE FROM INGRESO WHERE id_ingreso = :id AND id_usuario = :u");
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }

    /** Totales para las tarjetas de resumen. */
    public function resumen(int $idUsuario): array
    {
        $sql = "SELECT
                  COALESCE(SUM(CASE WHEN YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE()) THEN monto END), 0) AS total_mes,
                  COALESCE(AVG(CASE WHEN YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE()) THEN monto END), 0) AS promedio_mes,
                  COALESCE(SUM(CASE WHEN YEAR(fecha) = YEAR(CURDATE()) THEN monto END), 0) AS total_anio
                FROM INGRESO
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
