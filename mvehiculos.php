<?php
/**
 * Modelo de Vehículos - AutoSync
 */
class mvehiculos
{
    private PDO $conn;

    public function __construct()
    {
        $dsn     = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
        $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    /** Todos los vehículos con nombre y documento del cliente */
    public function getAll(): array
    {
        $sql = "SELECT v.*,
                       CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                       c.numero_documento AS cliente_documento
                FROM vehiculos v
                JOIN clientes c ON v.cliente_id = c.id
                ORDER BY v.created_at DESC";
        return $this->conn->query($sql)->fetchAll();
    }

    /** Vehículos de un cliente específico */
    public function getByCliente(int $clienteId): array
    {
        $sql  = "SELECT v.*,
                        CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                        c.numero_documento AS cliente_documento
                 FROM vehiculos v
                 JOIN clientes c ON v.cliente_id = c.id
                 WHERE v.cliente_id = :cid ORDER BY v.created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['cid' => $clienteId]);
        return $stmt->fetchAll();
    }

    /** Un vehículo por ID */
    public function getById(int $id): array|false
    {
        $sql  = "SELECT v.*,
                        CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
                        c.numero_documento AS cliente_documento
                 FROM vehiculos v
                 JOIN clientes c ON v.cliente_id = c.id
                 WHERE v.id = :id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /** Crear vehículo */
    public function create(array $data): int|false
    {
        $sql = "INSERT INTO vehiculos (cliente_id, placa, marca, modelo, anio, color, kilometraje, tipo, estado)
                VALUES (:cliente_id, :placa, :marca, :modelo, :anio, :color, :kilometraje, :tipo, :estado)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'cliente_id'  => $data['cliente_id'],
            'placa'       => strtoupper(trim($data['placa'])),
            'marca'       => $data['marca'],
            'modelo'      => $data['modelo'],
            'anio'        => $data['anio'],
            'color'       => $data['color']       ?? null,
            'kilometraje' => $data['kilometraje'] ?? null,
            'tipo'        => $data['tipo']        ?? 'sedan',
            'estado'      => $data['estado']      ?? 'activo',
        ]);
        return (int)$this->conn->lastInsertId() ?: false;
    }

    /** Actualizar vehículo */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE vehiculos
                SET placa=:placa, marca=:marca, modelo=:modelo, anio=:anio,
                    color=:color, kilometraje=:kilometraje, tipo=:tipo, estado=:estado, updated_at=NOW()
                WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'placa'       => strtoupper(trim($data['placa'])),
            'marca'       => $data['marca'],
            'modelo'      => $data['modelo'],
            'anio'        => $data['anio'],
            'color'       => $data['color']       ?? null,
            'kilometraje' => $data['kilometraje'] ?? null,
            'tipo'        => $data['tipo']        ?? 'sedan',
            'estado'      => $data['estado']      ?? 'activo',
            'id'          => $id,
        ]);
    }

    /** Eliminar vehículo */
    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM vehiculos WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Verifica si la placa ya existe */
    public function placaExists(string $placa, int $excludeId = 0): bool
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM vehiculos WHERE placa=:placa AND id != :id");
        $stmt->execute(['placa' => strtoupper(trim($placa)), 'id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** Obtiene el cliente_id de un vehículo (para verificar propiedad) */
    public function getClienteId(int $vehiculoId): int
    {
        $stmt = $this->conn->prepare("SELECT cliente_id FROM vehiculos WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $vehiculoId]);
        return (int)($stmt->fetchColumn() ?: 0);
    }
}