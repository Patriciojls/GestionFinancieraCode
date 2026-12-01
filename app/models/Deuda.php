<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

class Deuda
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new ConexionBD())->getConexion();
    }

    /** Todas las deudas del usuario, las más recientes primero. */
    public function obtenerPorUsuario(int $idUsuario): array
    {
        $sql = "SELECT id_deuda, nombre, monto_total, saldo_pendiente,
                       tasa_interes_anual, pago_mensual, fecha_inicio
                FROM DEUDA
                WHERE id_usuario = :u
                ORDER BY fecha_inicio DESC, id_deuda DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll();
    }

    /** Una deuda, solo si pertenece al usuario. */
    public function obtenerPorId(int $id, int $idUsuario): ?array
    {
        $sql = "SELECT id_deuda, nombre, monto_total, saldo_pendiente,
                       tasa_interes_anual, pago_mensual, fecha_inicio
                FROM DEUDA
                WHERE id_deuda = :id AND id_usuario = :u
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    /** Al crear una deuda, el saldo pendiente es igual al monto total. */
    public function crear(int $idUsuario, string $nombre, float $monto, float $tasa, float $pago, string $fecha): int
    {
        $sql = "INSERT INTO DEUDA (id_usuario, nombre, monto_total, saldo_pendiente,
                                   tasa_interes_anual, pago_mensual, fecha_inicio)
                VALUES (:u, :nombre, :monto_total, :saldo, :tasa, :pago, :fecha)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u'      => $idUsuario,
            ':nombre' => $nombre,
            ':monto_total' => $monto,
            ':saldo'  => $monto,
            ':tasa'   => $tasa,
            ':pago'   => $pago,
            ':fecha'  => $fecha,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Registra un abono: resta el pago al saldo pendiente (nunca queda en negativo). */
    public function abonar(int $id, int $idUsuario, float $abono): void
    {
        $sql = "UPDATE DEUDA
                SET saldo_pendiente = saldo_pendiente - :abono
                WHERE id_deuda = :id AND id_usuario = :u AND saldo_pendiente >= :minimo";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':abono' => $abono, ':minimo' => $abono, ':id' => $id, ':u' => $idUsuario]);
    }

    public function eliminar(int $id, int $idUsuario): void
    {
        $stmt = $this->db->prepare("DELETE FROM DEUDA WHERE id_deuda = :id AND id_usuario = :u");
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
    }
}
