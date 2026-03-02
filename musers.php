<?php
/**
 * Modelo de Gestión de Usuarios - AutoSync
 * Usado por el Admin para CRUD completo sobre la tabla usuarios.
 * IMPORTANTE: Solo el controlador cusers.php usa este modelo.
 */
class musers
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = $this->getConnection();
    }

    private function getConnection(): PDO
    {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    /** Obtiene todos los usuarios (sin contraseña) */
    public function getAll(): array
    {
        $sql = "SELECT id, nombre, email, rol, estado, telefono, ultimo_acceso, created_at, updated_at
                FROM usuarios
                ORDER BY created_at DESC";
        return $this->conn->query($sql)->fetchAll();
    }

    /** Obtiene un usuario por ID (sin contraseña) */
    public function getById(int $id): array|false
    {
        $sql = "SELECT id, nombre, email, rol, estado, telefono, foto_perfil, ultimo_acceso, created_at, updated_at
                FROM usuarios WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /** Crea un nuevo usuario */
    public function create(array $data): int|false
    {
        $sql = "INSERT INTO usuarios (nombre, email, password, rol, estado, telefono)
                VALUES (:nombre, :email, :password, :rol, :estado, :telefono)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'nombre'   => $data['nombre'],
            'email'    => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'rol'      => $data['rol'],
            'estado'   => $data['estado'] ?? 'activo',
            'telefono' => $data['telefono'] ?? null,
        ]);
        return (int)$this->conn->lastInsertId() ?: false;
    }

    /** Actualiza datos de un usuario (admin puede cambiar todo excepto contraseña aquí) */
    public function update(int $id, array $data): bool
    {
        $campos = [];
        $params = ['id' => $id];

        $permitidos = ['nombre', 'email', 'rol', 'estado', 'telefono'];
        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $data)) {
                $campos[]        = "$campo = :$campo";
                $params[$campo]  = $data[$campo];
            }
        }

        if (empty($campos)) return false;

        $sql = "UPDATE usuarios SET " . implode(', ', $campos) . ", updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    /** Actualiza perfil propio (nombre, telefono) — cualquier rol */
    public function updateOwnProfile(int $id, array $data): bool
    {
        $sql = "UPDATE usuarios SET nombre = :nombre, telefono = :telefono, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'nombre'   => $data['nombre'],
            'telefono' => $data['telefono'] ?? null,
            'id'       => $id,
        ]);
    }

    /** Cambia la contraseña de un usuario */
    public function updatePassword(int $id, string $newPassword): bool
    {
        $sql = "UPDATE usuarios SET password = :password, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id'       => $id,
        ]);
    }

    /** Elimina un usuario */
    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM usuarios WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Verifica si un email ya existe (excluyendo un ID) */
    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $sql  = "SELECT COUNT(*) FROM usuarios WHERE email = :email AND id != :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['email' => $email, 'id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** Lista mecánicos activos (para asignar a citas/órdenes) */
    public function getMecanicos(): array
    {
        $sql  = "SELECT id, nombre, email FROM usuarios WHERE rol = 'mecanico' AND estado = 'activo' ORDER BY nombre";
        return $this->conn->query($sql)->fetchAll();
    }
}
