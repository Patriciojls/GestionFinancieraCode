<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

class Gasto {
    private $db;

    // Categorías permitidas (clave => texto que se muestra)
    public $categorias = [
        'renta' => 'Renta / Hipoteca',
        'alimentacion' => 'Alimentación',
        'transporte' => 'Transporte',
        'servicios' => 'Servicios (luz, agua, internet)',
        'entretenimiento' => 'Entretenimiento',
        'otros' => 'Otros gastos'
    ];

    public function __construct() {
        $conexionBD = new ConexionBD();
        $this->db = $conexionBD->getConexion();
    }

    // Todos los egresos del usuario (del más reciente al más antiguo)
    public function obtenerPorUsuario($idUsuario) {
        $sql = "SELECT id_gasto_pers AS id_gasto, monto, fecha, descripcion, categoria
                FROM GASTO_PERSONAL
                WHERE id_usuario = :u
                ORDER BY fecha DESC, id_gasto_pers DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un egreso, solo si pertenece al usuario
    public function obtenerPorId($id, $idUsuario) {
        $sql = "SELECT id_gasto_pers FROM GASTO_PERSONAL WHERE id_gasto_pers = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($idUsuario, $monto, $fecha, $categoria, $descripcion) {
        $sql = "INSERT INTO GASTO_PERSONAL (id_usuario, monto, fecha, descripcion, categoria)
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
        $sql = "UPDATE GASTO_PERSONAL
                SET monto = :monto, fecha = :fecha, descripcion = :descripcion, categoria = :categoria
                WHERE id_gasto_pers = :id AND id_usuario = :u";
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
        $sql = "DELETE FROM GASTO_PERSONAL WHERE id_gasto_pers = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }

    // Totales para las tarjetas de arriba: mes actual, promedio del mes y total del año
    public function resumen($idUsuario) {
        $sql = "SELECT
                  COALESCE(SUM(CASE WHEN MONTH(fecha) = MONTH(CURDATE()) THEN monto END), 0) AS total_mes,
                  COALESCE(AVG(CASE WHEN MONTH(fecha) = MONTH(CURDATE()) THEN monto END), 0) AS promedio_mes,
                  COALESCE(SUM(monto), 0) AS total_anio
                FROM GASTO_PERSONAL
                WHERE id_usuario = :u AND YEAR(fecha) = YEAR(CURDATE())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
