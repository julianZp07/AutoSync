<?php
// models/mrepuestos.php
require_once __DIR__ . '/../config/config.php';

class Mrepuestos {

    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // ─────────────────────────────────────────────
    //  CRUD BÁSICO
    // ─────────────────────────────────────────────

    public function getAll() {
        $sql = "SELECT r.*, c.nombre AS categoria
                FROM repuestos r
                INNER JOIN categorias_repuestos c ON r.id_categoria = c.id_categoria
                ORDER BY c.nombre, r.nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare(
            "SELECT r.*, c.nombre AS categoria
             FROM repuestos r
             INNER JOIN categorias_repuestos c ON r.id_categoria = c.id_categoria
             WHERE r.id_repuesto = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByCategoria($idCategoria) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM repuestos WHERE id_categoria = ? AND estado = 1 ORDER BY nombre ASC"
        );
        $stmt->execute([$idCategoria]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Buscar repuestos activos (para select en órdenes)
    public function getActivosParaSelect() {
        $stmt = $this->conn->prepare(
            "SELECT r.id_repuesto, r.codigo, r.nombre, r.precio_venta, r.stock_actual, r.unidad_medida,
                    c.nombre AS categoria
             FROM repuestos r
             INNER JOIN categorias_repuestos c ON r.id_categoria = c.id_categoria
             WHERE r.estado = 1
             ORDER BY c.nombre, r.nombre ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $stmt = $this->conn->prepare(
            "INSERT INTO repuestos 
             (id_categoria, codigo, nombre, descripcion, marca, unidad_medida, precio_costo, precio_venta, stock_actual, stock_minimo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $result = $stmt->execute([
            $data['id_categoria'],
            $data['codigo'],
            $data['nombre'],
            $data['descripcion'],
            $data['marca'],
            $data['unidad_medida'],
            $data['precio_costo'],
            $data['precio_venta'],
            $data['stock_actual'],
            $data['stock_minimo']
        ]);

        if ($result && $data['stock_actual'] > 0) {
            $id = $this->conn->lastInsertId();
            $this->registrarMovimiento($id, 'entrada', $data['stock_actual'], 0, $data['stock_actual'], 'Stock inicial', null);
        }
        return $result;
    }

    public function update($id, $data) {
        $stmt = $this->conn->prepare(
            "UPDATE repuestos SET
             id_categoria=?, codigo=?, nombre=?, descripcion=?, marca=?,
             unidad_medida=?, precio_costo=?, precio_venta=?, stock_minimo=?, estado=?
             WHERE id_repuesto=?"
        );
        return $stmt->execute([
            $data['id_categoria'],
            $data['codigo'],
            $data['nombre'],
            $data['descripcion'],
            $data['marca'],
            $data['unidad_medida'],
            $data['precio_costo'],
            $data['precio_venta'],
            $data['stock_minimo'],
            $data['estado'],
            $id
        ]);
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("UPDATE repuestos SET estado=0 WHERE id_repuesto=?");
        return $stmt->execute([$id]);
    }

    // ─────────────────────────────────────────────
    //  CONTROL DE STOCK
    // ─────────────────────────────────────────────

    // Ajuste manual de stock (entrada o salida)
    public function ajustarStock($id, $tipo, $cantidad, $motivo, $idUsuario = null) {
        $repuesto = $this->getById($id);
        if (!$repuesto) return false;

        $stockAnterior = $repuesto['stock_actual'];
        $stockNuevo = ($tipo === 'entrada')
            ? $stockAnterior + $cantidad
            : $stockAnterior - $cantidad;

        if ($stockNuevo < 0) return false; // No permite stock negativo

        $stmt = $this->conn->prepare("UPDATE repuestos SET stock_actual=? WHERE id_repuesto=?");
        $stmt->execute([$stockNuevo, $id]);

        $this->registrarMovimiento($id, $tipo, $cantidad, $stockAnterior, $stockNuevo, null, $motivo, $idUsuario);
        return true;
    }

    // Descontar stock al usar en orden
    public function descontarStockOrden($idRepuesto, $cantidad, $idOrden, $idUsuario = null) {
        $repuesto = $this->getById($idRepuesto);
        if (!$repuesto || $repuesto['stock_actual'] < $cantidad) return false;

        $stockAnterior = $repuesto['stock_actual'];
        $stockNuevo    = $stockAnterior - $cantidad;

        $stmt = $this->conn->prepare("UPDATE repuestos SET stock_actual=? WHERE id_repuesto=?");
        $stmt->execute([$stockNuevo, $idRepuesto]);

        $this->registrarMovimiento($idRepuesto, 'salida', $cantidad, $stockAnterior, $stockNuevo,
            'Orden #' . $idOrden, 'Uso en orden de trabajo', $idUsuario);
        return true;
    }

    // Reponer stock (al quitar repuesto de una orden)
    public function reponerStockOrden($idRepuesto, $cantidad, $idOrden) {
        $repuesto = $this->getById($idRepuesto);
        if (!$repuesto) return false;

        $stockAnterior = $repuesto['stock_actual'];
        $stockNuevo    = $stockAnterior + $cantidad;

        $stmt = $this->conn->prepare("UPDATE repuestos SET stock_actual=? WHERE id_repuesto=?");
        $stmt->execute([$stockNuevo, $idRepuesto]);

        $this->registrarMovimiento($idRepuesto, 'entrada', $cantidad, $stockAnterior, $stockNuevo,
            'Orden #' . $idOrden, 'Reposición al eliminar de orden');
        return true;
    }

    // Repuestos con stock bajo (stock_actual <= stock_minimo)
    public function getStockBajo() {
        $stmt = $this->conn->prepare(
            "SELECT r.*, c.nombre AS categoria
             FROM repuestos r
             INNER JOIN categorias_repuestos c ON r.id_categoria = c.id_categoria
             WHERE r.stock_actual <= r.stock_minimo AND r.estado = 1
             ORDER BY r.stock_actual ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarStockBajo() {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM repuestos WHERE stock_actual <= stock_minimo AND estado = 1"
        );
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    // ─────────────────────────────────────────────
    //  MOVIMIENTOS / HISTORIAL
    // ─────────────────────────────────────────────

    private function registrarMovimiento($idRepuesto, $tipo, $cantidad, $stockAnterior, $stockNuevo, $referencia = null, $motivo = null, $idUsuario = null) {
        $stmt = $this->conn->prepare(
            "INSERT INTO movimientos_inventario 
             (id_repuesto, tipo, cantidad, stock_anterior, stock_nuevo, referencia, motivo, id_usuario)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$idRepuesto, $tipo, $cantidad, $stockAnterior, $stockNuevo, $referencia, $motivo, $idUsuario]);
    }

    public function getMovimientos($idRepuesto = null, $limite = 100) {
        $sql = "SELECT m.*, r.nombre AS repuesto, r.codigo,
                       u.nombre AS usuario
                FROM movimientos_inventario m
                INNER JOIN repuestos r ON m.id_repuesto = r.id_repuesto
                LEFT JOIN users u ON m.id_usuario = u.id_user";
        $params = [];
        if ($idRepuesto) {
            $sql .= " WHERE m.id_repuesto = ?";
            $params[] = $idRepuesto;
        }
        $sql .= " ORDER BY m.created_at DESC LIMIT ?";
        $params[] = $limite;
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ─────────────────────────────────────────────
    //  REPUESTOS EN ÓRDENES
    // ─────────────────────────────────────────────

    public function getRepuestosPorOrden($idOrden) {
        $stmt = $this->conn->prepare(
            "SELECT orep.*, r.nombre AS repuesto, r.codigo, r.unidad_medida
             FROM orden_repuestos orep
             INNER JOIN repuestos r ON orep.id_repuesto = r.id_repuesto
             WHERE orep.id_orden = ?"
        );
        $stmt->execute([$idOrden]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function agregarRepuestoOrden($idOrden, $idRepuesto, $cantidad, $precioUnitario, $idUsuario = null) {
        // Verificar stock
        $repuesto = $this->getById($idRepuesto);
        if (!$repuesto || $repuesto['stock_actual'] < $cantidad) {
            return ['ok' => false, 'msg' => 'Stock insuficiente. Disponible: ' . ($repuesto['stock_actual'] ?? 0)];
        }

        // Registrar en orden_repuestos
        $stmt = $this->conn->prepare(
            "INSERT INTO orden_repuestos (id_orden, id_repuesto, cantidad, precio_unitario)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$idOrden, $idRepuesto, $cantidad, $precioUnitario]);

        // Descontar stock
        $this->descontarStockOrden($idRepuesto, $cantidad, $idOrden, $idUsuario);

        return ['ok' => true, 'msg' => 'Repuesto agregado correctamente'];
    }

    public function eliminarRepuestoOrden($idOrdenRepuesto, $idUsuario = null) {
        // Recuperar datos antes de eliminar
        $stmt = $this->conn->prepare("SELECT * FROM orden_repuestos WHERE id_orden_repuesto = ?");
        $stmt->execute([$idOrdenRepuesto]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) return false;

        // Reponer stock
        $this->reponerStockOrden($item['id_repuesto'], $item['cantidad'], $item['id_orden']);

        // Eliminar registro
        $stmt = $this->conn->prepare("DELETE FROM orden_repuestos WHERE id_orden_repuesto = ?");
        return $stmt->execute([$idOrdenRepuesto]);
    }

    public function getTotalRepuestosOrden($idOrden) {
        $stmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(subtotal), 0) FROM orden_repuestos WHERE id_orden = ?"
        );
        $stmt->execute([$idOrden]);
        return $stmt->fetchColumn();
    }

    // ─────────────────────────────────────────────
    //  ESTADÍSTICAS
    // ─────────────────────────────────────────────

    public function getEstadisticas() {
        $stats = [];

        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM repuestos WHERE estado = 1");
        $stmt->execute();
        $stats['total_repuestos'] = $stmt->fetchColumn();

        $stmt = $this->conn->prepare("SELECT COALESCE(SUM(stock_actual * precio_costo), 0) FROM repuestos WHERE estado = 1");
        $stmt->execute();
        $stats['valor_inventario'] = $stmt->fetchColumn();

        $stats['stock_bajo'] = $this->contarStockBajo();

        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM categorias_repuestos WHERE estado = 1");
        $stmt->execute();
        $stats['total_categorias'] = $stmt->fetchColumn();

        return $stats;
    }
}
?>