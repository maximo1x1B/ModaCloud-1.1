<?php

class Supplier {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Obtener todos los proveedores
    public function getAll() {
        $stmt = $this->db->query("SELECT * FROM suppliers ORDER BY id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener un proveedor por ID
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 🌟 CREAR: Esta versión mapea inputs con minúsculas y mayúsculas por si acaso
    public function create($data) {
        // Normalizamos las llaves para que acepte tanto "Nombre" como "nombre"
        $nombre   = $data['Nombre']   ?? ($data['nombre'] ?? '');
        $rfc      = $data['RFC']      ?? ($data['rfc'] ?? '');
        $telefono = $data['Teléfono'] ?? ($data['telefono'] ?? '');
        $email    = $data['Email']    ?? ($data['email'] ?? '');

        $sql = "INSERT INTO suppliers (nombre, rfc, telefono, email) VALUES (:nombre, :rfc, :telefono, :email)";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([
            ':nombre'   => $nombre,
            ':rfc'      => $rfc,
            ':telefono' => $telefono,
            ':email'    => $email
        ]);
    }

    // Actualizar un proveedor
    public function update($id, $data) {
        $nombre   = $data['Nombre']   ?? ($data['nombre'] ?? '');
        $rfc      = $data['RFC']      ?? ($data['rfc'] ?? '');
        $telefono = $data['Teléfono'] ?? ($data['telefono'] ?? '');
        $email    = $data['Email']    ?? ($data['email'] ?? '');

        $sql = "UPDATE suppliers SET nombre = :nombre, rfc = :rfc, telefono = :telefono, email = :email WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([
            ':id'       => $id,
            ':nombre'   => $nombre,
            ':rfc'      => $rfc,
            ':telefono' => $telefono,
            ':email'    => $email
        ]);
    }

    // Eliminar un proveedor
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM suppliers WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
