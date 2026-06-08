<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>ModaCloud — Registro</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f0f4f8; }
        .card { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.1); width: 320px; }
        h2 { margin-top: 0; color: #2d3748; }
        input { width: 100%; padding: .6rem; margin: .4rem 0 1rem; border: 1px solid #cbd5e0; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: .7rem; background: #4a90d9; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; }
        button:hover { background: #357abd; }
        .error { color: #e53e3e; font-size: .875rem; margin-bottom: 1rem; }
        .success { color: #38a169; font-size: .875rem; margin-bottom: 1rem; }
        a { color: #4a90d9; font-size: .875rem; }
    </style>
</head>
<body>
<div class="card">
    <h2>Crear cuenta</h2>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if (isset($_SESSION['success'])): ?><p class="success"><?= htmlspecialchars($_SESSION['success']) ?></p><?php unset($_SESSION['success']); endif; ?>
    <form method="POST" action="/register">
        <label>Nombre</label>
        <input type="text" name="nombre" required autofocus>
        <label>Email</label>
        <input type="email" name="email" required>
        <label>Contraseña</label>
        <input type="password" name="password" required>
        <button type="submit">Registrarse</button>
    </form>
    <p style="margin-top:1rem"><a href="/login">¿Ya tienes cuenta? Inicia sesión</a></p>
</div>
</body>
</html>