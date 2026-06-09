<?php
require_once __DIR__ . '/../models/Supplier.php';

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

class SupplierController {
    private $supplierModel;

    public function __construct() {
        $db = getDB();
        $this->supplierModel = new Supplier($db);
    }

    private function requireAuth() {
        if (!empty($_GET['user_id'])) {
            $_SESSION['user_id'] = intval($_GET['user_id']);
            $_SESSION['nombre']  = $_GET['nombre'] ?? '';
            $_SESSION['rol']     = $_GET['rol']    ?? 'cliente';
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: http://localhost:8001/login');
            exit;
        }
    }

    private function requireAdmin() {
        $this->requireAuth();
        $rol = $_SESSION['rol'] ?? '';
        if ($rol !== 'admin' && $rol !== 'gerente') {
            http_response_code(403);
            die('<h1>403 — Sin permiso (Se requiere Admin o Gerente)</h1>');
        }
    }

    private function getAuthQuery() {
        return '?user_id=' . ($_SESSION['user_id'] ?? '') . 
               '&nombre=' . urlencode($_SESSION['nombre'] ?? '') . 
               '&rol=' . urlencode($_SESSION['rol'] ?? '');
    }

    // 🛠️ FUNCIÓN INTERNA PARA RENDERIZAR PASE LO QUE PASE (BLINDADA EN INGLÉS/ESPAÑOL)
    private function render($viewPath, $data = []) {
        extract($data); // Convierte las llaves del array en variables independientes
        $authQuery = $this->getAuthQuery();
        
        // Detectar la ruta correcta del archivo físico
        $view = __DIR__ . '/../views/' . $viewPath;
        if (!file_exists($view)) {
            $view = __DIR__ . '/../views/suppliers/' . basename($viewPath);
        }

        // Captura de contenido en búfer
        if (file_exists($view)) {
            ob_start();
            include $view;
            $content = ob_get_clean();
        } else {
            $content = "<h2>Error: No se encontró la vista en views/{$viewPath}</h2><p>Verifica la estructura de archivos.</p>";
        }

        // Inclusión del layout base
        include __DIR__ . '/../views/layouts/main.php';
    }

    public function index() {
        $this->requireAuth();
        $suppliers = $this->supplierModel->getAll();
        
        // Enviamos las variables duplicadas en ambos idiomas para blindar la vista index
        $this->render('proveedores/index.php', [
            'suppliers'   => $suppliers,
            'proveedores' => $suppliers
        ]);
    }

    public function show() {
        $this->requireAuth();
        $id = $_GET['id'] ?? null;
        $supplier = $this->supplierModel->getById($id);
        if (!$supplier) {
            die('Proveedor no encontrado');
        }
        
        // Enviamos las variables duplicadas en ambos idiomas para blindar la vista show
        $this->render('proveedores/show.php', [
            'supplier'  => $supplier,
            'proveedor' => $supplier
        ]);
    }

    public function create() {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Extraemos y normalizamos los datos del formulario por si vienen con mayúsculas
            $formData = [
                'nombre'   => $_POST['Nombre']   ?? ($_POST['nombre'] ?? ''),
                'rfc'      => $_POST['RFC']      ?? ($_POST['rfc'] ?? ''),
                'telefono' => $_POST['Teléfono'] ?? ($_POST['telefono'] ?? ''),
                'email'    => $_POST['Email']    ?? ($_POST['email'] ?? '')
            ];
            
            $this->supplierModel->create($formData);
            header('Location: /proveedores' . $this->getAuthQuery());
            exit;
        }
        
        $this->render('proveedores/form.php');
    }

    public function edit() {
        $this->requireAdmin();
        $id = $_GET['id'] ?? null;
        $supplier = $this->supplierModel->getById($id);
        if (!$supplier) {
            die('Proveedor no encontrado');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Extraemos y normalizamos los datos del formulario para la actualización
            $formData = [
                'nombre'   => $_POST['Nombre']   ?? ($_POST['nombre'] ?? ''),
                'rfc'      => $_POST['RFC']      ?? ($_POST['rfc'] ?? ''),
                'telefono' => $_POST['Teléfono'] ?? ($_POST['telefono'] ?? ''),
                'email'    => $_POST['Email']    ?? ($_POST['email'] ?? '')
            ];

            $this->supplierModel->update($id, $formData);
            header('Location: /proveedores' . $this->getAuthQuery());
            exit;
        }
        
        // Enviamos los datos del proveedor al formulario de edición en ambos idiomas
        $this->render('proveedores/form.php', [
            'supplier'  => $supplier,
            'proveedor' => $supplier
        ]);
    }

    public function delete() {
        $this->requireAdmin();
        $id = $_GET['id'] ?? null;
        if ($id) {
            $this->supplierModel->delete($id);
        }
        header('Location: /proveedores' . $this->getAuthQuery());
        exit;
    }
}