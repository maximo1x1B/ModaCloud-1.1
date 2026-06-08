<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'ModaCloud' ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .stock-ok      { color: var(--color-success-dark); font-weight: 600; }
        .stock-warning { color: var(--color-warning-dark); font-weight: 600; }
        .stock-danger  { color: var(--color-danger-dark);  font-weight: 600; }
        .mb-md { margin-bottom: var(--space-md); }
    </style>
</head>
<body>
<nav class="navbar">
    <a href="http://localhost:8002/productos" class="navbar-brand">👗 ModaCloud</a>
    <ul class="navbar-links">
        <li><a href="http://localhost:8002/productos">Catalogo</a></li>
        <li><a href="/carrito" class="btn btn-outline btn-sm">🛒 Carrito</a></li>
        <li class="navbar-user">
            👤 <?= htmlspecialchars($_SESSION['nombre'] ?? 'Usuario') ?>
            <span class="badge badge-primary" style="margin-left:4px">
                <?= ucfirst($_SESSION['rol'] ?? 'cliente') ?>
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
<main class="container">
    <?= $content ?? '' ?>
</main>
<footer class="footer">
    <p>ModaCloud &copy; <?= date('Y') ?> — Gestion de Servicios de TI</p>
</footer>
</body>
</html>