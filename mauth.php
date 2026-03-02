<?php
/**
 * Modelo de Autenticación - AutoSync
 * Maneja la autenticación de usuarios
 */

class mauth {
    private $conn;
   
    public function __construct() {
        $this->conn = $this->getConnection();
    }
   
    private function getConnection() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            return new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Error de conexión a BD: " . $e->getMessage());
            throw new Exception("Error de conexión a la base de datos");
        }
    }
   
    public function authenticate($email, $password) {
        try {
            error_log("DEBUG MAUTH: Buscando usuario con email: " . $email);
            $sql = "SELECT id, nombre, email, password, rol, estado
                    FROM usuarios
                    WHERE email = :email
                    LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if (!$user) {
                error_log("DEBUG MAUTH: NO se encontró usuario con ese email");
                return false;
            }

            error_log("DEBUG MAUTH: Usuario encontrado - ID: " . $user['id'] . ", Estado: " . $user['estado']);

            if ($user['estado'] !== 'activo') {
                error_log("DEBUG MAUTH: Usuario NO está activo. Estado actual: " . $user['estado']);
                return false;
            }

            if (password_verify($password, $user['password'])) {
                error_log("DEBUG MAUTH: ✅ Contraseña CORRECTA");
                unset($user['password']);
                return $user;
            }

            error_log("DEBUG MAUTH: ❌ Contraseña INCORRECTA");
            return false;

        } catch (PDOException $e) {
            error_log("Error en authenticate: " . $e->getMessage());
            return false;
        }
    }

    public function updateUltimoAcceso(int $id): void {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id"
            );
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            error_log("Error en updateUltimoAcceso: " . $e->getMessage());
        }
    }
   
    public function findByEmail($email) {
        try {
            $sql  = "SELECT id, nombre, email, rol, estado
                     FROM usuarios WHERE email = :email LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute(['email' => $email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error en findByEmail: " . $e->getMessage());
            return false;
        }
    }
   
    public function findById($id) {
        try {
            $sql  = "SELECT id, nombre, email, rol, estado, created_at
                     FROM usuarios WHERE id = :id LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute(['id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error en findById: " . $e->getMessage());
            return false;
        }
    }
   
    public function create($data) {
        try {
            $sql  = "INSERT INTO usuarios (nombre, email, password, rol, estado, telefono)
                     VALUES (:nombre, :email, :password, :rol, :estado, :telefono)";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                'nombre'   => $data['nombre'],
                'email'    => $data['email'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'rol'      => $data['rol']    ?? 'cliente',
                'estado'   => $data['estado'] ?? 'activo',
                'telefono' => !empty($data['telefono']) ? $data['telefono'] : null,
            ]);
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error en create: " . $e->getMessage());
            return false;
        }
    }
   
    public function updatePassword($userId, $newPassword) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE usuarios SET password = :password WHERE id = :id"
            );
            return $stmt->execute([
                'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                'id'       => $userId
            ]);
        } catch (PDOException $e) {
            error_log("Error en updatePassword: " . $e->getMessage());
            return false;
        }
    }
   
    public function logFailedAttempt($email) {
        error_log("Intento de login fallido para: " . $email);
    }
   
    public function emailExists($email) {
        try {
            $sql  = "SELECT COUNT(*) as count FROM usuarios WHERE email = :email";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute(['email' => $email]);
            $result = $stmt->fetch();
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Error en emailExists: " . $e->getMessage());
            return false;
        }
    }

} // fin clase mauth

function generarToken($usuario) {
    $payload = [
        'id'  => $usuario['id'],
        'rol' => $usuario['rol'],
        'exp' => time() + 3600
    ];
    return JWT::encode($payload, JWT_SECRET, 'HS256');
}
?>