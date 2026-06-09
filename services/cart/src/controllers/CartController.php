<?php
class CartController {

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

    private function sessionParams() {
        return http_build_query([
            'user_id' => $_SESSION['user_id'],
            'nombre'  => $_SESSION['nombre'],
            'rol'     => $_SESSION['rol'],
        ]);
    }

    private function fetchJson($url) {
        $resp = @file_get_contents($url);
        if (!$resp) return null;
        // Quitar BOM si existe
        $resp = ltrim($resp, "\xEF\xBB\xBF");
        $data = json_decode($resp, true);
        return (json_last_error() === JSON_ERROR_NONE && is_array($data)) ? $data : null;
    }

    private function getProducto($product_id) {
        $data = $this->fetchJson('http://products/api/producto?id=' . $product_id);
        return $data ?? ['nombre' => 'Producto #'.$product_id, 'precio' => 0, 'imagen_url' => '', 'categoria' => ''];
    }

    private function getStock($product_id) {
        $data = $this->fetchJson('http://inventory/api/stock?product_id=' . $product_id);
        return isset($data['cantidad']) ? (int)$data['cantidad'] : 99;
    }

    public function index() {
        $this->requireAuth();

        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM cart WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $items = $stmt->fetchAll();

        $productos = [];
        $total     = 0;
        foreach ($items as $item) {
            $prod     = $this->getProducto($item['product_id']);
            $stock    = $this->getStock($item['product_id']);
            $precio   = (float)($prod['precio'] ?? 0);
            $cantidad = (int)$item['cantidad'];
            $subtotal = $precio * $cantidad;
            $total   += $subtotal;
            $productos[] = [
                'product_id'       => $item['product_id'],
                'cantidad'         => $cantidad,
                'nombre'           => $prod['nombre']     ?? 'Producto #'.$item['product_id'],
                'precio'           => $precio,
                'imagen_url'       => $prod['imagen_url'] ?? '',
                'categoria'        => $prod['categoria']  ?? '',
                'stock_disponible' => $stock,
                'agotado'          => $stock <= 0,
                'subtotal'         => $subtotal,
            ];
        }

        $error   = $_SESSION['error']   ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        require_once __DIR__ . '/../views/carrito.php';
    }

    public function agregar() {
        $this->requireAuth();

        $product_id = intval($_POST['product_id'] ?? 0);
        $cantidad   = intval($_POST['cantidad']   ?? 1);

        if (!$product_id || $cantidad < 1) {
            header('Location: http://localhost:8002/productos?' . $this->sessionParams()); exit;
        }

        $db   = getDB();
        $stmt = $db->prepare(
            'INSERT INTO cart (user_id, product_id, cantidad)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE cantidad = cantidad + ?'
        );
        $stmt->execute([$_SESSION['user_id'], $product_id, $cantidad, $cantidad]);

        $_SESSION['success'] = 'Producto agregado al carrito.';
        header('Location: /carrito?' . $this->sessionParams()); exit;
    }

    public function actualizar() {
        $this->requireAuth();

        $product_id = intval($_GET['id'] ?? $_POST['product_id'] ?? 0);
        $accion     = $_GET['accion'] ?? null;

        if (!$product_id) { header('Location: /carrito?' . $this->sessionParams()); exit; }

        $db   = getDB();
        $stmt = $db->prepare('SELECT cantidad FROM cart WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        $row    = $stmt->fetch();
        $actual = (int)($row['cantidad'] ?? 0);

        if ($accion === 'sumar') {
            $nueva = $actual + 1;
        } elseif ($accion === 'restar') {
            $nueva = $actual - 1;
        } else {
            $nueva = intval($_POST['cantidad'] ?? 1);
        }

        if ($nueva < 1) {
            $stmt = $db->prepare('DELETE FROM cart WHERE user_id = ? AND product_id = ?');
            $stmt->execute([$_SESSION['user_id'], $product_id]);
        } else {
            $stmt = $db->prepare('UPDATE cart SET cantidad = ? WHERE user_id = ? AND product_id = ?');
            $stmt->execute([$nueva, $_SESSION['user_id'], $product_id]);
        }

        header('Location: /carrito?' . $this->sessionParams()); exit;
    }

    public function quitar() {
        $this->requireAuth();

        $product_id = intval($_GET['id'] ?? $_GET['product_id'] ?? 0);
        if (!$product_id) { header('Location: /carrito?' . $this->sessionParams()); exit; }

        $db   = getDB();
        $stmt = $db->prepare('DELETE FROM cart WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$_SESSION['user_id'], $product_id]);

        $_SESSION['success'] = 'Producto eliminado del carrito.';
        header('Location: /carrito?' . $this->sessionParams()); exit;
    }

    public function vaciar() {
        $this->requireAuth();

        $db   = getDB();
        $stmt = $db->prepare('DELETE FROM cart WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);

        $_SESSION['success'] = 'Carrito vaciado.';
        header('Location: /carrito?' . $this->sessionParams()); exit;
    }

    public function confirmar() {
        $this->requireAuth();

        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM cart WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $items = $stmt->fetchAll();

        if (empty($items)) {
            $_SESSION['error'] = 'Tu carrito está vacío.';
            header('Location: /carrito?' . $this->sessionParams()); exit;
        }

        // Verificar stock de todos los productos primero
        foreach ($items as $item) {
            $stock = $this->getStock($item['product_id']);
            if ($stock < (int)$item['cantidad']) {
                $prod = $this->getProducto($item['product_id']);
                $_SESSION['error'] = 'Stock insuficiente para ' . $prod['nombre'] . '. Solo hay ' . $stock . ' disponibles.';
                header('Location: /carrito?' . $this->sessionParams()); exit;
            }
        }

        // Descontar stock en inventory via HTTP POST
        foreach ($items as $item) {
            $context = stream_context_create([
                'http' => [
                    'method'  => 'POST',
                    'header'  => 'Content-Type: application/x-www-form-urlencoded',
                    'content' => http_build_query([
                        'product_id'      => $item['product_id'],
                        'cantidad'        => $item['cantidad'],
                        'stock_minimo'    => 5,
                        'tipo_movimiento' => 'salida',
                    ]),
                ]
            ]);
            @file_get_contents('http://inventory/api/descontar', false, $context);
        }

        // Vaciar carrito
        $stmt = $db->prepare('DELETE FROM cart WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);

        $_SESSION['success'] = '¡Pedido confirmado! Gracias por tu compra.';
        header('Location: /carrito?' . $this->sessionParams()); exit;
    }
}