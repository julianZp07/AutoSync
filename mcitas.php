<?php
/**
 * Modelo de Citas - AutoSync
 */
class mcitas
{
    private PDO $conn;

    public function __construct()
    {
        $dsn     = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
        $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    /** Todas las citas con datos relacionados */
    public function getAll(): array
    {
        $sql = "SELECT ci.*,
                    CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                    c.telefono AS cliente_telefono,
                    CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
                    v.placa,
                    u.nombre AS mecanico_nombre
                FROM citas ci
                JOIN clientes c ON ci.cliente_id = c.id
                JOIN vehiculos v ON ci.vehiculo_id = v.id
                LEFT JOIN usuarios u ON ci.usuario_asignado = u.id
                ORDER BY ci.fecha_cita DESC, ci.hora_cita DESC";
        return $this->conn->query($sql)->fetchAll();
    }

    /** Citas de un cliente específico */
    public function getByCliente(int $clienteId): array
    {
        $sql  = "SELECT ci.*,
                     CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
                     v.placa,
                     u.nombre AS mecanico_nombre
                 FROM citas ci
                 JOIN vehiculos v ON ci.vehiculo_id = v.id
                 LEFT JOIN usuarios u ON ci.usuario_asignado = u.id
                 WHERE ci.cliente_id = :cid
                 ORDER BY ci.fecha_cita DESC, ci.hora_cita DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['cid' => $clienteId]);
        return $stmt->fetchAll();
    }

    /** Citas asignadas a un mecánico */
    public function getByMecanico(int $mecanicoId): array
    {
        $sql  = "SELECT ci.*,
                     CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                     c.telefono AS cliente_telefono,
                     CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
                     v.placa
                 FROM citas ci
                 JOIN clientes c ON ci.cliente_id = c.id
                 JOIN vehiculos v ON ci.vehiculo_id = v.id
                 WHERE ci.usuario_asignado = :mid
                 ORDER BY ci.fecha_cita DESC, ci.hora_cita DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['mid' => $mecanicoId]);
        return $stmt->fetchAll();
    }

    /** Una cita por ID */
    public function getById(int $id): array|false
    {
        $sql  = "SELECT ci.*,
                     CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                     CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
                     v.placa,
                     u.nombre AS mecanico_nombre
                 FROM citas ci
                 JOIN clientes c ON ci.cliente_id = c.id
                 JOIN vehiculos v ON ci.vehiculo_id = v.id
                 LEFT JOIN usuarios u ON ci.usuario_asignado = u.id
                 WHERE ci.id = :id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /** Crear cita */
    public function create(array $data): int|false
    {
        $sql  = "INSERT INTO citas (cliente_id, vehiculo_id, fecha_cita, hora_cita, tipo_servicio, descripcion, estado, usuario_asignado, notas)
                 VALUES (:cliente_id, :vehiculo_id, :fecha_cita, :hora_cita, :tipo_servicio, :descripcion, :estado, :usuario_asignado, :notas)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'cliente_id'       => $data['cliente_id'],
            'vehiculo_id'      => $data['vehiculo_id'],
            'fecha_cita'       => $data['fecha_cita'],
            'hora_cita'        => $data['hora_cita'],
            'tipo_servicio'    => $data['tipo_servicio'],
            'descripcion'      => $data['descripcion']      ?? null,
            'estado'           => $data['estado']           ?? 'pendiente',
            'usuario_asignado' => $data['usuario_asignado'] ?? null,
            'notas'            => $data['notas']            ?? null,
        ]);
        return (int)$this->conn->lastInsertId() ?: false;
    }

    /** Actualizar cita completa (admin/mecánico) */
    public function update(int $id, array $data): bool
    {
        $sql  = "UPDATE citas
                 SET cliente_id=:cliente_id, vehiculo_id=:vehiculo_id, fecha_cita=:fecha_cita,
                     hora_cita=:hora_cita, tipo_servicio=:tipo_servicio, descripcion=:descripcion,
                     estado=:estado, usuario_asignado=:usuario_asignado, notas=:notas, updated_at=NOW()
                 WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'cliente_id'       => $data['cliente_id'],
            'vehiculo_id'      => $data['vehiculo_id'],
            'fecha_cita'       => $data['fecha_cita'],
            'hora_cita'        => $data['hora_cita'],
            'tipo_servicio'    => $data['tipo_servicio'],
            'descripcion'      => $data['descripcion']      ?? null,
            'estado'           => $data['estado']           ?? 'pendiente',
            'usuario_asignado' => $data['usuario_asignado'] ?? null,
            'notas'            => $data['notas']            ?? null,
            'id'               => $id,
        ]);
    }

    /** Actualizar solo el estado (mecánico y cliente con restricciones) */
    public function updateEstado(int $id, string $estado): bool
    {
        $stmt = $this->conn->prepare("UPDATE citas SET estado=:estado, updated_at=NOW() WHERE id=:id");
        return $stmt->execute(['estado' => $estado, 'id' => $id]);
    }

    /** Asignar mecánico (solo admin) */
    public function asignarMecanico(int $citaId, int $mecanicoId): bool
    {
        $stmt = $this->conn->prepare("UPDATE citas SET usuario_asignado=:mid, updated_at=NOW() WHERE id=:id");
        return $stmt->execute(['mid' => $mecanicoId, 'id' => $citaId]);
    }

    /** Eliminar cita */
    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM citas WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Obtiene cliente_id de una cita (para verificar propiedad) */
    public function getClienteId(int $citaId): int
    {
        $stmt = $this->conn->prepare("SELECT cliente_id FROM citas WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $citaId]);
        return (int)($stmt->fetchColumn() ?: 0);
    }

    /** Obtiene mecánico asignado de una cita */
    public function getMecanicoAsignado(int $citaId): int
    {
        $stmt = $this->conn->prepare("SELECT usuario_asignado FROM citas WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $citaId]);
        return (int)($stmt->fetchColumn() ?: 0);
    }
}
