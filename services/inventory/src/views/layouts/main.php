<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'ModaCloud' ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<nav class="navbar">
    <a href="http://localhost:8002/productos" class="navbar-brand">👗 ModaCloud</a>
    <ul class="navbar-links">
        <li><a href="http://localhost:8002/productos">Catalogo</a></li>

        <?php
        $rol = $_SESSION['rol'] ?? 'cliente';
        $sp  = http_build_query([
            'user_id' => $_SESSION['user_id'] ?? '',
            'nombre'  => $_SESSION['nombre']  ?? '',
            'rol'     => $rol,
        ]);
        ?>

        <?php if ($rol === 'cliente'): ?>
            <li>
                <a href="http://localhost:8005/carrito?<?= $sp ?>" class="btn btn-outline btn-sm">🛒 Carrito</a>
            </li>

        <?php elseif ($rol === 'admin' || $rol === 'gerente'): ?>
            <li><a href="http://localhost:8003/proveedores?<?= $sp ?>">🏭 Proveedores</a></li>
            <li><a href="/inventario">📦 Inventario</a></li>
        <?php endif; ?>

        <li class="navbar-user">
            👤 <?= htmlspecialchars($_SESSION['nombre'] ?? 'Usuario') ?>
            <span class="badge badge-primary" style="margin-left:4px">
                <?= ucfirst($rol) ?>
            </span>
            &nbsp;|&nbsp;
            <a href="http://localhost:8001/logout">Salir</a>
        </li>
    </ul>
</nav>

<?php if (isset($_SESSION['flash'])): ?>
    <div class="flash flash-<?= $_SESSION['flash']['tipo'] ?>">
        <?= htmlspecialchars($_SESSION['flash']['mensaje']) ?>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
<?php if (isset($error) && $error): ?>
    <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success) && $success): ?>
    <div class="flash flash-exito"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<main class="container">
    <?= $content ?? '' ?>
</main>
<footer class="footer">
    <p>ModaCloud &copy; <?= date('Y') ?> — Gestion de Servicios de TI</p>
</footer>
</body>
</html>
