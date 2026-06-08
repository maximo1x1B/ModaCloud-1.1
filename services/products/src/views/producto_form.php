<?php
ob_start();
$editando = isset($producto);
$titulo   = $editando ? 'Editar producto' : 'Nuevo producto';
$accion   = $editando ? '/productos/editar?id=' . $producto['id'] : '/productos/crear';
?>
<div class="flex-between mb-lg">
    <h1><?= $titulo ?></h1>
    <a href="/productos" class="btn btn-outline">← Volver</a>
</div>
<div class="card">
    <form action="<?= $accion ?>" method="POST">
        <div class="flex gap-lg">
            <div style="flex:2">
                <div class="form-group">
                    <label class="form-label">Nombre <span style="color:var(--color-danger-dark)">*</span></label>
                    <input type="text" name="nombre" class="form-control"
                           placeholder="Ej. Playera básica"
                           value="<?= htmlspecialchars($producto['nombre'] ?? '') ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label">Descripción</label>
                    <textarea name="descripcion" class="form-control"
                              placeholder="Describe el producto..."><?= htmlspecialchars($producto['descripcion'] ?? '') ?></textarea>
                </div>
                <div class="flex gap-md">
                    <div class="form-group w-full">
                        <label class="form-label">Precio <span style="color:var(--color-danger-dark)">*</span></label>
                        <input type="number" name="precio" class="form-control"
                               placeholder="0.00" step="0.01" min="0"
                               value="<?= htmlspecialchars($producto['precio'] ?? '') ?>" required>
                    </div>
                    <div class="form-group w-full">
                        <label class="form-label">Categoría</label>
                        <input type="text" name="categoria" class="form-control"
                               placeholder="Ej. Ropa, Accesorios"
                               value="<?= htmlspecialchars($producto['categoria'] ?? '') ?>"
                               list="categorias-list">
                        <datalist id="categorias-list">
                            <option value="Ropa">
                            <option value="Accesorios">
                            <option value="Calzado">
                            <option value="Bolsas">
                        </datalist>
                    </div>
                </div>
            </div>
            <div style="flex:1">
                <div class="form-group">
                    <label class="form-label">URL de imagen</label>
                    <input type="text" name="imagen_url" class="form-control"
                           placeholder="https://..."
                           value="<?= htmlspecialchars($producto['imagen_url'] ?? '') ?>"
                           oninput="previewImagen(this.value)">
                </div>
                <div style="border:1.5px dashed var(--color-border);border-radius:var(--radius-md);height:180px;display:flex;align-items:center;justify-content:center;overflow:hidden;background:var(--color-bg)">
                    <?php if (!empty($producto['imagen_url'])): ?>
                        <img id="img-preview" src="<?= htmlspecialchars($producto['imagen_url']) ?>"
                             style="width:100%;height:180px;object-fit:cover;border-radius:var(--radius-md)">
                        <span id="img-placeholder" style="display:none" class="text-muted text-small">Sin imagen</span>
                    <?php else: ?>
                        <img id="img-preview" src="" style="width:100%;height:180px;object-fit:cover;border-radius:var(--radius-md);display:none">
                        <span id="img-placeholder" class="text-muted text-small">Vista previa</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="flex gap-md mt-lg" style="justify-content:flex-end">
            <a href="/productos" class="btn btn-outline">Cancelar</a>
            <button type="submit" class="btn btn-primary"><?= $editando ? 'Guardar cambios' : 'Crear producto' ?></button>
        </div>
    </form>
</div>
<script>
function previewImagen(url) {
    const img = document.getElementById('img-preview');
    const ph  = document.getElementById('img-placeholder');
    if (!url.trim()) { img.style.display='none'; ph.style.display='block'; return; }
    img.src=url; img.style.display='block'; ph.style.display='none';
    img.onerror=()=>{ img.style.display='none'; ph.style.display='block'; };
}
</script>
<?php
$content   = ob_get_clean();
$pageTitle = 'ModaCloud — Producto';
require_once __DIR__ . '/layouts/main.php';
?>