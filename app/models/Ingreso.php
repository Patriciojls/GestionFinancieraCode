<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

class Ingreso {
    private $db;

    // Categorías permitidas (clave => texto que se muestra)
    public $categorias = [
        'salario' => 'Salario / Nómina',
        'freelance' => 'Freelance / Servicios',
        'ventas' => 'Ventas de productos',
        'inversiones' => 'Rendimientos / Inversiones',
        'otros' => 'Otros ingresos'
    ];

    public function __construct() {
        $conexionBD = new ConexionBD();
        $this->db = $conexionBD->getConexion();
    }

    // Todos los ingresos del usuario (del más reciente al más antiguo)
    public function obtenerPorUsuario($idUsuario) {
        $sql = "SELECT id_ingreso, monto, fecha, descripcion, categoria
                FROM INGRESO
                WHERE id_usuario = :u
                ORDER BY fecha DESC, id_ingreso DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un ingreso, solo si pertenece al usuario
    public function obtenerPorId($id, $idUsuario) {
        $sql = "SELECT id_ingreso FROM INGRESO WHERE id_ingreso = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($idUsuario, $monto, $fecha, $categoria, $descripcion) {
        $sql = "INSERT INTO INGRESO (id_usuario, monto, fecha, descripcion, categoria)
                VALUES (:u, :monto, :fecha, :descripcion, :categoria)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u' => $idUsuario,
            ':monto' => $monto,
            ':fecha' => $fecha,
            ':descripcion' => $descripcion,
            ':categoria' => $categoria
        ]);
        return $this->db->lastInsertId();
    }

    public function actualizar($id, $idUsuario, $monto, $fecha, $categoria, $descripcion) {
        $sql = "UPDATE INGRESO
                SET monto = :monto, fecha = :fecha, descripcion = :descripcion, categoria = :categoria
                WHERE id_ingreso = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':monto' => $monto,
            ':fecha' => $fecha,
            ':descripcion' => $descripcion,
            ':categoria' => $categoria,
            ':id' => $id,
            ':u' => $idUsuario
        ]);
    }

    public function eliminar($id, $idUsuario) {
        $sql = "DELETE FROM INGRESO WHERE id_ingreso = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }

    // Totales para las tarjetas de arriba: mes actual, promedio del mes y total del año
    public function resumen($idUsuario) {
        $sql = "SELECT
                  COALESCE(SUM(CASE WHEN MONTH(fecha) = MONTH(CURDATE()) THEN monto END), 0) AS total_mes,
                  COALESCE(AVG(CASE WHEN MONTH(fecha) = MONTH(CURDATE()) THEN monto END), 0) AS promedio_mes,
                  COALESCE(SUM(monto), 0) AS total_anio
                FROM INGRESO
                WHERE id_usuario = :u AND YEAR(fecha) = YEAR(CURDATE())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
