<?php
class AuthController {

    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email    = trim($_POST['email'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (!$email || !$password) {
                $_SESSION['error'] = 'Completa todos los campos.';
                header('Location: /login'); exit;
            }

            $db   = getDB();
            $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nombre']  = $user['nombre'];
                $_SESSION['rol']     = $user['rol'];
                $params = http_build_query([
                    'user_id' => $user['id'],
                    'nombre'  => $user['nombre'],
                    'rol'     => $user['rol'],
                ]);
                header('Location: http://localhost:8002/productos?' . $params); exit;
            }

            $_SESSION['error'] = 'Credenciales incorrectas.';
            header('Location: /login'); exit;
        }

        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);
        require_once __DIR__ . '/../views/login.php';
    }

    public function register() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre   = trim($_POST['nombre']   ?? '');
            $email    = trim($_POST['email']    ?? '');
            $password = trim($_POST['password'] ?? '');
            $rol      = 'cliente';

            if (!$nombre || !$email || !$password) {
                $_SESSION['error'] = 'Completa todos los campos.';
                header('Location: /register'); exit;
            }

            $db   = getDB();
            $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $_SESSION['error'] = 'El email ya está registrado.';
                header('Location: /register'); exit;
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare('INSERT INTO users (nombre, email, password, rol) VALUES (?, ?, ?, ?)');
            $stmt->execute([$nombre, $email, $hash, $rol]);

            $_SESSION['success'] = '¡Cuenta creada! Inicia sesión.';
            header('Location: /login'); exit;
        }

        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);
        require_once __DIR__ . '/../views/register.php';
    }

    public function logout() {
        session_destroy();
        header('Location: /login'); exit;
    }
}