<?php
// Generamos los query params para mantener al usuario logueado en la navegación por microservicios
$authQuery = '?user_id=' . ($_SESSION['user_id'] ?? '') . 
             '&nombre=' . urlencode($_SESSION['nombre'] ?? '') . 
             '&rol=' . urlencode($_SESSION['rol'] ?? '');
?>

<div class="container">
    <?php if (!empty($_SESSION['flash'])): ?>
        <div class="card mb-sm" style="padding: 10px; background-color: <?= $_SESSION['flash']['tipo'] === 'exito' ? '#d4edda' : '#f8d7da' ?>;">
            <strong><?= htmlspecialchars($_SESSION['flash']['mensaje'] ?? '') ?></strong>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <div class="flex flex-between mb-lg">
        <h1>Control de Inventario</h1>
        <div class="flex gap-sm">
            <a href="/inventario/alertas<?= $authQuery ?>" class="btn btn-outline">Ver Alertas</a>
            <a href="/inventario/registrar<?= $authQuery ?>" class="btn btn-primary">+ Registrar Movimiento</a>
        </div>
    </div>

    <?php if (empty($inventarios)): ?>
        <div class="card">
            <p class="text-center text-muted">No hay movimientos de inventario registrados</p>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Producto</th>
                        <th>Cantidad Actual</th>
                        <th>Stock Mínimo</th>
                        <th>Tipo de Movimiento</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inventarios as $inv): 
                        // LLAMADA REMOTA AL MICROSERVICIO: Obtenemos el nombre en tiempo real usando el ID
                        $nombreProducto = $this->getNombreProducto($inv['product_id'] ?? 0);
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($inv['id'] ?? '') ?></td>
                            <td>
                                <strong class="text-bold"><?= htmlspecialchars($nombreProducto) ?></strong>
                                <br><span class="text-muted text-small">(ID: <?= htmlspecialchars($inv['product_id'] ?? 'N/A') ?>)</span>
                            </td>
                            <td><?= htmlspecialchars($inv['cantidad'] ?? 0) ?></td>
                            <td><?= htmlspecialchars($inv['stock_minimo'] ?? 0) ?></td>
                            <td>
                                <?php $tipo = $inv['tipo_movimiento'] ?? 'entrada'; ?>
                                <span class="badge <?= $tipo === 'entrada' ? 'badge-success' : ($tipo === 'salida' ? 'badge-danger' : 'badge-primary') ?>">
                                    <?= htmlspecialchars(ucfirst($tipo)) ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                    $cant = $inv['cantidad'] ?? 0;
                                    $min = $inv['stock_minimo'] ?? 0;
                                    if ($cant <= $min): 
                                ?>
                                    <span class="badge badge-danger stock-danger">⚠️ Stock Bajo</span>
                                <?php else: ?>
                                    <span class="badge badge-success stock-ok">Suficiente</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="flex gap-sm">
                                    <a href="/inventario/editar<?= $authQuery ?>&id=<?= $inv['id'] ?>" class="btn btn-sm btn-primary">Editar</a>
                                    <a href="/inventario/eliminar<?= $authQuery ?>&id=<?= $inv['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar registro?')">Eliminar</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
