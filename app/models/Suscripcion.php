<?php
require_once __DIR__ . '/../config/ConexionBDPDO.php';

// Suscripciones de un usuario (tablas SUSCRIPCION y MEMBRESIA).
// Una suscripción está "Activa" si estado_pago = 'Pagado' y su fecha_fin no ha pasado.
// Cancelar no borra el registro: lo marca 'Cancelado' para conservar el historial.
class Suscripcion {
    private $db;

    // Métodos de pago permitidos
    public $metodos = ['Tarjeta', 'PayPal', 'OXXO'];

    public function __construct() {
        $conexionBD = new ConexionBD();
        $this->db = $conexionBD->getConexion();
    }

    // Planes disponibles
    public function planes() {
        $sql = "SELECT id_membresia, nombre_plan, precio_mensual, duracion_meses
                FROM MEMBRESIA
                ORDER BY precio_mensual ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un plan por su id
    public function plan($id) {
        $sql = "SELECT id_membresia, nombre_plan, precio_mensual, duracion_meses
                FROM MEMBRESIA
                WHERE id_membresia = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Historial del usuario (lo más reciente primero). El "estado" ya viene calculado.
    public function historial($idUsuario) {
        $sql = "SELECT s.id_suscripcion, s.id_membresia, m.nombre_plan, m.precio_mensual,
                       s.metodo_pago, s.fecha_inicio, s.fecha_fin,
                       CASE WHEN s.estado_pago = 'Cancelado' THEN 'Cancelado'
                            WHEN s.fecha_fin >= CURDATE() THEN 'Activo'
                            ELSE 'Vencido' END AS estado
                FROM SUSCRIPCION s
                JOIN MEMBRESIA m ON m.id_membresia = s.id_membresia
                WHERE s.id_usuario = :u
                ORDER BY s.fecha_inicio DESC, s.id_suscripcion DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // La suscripción activa del usuario (o false si no tiene)
    public function activa($idUsuario) {
        $sql = "SELECT id_suscripcion, id_membresia
                FROM SUSCRIPCION
                WHERE id_usuario = :u AND estado_pago = 'Pagado' AND fecha_fin >= CURDATE()
                ORDER BY id_suscripcion DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Contrata un plan. Si ya había uno activo se cancela y se crea el nuevo
    // (así el historial muestra el cambio).
    public function contratar($idUsuario, $idPlan, $meses, $metodo) {
        $this->cancelar($idUsuario);

        $sql = "INSERT INTO SUSCRIPCION (id_usuario, id_membresia, fecha_inicio, fecha_fin, estado_pago, metodo_pago)
                VALUES (:u, :m, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :meses MONTH), 'Pagado', :metodo)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':u' => $idUsuario,
            ':m' => $idPlan,
            ':meses' => (int) $meses,
            ':metodo' => $metodo
        ]);
        return $this->db->lastInsertId();
    }

    // Marca como Cancelada la suscripción activa del usuario
    public function cancelar($idUsuario) {
        $sql = "UPDATE SUSCRIPCION
                SET estado_pago = 'Cancelado'
                WHERE id_usuario = :u AND estado_pago = 'Pagado' AND fecha_fin >= CURDATE()";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':u' => $idUsuario]);
    }
}
