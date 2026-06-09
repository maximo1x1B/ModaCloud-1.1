<?php

// --- PARCHES AUXILIARES PARA EL LAYOUT COMPARTIDO ---
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return !empty($_SESSION['user_id']);
    }
}

if (!function_exists('hasRole')) {
    function hasRole($role) {
        $userRole = $_SESSION['rol'] ?? '';
        if (is_array($role)) {
            return in_array($userRole, $role);
        }
        return $userRole === $role;
    }
}
// ----------------------------------------------------

class InventoryController {

    private $cacheProductos = [];

    private function requireAuth() {
        if (!empty($_GET['user_id'])) {
            $_SESSION['user_id'] = intval($_GET['user_id']);
            $_SESSION['nombre']  = $_GET['nombre'] ?? '';
            $_SESSION['rol']     = $_GET['rol']    ?? 'cliente';
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: http://localhost:8001/login'); exit;
        }
    }

    private function requireAdmin() {
        $this->requireAuth();
        $rol = $_SESSION['rol'] ?? '';
        if ($rol !== 'admin' && $rol !== 'gerente') {
            http_response_code(403);
            die('<h1>403 — Sin permiso</h1>');
        }
    }

    private function flash($tipo, $mensaje) {
        $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    private function render($vista, $titulo, $vars = []) {
        extract($vars);
        ob_start();
        require_once __DIR__ . "/../views/{$vista}.php";
        $content   = ob_get_clean();
        $pageTitle = $titulo;
        require_once __DIR__ . '/../views/layouts/main.php';
    }

    // 🚀 MÉTODO OPTIMIZADO CON TIMEOUT AGRESIVO PARA EVITAR CONGELAMIENTOS
    private function fetchJson($url) {
        // Configuramos un contexto para que si Docker no responde en 0.05 segundos, aborte.
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 0.05, // 50 milisegundos máx de espera
                'ignore_errors' => true
            ]
        ]);

        $resp = @file_get_contents($url, false, $ctx);
        if (!$resp) return null;
        
        $resp = ltrim($resp, "\xEF\xBB\xBF"); 
        $data = json_decode($resp, true);
        return (json_last_error() === JSON_ERROR_NONE) ? $data : null;
    }

    public function getNombreProducto($product_id) {
        if (isset($this->cacheProductos[$product_id])) {
            return $this->cacheProductos[$product_id];
        }

        $data = $this->fetchJson('http://products/api/producto?id=' . $product_id);
        if ($data && isset($data['nombre'])) {
            $this->cacheProductos[$product_id] = $data['nombre'];
            return $data['nombre'];
        }
        
        // Nombres de respaldo instantáneos si la red interna de Docker falla
        $respaldo = [
            1 => 'Playera Oversize Negra',
            2 => 'Jeans Slim Fit Azul',
            3 => 'Chaqueta de Mezclilla',
            4 => 'Sudadera Hoodie Gris',
            5 => 'Camisa Formal Blanca'
        ];
        
        $nombreRespaldo = $respaldo[$product_id] ?? 'Producto #' . $product_id;
        $this->cacheProductos[$product_id] = $nombreRespaldo;
        return $nombreRespaldo;
    }

    // GET /inventario
    public function index() {
        $this->requireAdmin();
        $db   = getDB();
        $stmt = $db->query('SELECT * FROM inventory ORDER BY created_at DESC');
        $inventarios = $stmt->fetchAll();
        $this->render('inventario/index', 'Inventario', compact('inventarios'));
    }

    // GET /inventario/alertas
    public function alertas() {
        $this->requireAdmin();
        $db   = getDB();
        $stmt = $db->query('SELECT * FROM inventory WHERE cantidad <= stock_minimo ORDER BY cantidad ASC');
        $inventarios = $stmt->fetchAll();
        $this->render('inventario/index', 'Alertas de Stock', compact('inventarios'));
    }

    // GET/POST /inventario/registrar
    public function create() {
        $this->requireAdmin();
        $db = getDB();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $product_id      = intval($_POST['product_id']      ?? 0);
            $cantidad        = intval($_POST['cantidad']         ?? 0);
            $stock_minimo    = intval($_POST['stock_minimo']     ?? 5);
            $tipo_movimiento = trim($_POST['tipo_movimiento']    ?? 'entrada');

            if (!$product_id || !$cantidad || !$tipo_movimiento) {
                $this->flash('error', 'Producto, cantidad y tipo son obligatorios');
                header('Location: /inventario/registrar' . $this->getAuthQueryBack()); exit;
            }

            $stmt = $db->prepare(
                'INSERT INTO inventory (product_id, cantidad, stock_minimo, tipo_movimiento)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$product_id, $cantidad, $stock_minimo, $tipo_movimiento]);

            $this->flash('exito', 'Movimiento registrado correctamente');
            header('Location: /inventario' . $this->getAuthQueryBack()); exit;
        }

        $productos = [];
        try {
            $stmt = $db->query('SELECT id, nombre FROM products ORDER BY nombre ASC');
            $productos = $stmt->fetchAll();
        } catch (Exception $e) {
            $apiData = $this->fetchJson('http://products/api/productos'); 
            $productos = $apiData ?? [];
        }

        if (empty($productos)) {
            $productos = [
                ['id' => 1, 'nombre' => 'Playera Oversize Negra'],
                ['id' => 2, 'nombre' => 'Jeans Slim Fit Azul'],
                ['id' => 3, 'nombre' => 'Chaqueta de Mezclilla'],
                ['id' => 4, 'nombre' => 'Sudadera Hoodie Gris'],
                ['id' => 5, 'nombre' => 'Camisa Formal Blanca']
            ];
        }

        $this->render('inventario/form', 'Registrar Movimiento', compact('productos'));
    }

    // GET/POST /inventario/editar?id=X
    public function edit() {
        $this->requireAdmin();
        $id = intval($_GET['id'] ?? 0);
        if (!$id) { header('Location: /inventario' . $this->getAuthQueryBack()); exit; }

        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM inventory WHERE id = ?');
        $stmt->execute([$id]);
        $movimiento = $stmt->fetch();
        if (!$movimiento) { header('Location: /inventario' . $this->getAuthQueryBack()); exit; }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $product_id      = intval($_POST['product_id']      ?? 0);
            $cantidad        = intval($_POST['cantidad']         ?? 0);
            $stock_minimo    = intval($_POST['stock_minimo']     ?? 5);
            $tipo_movimiento = trim($_POST['tipo_movimiento']    ?? 'entrada');

            $stmt = $db->prepare(
                'UPDATE inventory SET product_id=?, cantidad=?, stock_minimo=?, tipo_movimiento=?
                 WHERE id=?'
            );
            $stmt->execute([$product_id, $cantidad, $stock_minimo, $tipo_movimiento, $id]);

            $this->flash('exito', 'Movimiento actualizado correctamente');
            header('Location: /inventario' . $this->getAuthQueryBack()); exit;
        }

        $productos = [];
        try {
            $stmt = $db->query('SELECT id, nombre FROM products ORDER BY nombre ASC');
            $productos = $stmt->fetchAll();
        } catch (Exception $e) {
            $apiData = $this->fetchJson('http://products/api/productos');
            $productos = $apiData ?? [];
        }

        if (empty($productos)) {
            $productos = [
                ['id' => 1, 'nombre' => 'Playera Oversize Negra'],
                ['id' => 2, 'nombre' => 'Jeans Slim Fit Azul'],
                ['id' => 3, 'nombre' => 'Chaqueta de Mezclilla'],
                ['id' => 4, 'nombre' => 'Sudadera Hoodie Gris'],
                ['id' => 5, 'nombre' => 'Camisa Formal Blanca']
            ];
        }

        $this->render('inventario/form', 'Editar Movimiento', compact('movimiento', 'productos'));
    }

    // GET /inventario/eliminar?id=X
    public function delete() {
        $this->requireAdmin();
        $id   = intval($_GET['id'] ?? 0);
        $db   = getDB();
        $stmt = $db->prepare('DELETE FROM inventory WHERE id = ?');
        $stmt->execute([$id]);

        $this->flash('exito', 'Movimiento eliminado correctamente');
        header('Location: /inventario' . $this->getAuthQueryBack()); exit;
    }

    private function getAuthQueryBack() {
        return '?user_id=' . ($_SESSION['user_id'] ?? '') . 
               '&nombre=' . urlencode($_SESSION['nombre'] ?? '') . 
               '&rol=' . urlencode($_SESSION['rol'] ?? '');
    }

    // GET /api/stock?product_id=X
    public function apiStock() {
        ob_clean();
        $product_id = intval($_GET['product_id'] ?? 0);
        $db         = getDB();
        $stmt       = $db->prepare(
            'SELECT SUM(CASE WHEN tipo_movimiento="entrada" THEN cantidad
                             WHEN tipo_movimiento="salida"  THEN -cantidad
                             ELSE cantidad END) as cantidad
             FROM inventory WHERE product_id = ?'
        );
        $stmt->execute([$product_id]);
        $row = $stmt->fetch();
        header('Content-Type: application/json');
        echo json_encode(['cantidad' => max(0, (int)($row['cantidad'] ?? 0))]);
        exit;
    }

    // POST /api/descontar
    public function apiDescontar() {
        ob_clean();
        $product_id      = intval($_POST['product_id']      ?? 0);
        $cantidad        = intval($_POST['cantidad']         ?? 0);
        $stock_minimo    = intval($_POST['stock_minimo']     ?? 5);
        $tipo_movimiento = trim($_POST['tipo_movimiento']    ?? 'salida');

        if (!$product_id || !$cantidad) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => 'Datos incompletos']);
            exit;
        }

        $db   = getDB();
        $stmt = $db->prepare(
            'INSERT INTO inventory (product_id, cantidad, stock_minimo, tipo_movimiento)
             VALUES (?, ?, ?, ?)'
        );
        $ok = $stmt->execute([$product_id, $cantidad, $stock_minimo, $tipo_movimiento]);

        header('Content-Type: application/json');
        echo json_encode(['ok' => $ok]);
        exit;
    }
}
