<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

class Deuda {
    private $db;

    public function __construct() {
        $conexionBD = new ConexionBD();
        $this->db = $conexionBD->getConexion();
    }

    // Todas las deudas del usuario (las más recientes primero)
    public function obtenerPorUsuario($idUsuario) {
        $sql = "SELECT id_deuda, nombre, monto_total, saldo_pendiente,
                       tasa_interes_anual, pago_mensual, fecha_inicio
                FROM DEUDA
                WHERE id_usuario = :u
                ORDER BY fecha_inicio DESC, id_deuda DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una deuda, solo si pertenece al usuario
    public function obtenerPorId($id, $idUsuario) {
        $sql = "SELECT id_deuda, saldo_pendiente FROM DEUDA WHERE id_deuda = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Al crear una deuda, el saldo pendiente es igual al monto total
    public function crear($idUsuario, $nombre, $monto, $tasa, $pago, $fecha) {
        $sql = "INSERT INTO DEUDA (id_usuario, nombre, monto_total, saldo_pendiente,
                                   tasa_interes_anual, pago_mensual, fecha_inicio)
                VALUES (:u, :nombre, :monto_total, :saldo, :tasa, :pago, :fecha)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u' => $idUsuario,
            ':nombre' => $nombre,
            ':monto_total' => $monto,
            ':saldo' => $monto,
            ':tasa' => $tasa,
            ':pago' => $pago,
            ':fecha' => $fecha
        ]);
        return $this->db->lastInsertId();
    }

    // Registra un abono: resta el pago al saldo pendiente
    public function abonar($id, $idUsuario, $abono) {
        $sql = "UPDATE DEUDA
                SET saldo_pendiente = saldo_pendiente - :abono
                WHERE id_deuda = :id AND id_usuario = :u AND saldo_pendiente >= :minimo";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':abono' => $abono, ':minimo' => $abono, ':id' => $id, ':u' => $idUsuario]);
    }

    public function eliminar($id, $idUsuario) {
        $sql = "DELETE FROM DEUDA WHERE id_deuda = :id AND id_usuario = :u";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }
}
