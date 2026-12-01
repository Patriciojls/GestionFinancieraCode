<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

/**
 * Suscripciones de un usuario (tablas SUSCRIPCION y MEMBRESIA).
 * Una suscripción está "Activa" si estado_pago = 'Pagado' y su fecha_fin no ha pasado.
 * Cancelar no borra el registro: lo marca 'Cancelado' para conservar el historial.
 */
class Suscripcion
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new ConexionBD())->getConexion();
    }

    /** Planes disponibles. */
    public function planes(): array
    {
        return $this->db->query("SELECT id_membresia, nombre_plan, precio_mensual, duracion_meses
                                 FROM MEMBRESIA ORDER BY precio_mensual ASC")->fetchAll();
    }

    public function plan(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id_membresia, nombre_plan, precio_mensual, duracion_meses
                                    FROM MEMBRESIA WHERE id_membresia = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Historial del usuario, lo más reciente primero. "estado" ya viene calculado. */
    public function historial(int $idUsuario): array
    {
        $sql = "SELECT s.id_suscripcion, s.id_membresia, m.nombre_plan, m.precio_mensual,
                       s.metodo_pago, s.fecha_inicio, s.fecha_fin,
                       CASE WHEN s.estado_pago = 'Cancelado' THEN 'Cancelado'
                            WHEN s.fecha_fin >= CURDATE()    THEN 'Activo'
                            ELSE 'Vencido' END AS estado
                FROM SUSCRIPCION s
                JOIN MEMBRESIA m ON m.id_membresia = s.id_membresia
                WHERE s.id_usuario = :u
                ORDER BY s.fecha_inicio DESC, s.id_suscripcion DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll();
    }

    /** La suscripción activa del usuario (o null). */
    public function activa(int $idUsuario): ?array
    {
        $sql = "SELECT id_suscripcion, id_membresia FROM SUSCRIPCION
                WHERE id_usuario = :u AND estado_pago = 'Pagado' AND fecha_fin >= CURDATE()
                ORDER BY id_suscripcion DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Contrata un plan. Si ya había una suscripción activa se cancela
     * y se crea la nueva (así el historial muestra el cambio).
     */
    public function contratar(int $idUsuario, array $plan, string $metodo): int
    {
        $this->db->beginTransaction();
        try {
            $this->cancelar($idUsuario);
            $sql = "INSERT INTO SUSCRIPCION (id_usuario, id_membresia, fecha_inicio, fecha_fin, estado_pago, metodo_pago)
                    VALUES (:u, :m, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :meses MONTH), 'Pagado', :metodo)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':u', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':m', (int) $plan['id_membresia'], PDO::PARAM_INT);
            $stmt->bindValue(':meses', (int) $plan['duracion_meses'], PDO::PARAM_INT);
            $stmt->bindValue(':metodo', $metodo);
            $stmt->execute();
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Marca como Cancelada la suscripción activa del usuario. */
    public function cancelar(int $idUsuario): void
    {
        $stmt = $this->db->prepare("UPDATE SUSCRIPCION SET estado_pago = 'Cancelado'
                                    WHERE id_usuario = :u AND estado_pago = 'Pagado' AND fecha_fin >= CURDATE()");
        $stmt->execute([':u' => $idUsuario]);
    }
}
