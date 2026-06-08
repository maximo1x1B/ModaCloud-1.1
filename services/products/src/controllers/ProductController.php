<?php
class ProductController {

    private function requireAuth() {
        if (!empty($_GET['user_id'])) {
            $_SESSION['user_id'] = $_GET['user_id'];
            $_SESSION['nombre']  = $_GET['nombre']  ?? '';
            $_SESSION['rol']     = $_GET['rol']     ?? 'cliente';
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: http://localhost:8001/login'); exit;
        }
    }

    private function requireAdmin() {
        $this->requireAuth();
        if ($_SESSION['rol'] !== 'admin') {
            http_response_code(403);
            die('<h1>403 — Sin permiso</h1>');
        }
    }

    public function index() {
        $this->requireAuth();

        $db       = getDB();
        $search   = trim($_GET['q'] ?? '');
        $categoria = trim($_GET['categoria'] ?? '');

        $sql    = 'SELECT * FROM products WHERE 1=1';
        $params = [];

        if ($search) {
            $sql .= ' AND (nombre LIKE ? OR descripcion LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($categoria) {
            $sql .= ' AND categoria = ?';
            $params[] = $categoria;
        }

        $sql .= ' ORDER BY created_at DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $productos = $stmt->fetchAll();

        require_once __DIR__ . '/../views/productos.php';
    }

    public function create() {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre      = trim($_POST['nombre']      ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $precio      = trim($_POST['precio']      ?? '');
            $categoria   = trim($_POST['categoria']   ?? '');
            $imagen_url  = trim($_POST['imagen_url']  ?? '');

            if (!$nombre || !$precio) {
                $_SESSION['error'] = 'Nombre y precio son obligatorios.';
                header('Location: /productos/crear'); exit;
            }

            $db   = getDB();
            $stmt = $db->prepare(
                'INSERT INTO products (nombre, descripcion, precio, categoria, imagen_url) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$nombre, $descripcion, $precio, $categoria, $imagen_url]);

            $_SESSION['success'] = 'Producto creado correctamente.';
            header('Location: /productos'); exit;
        }

        $error   = $_SESSION['error']   ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        require_once __DIR__ . '/../views/producto_form.php';
    }

    public function edit() {
        $this->requireAdmin();

        $id = $_GET['id'] ?? null;
        if (!$id) { header('Location: /productos'); exit; }

        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $producto = $stmt->fetch();
        if (!$producto) { header('Location: /productos'); exit; }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre      = trim($_POST['nombre']      ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $precio      = trim($_POST['precio']      ?? '');
            $categoria   = trim($_POST['categoria']   ?? '');
            $imagen_url  = trim($_POST['imagen_url']  ?? '');

            $stmt = $db->prepare(
                'UPDATE products SET nombre=?, descripcion=?, precio=?, categoria=?, imagen_url=? WHERE id=?'
            );
            $stmt->execute([$nombre, $descripcion, $precio, $categoria, $imagen_url, $id]);

            $_SESSION['success'] = 'Producto actualizado.';
            header('Location: /productos'); exit;
        }

        $error   = $_SESSION['error']   ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        require_once __DIR__ . '/../views/producto_form.php';
    }

    public function delete() {
        $this->requireAdmin();

        $id = $_GET['id'] ?? null;
        if (!$id) { header('Location: /productos'); exit; }

        $db   = getDB();
        $stmt = $db->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);

        $_SESSION['success'] = 'Producto eliminado.';
        header('Location: /productos'); exit;
    }

    public function api() {
        $id   = intval($_GET['id'] ?? 0);
        $db   = getDB();
        $stmt = $db->prepare('SELECT id, nombre, precio, imagen_url FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $prod = $stmt->fetch();
        header('Content-Type: application/json');
        echo json_encode($prod ?: []);
        exit;
    }
}