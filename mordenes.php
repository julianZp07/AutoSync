<?php
/**
 * Modelo de Órdenes de Trabajo - AutoSync
 */
class mordenes
{
    private PDO $conn;

    public function __construct()
    {
        $dsn     = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
        $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    /** Todas las órdenes (admin) */
    public function getAll(): array
    {
        $sql = "SELECT o.*,
                    CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                    c.telefono AS cliente_telefono,
                    CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
                    v.placa,
                    u.nombre AS mecanico_nombre
                FROM ordenes_trabajo o
                JOIN clientes c ON o.cliente_id = c.id
                JOIN vehiculos v ON o.vehiculo_id = v.id
                LEFT JOIN usuarios u ON o.mecanico_asignado = u.id
                ORDER BY o.created_at DESC";
        return $this->conn->query($sql)->fetchAll();
    }

    /** Órdenes asignadas a un mecánico (sin mostrar totales/precios) */
    public function getByMecanico(int $mecanicoId): array
    {
        $sql  = "SELECT o.id, o.numero_orden, o.cita_id, o.cliente_id, o.vehiculo_id,
                     o.fecha_ingreso, o.fecha_estimada_salida, o.fecha_salida,
                     o.kilometraje_ingreso, o.diagnostico, o.trabajos_realizar,
                     o.mecanico_asignado, o.estado, o.created_at, o.updated_at,
                     CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                     c.telefono AS cliente_telefono,
                     CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
                     v.placa
                 FROM ordenes_trabajo o
                 JOIN clientes c ON o.cliente_id = c.id
                 JOIN vehiculos v ON o.vehiculo_id = v.id
                 WHERE o.mecanico_asignado = :mid
                 ORDER BY o.created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['mid' => $mecanicoId]);
        return $stmt->fetchAll();
    }

    /** Órdenes de un cliente (con totales, sin datos internos) */
    public function getByCliente(int $clienteId): array
    {
        $sql  = "SELECT o.id, o.numero_orden, o.fecha_ingreso, o.fecha_salida,
                     o.trabajos_realizar, o.estado, o.subtotal, o.descuento, o.impuestos, o.total,
                     CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
                     v.placa
                 FROM ordenes_trabajo o
                 JOIN vehiculos v ON o.vehiculo_id = v.id
                 WHERE o.cliente_id = :cid
                 ORDER BY o.created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['cid' => $clienteId]);
        return $stmt->fetchAll();
    }

    /** Una orden por ID (admin completa) */
    public function getById(int $id): array|false
    {
        $sql  = "SELECT o.*,
                     CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                     CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
                     v.placa,
                     u.nombre AS mecanico_nombre
                 FROM ordenes_trabajo o
                 JOIN clientes c ON o.cliente_id = c.id
                 JOIN vehiculos v ON o.vehiculo_id = v.id
                 LEFT JOIN usuarios u ON o.mecanico_asignado = u.id
                 WHERE o.id = :id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /** Una orden por ID para mecánico (sin totales) */
    public function getByIdForMecanico(int $id, int $mecanicoId): array|false
    {
        $sql  = "SELECT o.id, o.numero_orden, o.cita_id, o.cliente_id, o.vehiculo_id,
                     o.fecha_ingreso, o.fecha_estimada_salida, o.fecha_salida,
                     o.kilometraje_ingreso, o.diagnostico, o.trabajos_realizar,
                     o.mecanico_asignado, o.estado, o.created_at, o.updated_at,
                     CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                     CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc, v.placa
                 FROM ordenes_trabajo o
                 JOIN clientes c ON o.cliente_id = c.id
                 JOIN vehiculos v ON o.vehiculo_id = v.id
                 WHERE o.id = :id AND o.mecanico_asignado = :mid LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id, 'mid' => $mecanicoId]);
        return $stmt->fetch();
    }

    /** Genera número de orden único */
    private function generarNumeroOrden(): string
    {
        $prefix = 'ORD-' . date('Ymd') . '-';
        $stmt   = $this->conn->prepare("SELECT COUNT(*) FROM ordenes_trabajo WHERE numero_orden LIKE :prefix");
        $stmt->execute(['prefix' => $prefix . '%']);
        $count  = (int)$stmt->fetchColumn() + 1;
        return $prefix . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    /** Crear orden de trabajo */
    public function create(array $data): int|false
    {
        $sql  = "INSERT INTO ordenes_trabajo
                     (numero_orden, cita_id, cliente_id, vehiculo_id, fecha_ingreso, fecha_estimada_salida,
                      kilometraje_ingreso, diagnostico, trabajos_realizar, mecanico_asignado, estado,
                      subtotal, descuento, impuestos, total)
                 VALUES
                     (:numero_orden, :cita_id, :cliente_id, :vehiculo_id, :fecha_ingreso, :fecha_estimada_salida,
                      :kilometraje_ingreso, :diagnostico, :trabajos_realizar, :mecanico_asignado, :estado,
                      :subtotal, :descuento, :impuestos, :total)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'numero_orden'          => $this->generarNumeroOrden(),
            'cita_id'               => $data['cita_id']               ?? null,
            'cliente_id'            => $data['cliente_id'],
            'vehiculo_id'           => $data['vehiculo_id'],
            'fecha_ingreso'         => $data['fecha_ingreso'],
            'fecha_estimada_salida' => $data['fecha_estimada_salida'] ?? null,
            'kilometraje_ingreso'   => $data['kilometraje_ingreso']   ?? null,
            'diagnostico'           => $data['diagnostico']           ?? null,
            'trabajos_realizar'     => $data['trabajos_realizar'],
            'mecanico_asignado'     => $data['mecanico_asignado']     ?? null,
            'estado'                => $data['estado']                ?? 'pendiente',
            'subtotal'              => $data['subtotal']              ?? 0,
            'descuento'             => $data['descuento']             ?? 0,
            'impuestos'             => $data['impuestos']             ?? 0,
            'total'                 => $data['total']                 ?? 0,
        ]);
        return (int)$this->conn->lastInsertId() ?: false;
    }

    /** Actualización completa (admin) */
    public function update(int $id, array $data): bool
    {
        $sql  = "UPDATE ordenes_trabajo
                 SET cita_id=:cita_id, cliente_id=:cliente_id, vehiculo_id=:vehiculo_id,
                     fecha_ingreso=:fecha_ingreso, fecha_estimada_salida=:fecha_estimada_salida,
                     fecha_salida=:fecha_salida, kilometraje_ingreso=:kilometraje_ingreso,
                     diagnostico=:diagnostico, trabajos_realizar=:trabajos_realizar,
                     mecanico_asignado=:mecanico_asignado, estado=:estado,
                     subtotal=:subtotal, descuento=:descuento, impuestos=:impuestos, total=:total,
                     updated_at=NOW()
                 WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'cita_id'               => $data['cita_id']               ?? null,
            'cliente_id'            => $data['cliente_id'],
            'vehiculo_id'           => $data['vehiculo_id'],
            'fecha_ingreso'         => $data['fecha_ingreso'],
            'fecha_estimada_salida' => $data['fecha_estimada_salida'] ?? null,
            'fecha_salida'          => $data['fecha_salida']          ?? null,
            'kilometraje_ingreso'   => $data['kilometraje_ingreso']   ?? null,
            'diagnostico'           => $data['diagnostico']           ?? null,
            'trabajos_realizar'     => $data['trabajos_realizar'],
            'mecanico_asignado'     => $data['mecanico_asignado']     ?? null,
            'estado'                => $data['estado'],
            'subtotal'              => $data['subtotal']              ?? 0,
            'descuento'             => $data['descuento']             ?? 0,
            'impuestos'             => $data['impuestos']             ?? 0,
            'total'                 => $data['total']                 ?? 0,
            'id'                    => $id,
        ]);
    }

    /** Actualización parcial para mecánico: solo estado, diagnostico, notas */
    public function updateByMecanico(int $id, int $mecanicoId, array $data): bool
    {
        // Verificar que la orden pertenece al mecánico
        $checkStmt = $this->conn->prepare("SELECT id FROM ordenes_trabajo WHERE id=:id AND mecanico_asignado=:mid");
        $checkStmt->execute(['id' => $id, 'mid' => $mecanicoId]);
        if (!$checkStmt->fetch()) return false;

        $sql  = "UPDATE ordenes_trabajo
                 SET estado=:estado, diagnostico=:diagnostico, updated_at=NOW()
                 WHERE id=:id AND mecanico_asignado=:mid";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'estado'      => $data['estado'],
            'diagnostico' => $data['diagnostico'] ?? null,
            'id'          => $id,
            'mid'         => $mecanicoId,
        ]);
    }

    /** Eliminar orden */
    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM ordenes_trabajo WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Obtiene cliente_id de una orden */
    public function getClienteId(int $ordenId): int
    {
        $stmt = $this->conn->prepare("SELECT cliente_id FROM ordenes_trabajo WHERE id=:id LIMIT 1");
        $stmt->execute(['id' => $ordenId]);
        return (int)($stmt->fetchColumn() ?: 0);
    }

    /** Obtiene mecánico asignado de una orden */
    public function getMecanicoAsignado(int $ordenId): int
    {
        $stmt = $this->conn->prepare("SELECT mecanico_asignado FROM ordenes_trabajo WHERE id=:id LIMIT 1");
        $stmt->execute(['id' => $ordenId]);
        return (int)($stmt->fetchColumn() ?: 0);
    }
}
    