<?php
// Recuperamos el authQuery para mantener la sesión viva entre redirecciones
$authQuery = '?user_id=' . ($_SESSION['user_id'] ?? '') . 
             '&nombre=' . urlencode($_SESSION['nombre'] ?? '') . 
             '&rol=' . urlencode($_SESSION['rol'] ?? '');

// Detectar si estamos editando o registrando nuevo
$esEdicion = isset($movimiento) && !empty($movimiento['id']);
$actionUrl = $esEdicion ? '/inventario/editar?id=' . $movimiento['id'] . '&' . ltrim($authQuery, '?') : '/inventario/registrar' . $authQuery;
?>

<div class="container mt-5">
    <div class="card shadow-sm mx-auto" style="max-width: 600px; border-radius: 12px;">
        <div class="card-body p-4">
            <h2 class="card-title mb-4" style="color: #1e293b; font-weight: 600;">
                <?= $esEdicion ? 'Editar Movimiento de Inventario' : 'Registrar Movimiento de Inventario' ?>
            </h2>
            <hr class="mb-4">

            <form action="<?= $actionUrl ?>" method="POST">
                
                <div class="mb-3">
                    <label for="product_id" class="form-label" style="font-weight: 500; color: #475569;">Producto</label>
                    <select class="form-select" id="product_id" name="product_id" required style="border-radius: 8px;">
                        <option value="">-- Seleccione un Producto --</option>
                        <?php if (!empty($productos) && is_array($productos)): ?>
                            <?php foreach ($productos as $p): ?>
                                <?php 
                                    $selected = ($esEdicion && $movimiento['product_id'] == $p['id']) ? 'selected' : ''; 
                                ?>
                                <option value="<?= $p['id'] ?>" <?= $selected ?>><?= htmlspecialchars($p['nombre']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="cantidad" class="form-label" style="font-weight: 500; color: #475569;">Cantidad</label>
                    <input type="number" class="form-control" id="cantidad" name="cantidad" min="1" 
                           value="<?= $esEdicion ? htmlspecialchars($movimiento['cantidad']) : '' ?>" required style="border-radius: 8px;">
                </div>

                <div class="mb-3">
                    <label for="stock_minimo" class="form-label" style="font-weight: 500; color: #475569;">Stock Mínimo</label>
                    <input type="number" class="form-control" id="stock_minimo" name="stock_minimo" min="0" 
                           value="<?= $esEdicion ? htmlspecialchars($movimiento['stock_minimo']) : '5' ?>" required style="border-radius: 8px;">
                </div>

                <div class="mb-4">
                    <label for="tipo_movimiento" class="form-label" style="font-weight: 500; color: #475569;">Tipo de Movimiento</label>
                    <select class="form-select" id="tipo_movimiento" name="tipo_movimiento" required style="border-radius: 8px;">
                        <option value="entrada" <?= ($esEdicion && $movimiento['tipo_movimiento'] === 'entrada') ? 'selected' : '' ?>>Entrada (Abastecimiento)</option>
                        <option value="salida" <?= ($esEdicion && $movimiento['tipo_movimiento'] === 'salida') ? 'selected' : '' ?>>Salida (Venta/Ajuste)</option>
                    </select>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4" style="background-color: #6366f1; border: none; border-radius: 8px;">
                        <?= $esEdicion ? 'Actualizar' : 'Registrar' ?>
                    </button>
                    <a href="/inventario<?= $authQuery ?>" class="btn btn-secondary px-4" style="border-radius: 8px;">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</div><
