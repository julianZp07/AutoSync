<?php
/**
 * Modelo de Clientes - AutoSync
 */
class mclientes
{
    private PDO $conn;

    public function __construct()
    {
        $dsn     = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    /** Todos los clientes */
    public function getAll(): array
    {
        return $this->conn
            ->query("SELECT * FROM clientes ORDER BY created_at DESC")
            ->fetchAll();
    }

    /** Un cliente por ID */
    public function getById(int $id): array|false
    {
        $stmt = $this->conn->prepare("SELECT * FROM clientes WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /** Buscar cliente por número de documento */
    public function getByDocumento(string $doc): array|false
    {
        $stmt = $this->conn->prepare("SELECT * FROM clientes WHERE numero_documento = :doc LIMIT 1");
        $stmt->execute(['doc' => $doc]);
        return $stmt->fetch();
    }

    /** Buscar cliente por email */
    public function getByEmail(string $email): array|false
    {
        $stmt = $this->conn->prepare("SELECT * FROM clientes WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }

    /** Buscar clientes por nombre o documento (para autocompletado) */
    public function search(string $q): array
    {
        $like = '%' . $q . '%';
        $sql  = "SELECT id, nombre, apellido, numero_documento, telefono, email
                 FROM clientes
                 WHERE estado = 'activo'
                   AND (
                     nombre           LIKE :q1
                     OR apellido      LIKE :q2
                     OR numero_documento LIKE :q3
                     OR CONCAT(nombre,' ',apellido) LIKE :q4
                   )
                 ORDER BY nombre ASC
                 LIMIT 10";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like]);
        return $stmt->fetchAll();
    }

    /** Crear cliente */
    public function create(array $data): int|false
    {
        $sql  = "INSERT INTO clientes
                    (nombre, apellido, email, telefono, direccion, ciudad,
                     tipo_documento, numero_documento, estado)
                 VALUES
                    (:nombre, :apellido, :email, :telefono, :direccion, :ciudad,
                     :tipo_documento, :numero_documento, :estado)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'nombre'           => $data['nombre'],
            'apellido'         => $data['apellido']         ?? '',
            'email'            => $data['email']            ?? null,
            'telefono'         => $data['telefono']         ?? null,
            'direccion'        => $data['direccion']        ?? null,
            'ciudad'           => $data['ciudad']           ?? null,
            'tipo_documento'   => $data['tipo_documento']   ?? 'CC',
            'numero_documento' => $data['numero_documento'] ?? '000000000',
            'estado'           => $data['estado']           ?? 'activo',
        ]);
        return (int)$this->conn->lastInsertId() ?: false;
    }

    /** Actualizar cliente */
    public function update(int $id, array $data): bool
    {
        $sql  = "UPDATE clientes
                 SET nombre=:nombre, apellido=:apellido, email=:email,
                     telefono=:telefono, direccion=:direccion, ciudad=:ciudad,
                     tipo_documento=:tipo_documento, numero_documento=:numero_documento,
                     estado=:estado, updated_at=NOW()
                 WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'nombre'           => $data['nombre'],
            'apellido'         => $data['apellido']         ?? '',
            'email'            => $data['email']            ?? null,
            'telefono'         => $data['telefono']         ?? null,
            'direccion'        => $data['direccion']        ?? null,
            'ciudad'           => $data['ciudad']           ?? null,
            'tipo_documento'   => $data['tipo_documento']   ?? 'CC',
            'numero_documento' => $data['numero_documento'] ?? '',
            'estado'           => $data['estado']           ?? 'activo',
            'id'               => $id,
        ]);
    }

    /** Eliminar cliente */
    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM clientes WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Verificar si un documento ya existe (excluyendo un ID) */
    public function documentoExists(string $doc, int $excludeId = 0): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM clientes WHERE numero_documento = :doc AND id != :id"
        );
        $stmt->execute(['doc' => $doc, 'id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** Verificar si un email ya existe (excluyendo un ID) */
    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM clientes WHERE email = :email AND id != :id"
        );
        $stmt->execute(['email' => $email, 'id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}