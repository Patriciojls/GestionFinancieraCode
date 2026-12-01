<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

// Datos del resumen del dashboard (solo lectura)
class Resumen {
    private $db;

    public function __construct() {
        $conexionBD = new ConexionBD();
        $this->db = $conexionBD->getConexion();
    }

    // Total de ingresos del mes actual
    public function ingresosMes($idUsuario) {
        $sql = "SELECT COALESCE(SUM(monto), 0) AS total FROM INGRESO
                WHERE id_usuario = :u AND YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila['total'];
    }

    // Total de egresos del mes actual
    public function egresosMes($idUsuario) {
        $sql = "SELECT COALESCE(SUM(monto), 0) AS total FROM GASTO_PERSONAL
                WHERE id_usuario = :u AND YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila['total'];
    }

    // Suma de lo que todavía se debe en todas las deudas
    public function deudaPendiente($idUsuario) {
        $sql = "SELECT COALESCE(SUM(saldo_pendiente), 0) AS total FROM DEUDA WHERE id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila['total'];
    }

    // Las 5 metas con fecha límite más cercana
    public function metas($idUsuario) {
        $sql = "SELECT descripcion AS nombre, monto_objetivo, monto_actual_ahorrado
                FROM META
                WHERE id_usuario = :u
                ORDER BY fecha_limite ASC, id_meta ASC
                LIMIT 5";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
