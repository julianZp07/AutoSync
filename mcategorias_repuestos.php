<?php
// models/mcategorias_repuestos.php
require_once __DIR__ . '/../config/config.php';

class McategoriasRepuestos {

    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Obtener todas las categorías activas
    public function getAll($soloActivas = false) {
        $sql = "SELECT * FROM categorias_repuestos";
        if ($soloActivas) $sql .= " WHERE estado = 1";
        $sql .= " ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener categoría por ID
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM categorias_repuestos WHERE id_categoria = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Crear categoría
    public function create($data) {
        $stmt = $this->conn->prepare(
            "INSERT INTO categorias_repuestos (nombre, descripcion) VALUES (?, ?)"
        );
        return $stmt->execute([$data['nombre'], $data['descripcion']]);
    }

    // Actualizar categoría
    public function update($id, $data) {
        $stmt = $this->conn->prepare(
            "UPDATE categorias_repuestos SET nombre=?, descripcion=?, estado=? WHERE id_categoria=?"
        );
        return $stmt->execute([$data['nombre'], $data['descripcion'], $data['estado'], $id]);
    }

    // Eliminar (desactivar) categoría
    public function delete($id) {
        $stmt = $this->conn->prepare("UPDATE categorias_repuestos SET estado=0 WHERE id_categoria=?");
        return $stmt->execute([$id]);
    }
}
?>