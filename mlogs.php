<?php
/**
 * Modelo de Logs - AutoSync
 * Registra todas las acciones del sistema para auditoría.
 * IMPORTANTE: Los logs son INMUTABLES. Solo INSERT, nunca UPDATE/DELETE.
 */
class mlogs
{
    private PDO $conn;

    public function __construct()
    {
        $dsn     = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
        $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    /**
     * Registra una entrada en el log de auditoría.
     * NUNCA exponer passwords, tokens ni datos financieros en $detalle.
     */
    public function registrar(?int $usuarioId, string $email, string $rol, string $accion, string $detalle = ''): bool
    {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            // Soporte para proxies (X-Forwarded-For)
            if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
            }

            $sql  = "INSERT INTO logs (usuario_id, usuario_email, rol, accion, detalle, ip, fecha)
                     VALUES (:usuario_id, :email, :rol, :accion, :detalle, :ip, NOW())";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                'usuario_id' => $usuarioId,
                'email'      => $email,
                'rol'        => $rol,
                'accion'     => strtoupper($accion),
                'detalle'    => $detalle,
                'ip'         => trim($ip),
            ]);
        } catch (Exception $e) {
            error_log("Error al registrar log: " . $e->getMessage());
            return false;
        }
    }

    /** Obtiene todos los logs (solo admin) */
    public function getAll(int $limit = 500): array
    {
        $sql = "SELECT * FROM logs ORDER BY fecha DESC LIMIT :limit";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Filtra logs por rango de fecha, rol o acción */
    public function filtrar(array $filtros = []): array
    {
        $where  = [];
        $params = [];

        if (!empty($filtros['rol'])) {
            $where[]        = "rol = :rol";
            $params['rol']  = $filtros['rol'];
        }
        if (!empty($filtros['accion'])) {
            $where[]           = "accion = :accion";
            $params['accion']  = strtoupper($filtros['accion']);
        }
        if (!empty($filtros['desde'])) {
            $where[]           = "fecha >= :desde";
            $params['desde']   = $filtros['desde'];
        }
        if (!empty($filtros['hasta'])) {
            $where[]           = "fecha <= :hasta";
            $params['hasta']   = $filtros['hasta'] . ' 23:59:59';
        }
        if (!empty($filtros['usuario_id'])) {
            $where[]                 = "usuario_id = :usuario_id";
            $params['usuario_id']    = (int)$filtros['usuario_id'];
        }

        $sql = "SELECT * FROM logs";
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);
        $sql .= " ORDER BY fecha DESC LIMIT 1000";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
