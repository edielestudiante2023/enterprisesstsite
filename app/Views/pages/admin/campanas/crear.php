<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$area      = 'width:100%; padding:12px 14px; border:1px solid var(--color-border); border-radius:10px; font-size:1rem; font-family:inherit; box-sizing:border-box; resize:vertical;';
$tipo      = old('piece_type', 'articulo_blog');
$postSel   = (int) old('blog_post_id', $postId);
?>

<section class="page-hero">
    <div class="container">
        <div class="admin-bar">
            <div>
                <span class="eyebrow" style="display:inline-block; text-transform:uppercase; letter-spacing:.12em; font-size:.8rem; font-weight:600; color:var(--color-secondary); margin-bottom:8px;">Panel de administración</span>
                <h1 style="margin-bottom:6px;">Nueva campaña</h1>
                <p style="color:var(--color-muted); margin:0;">Elige el artículo a compartir o escribe el brief. La IA redacta el texto y el diseño después.</p>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="<?= base_url('admin/campanas') ?>" class="btn btn-ghost">← Volver</a>
            </div>
        </div>

        <?php $error = session()->getFlashdata('error'); if (is_string($error) && $error !== ''): ?>
            <div class="auth-alert auth-alert-error"><?= esc($error) ?></div>
        <?php endif; ?>

        <div class="admin-card">
            <form method="post" action="<?= base_url('admin/campanas/guardar') ?>" class="admin-form" id="form-campana">
                <?= csrf_field() ?>

                <label>
                    <span>Tipo de pieza</span>
                    <select name="piece_type" id="piece-type" required>
                        <?php foreach ($pieceTypes as $key => $info): ?>
                            <option value="<?= esc($key) ?>" data-desc="<?= esc($info['desc']) ?>" <?= $tipo === $key ? 'selected' : '' ?>><?= esc($info['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small id="piece-type-desc" style="display:block; margin-top:6px; color:var(--color-muted); font-size:.85rem; line-height:1.4;"><?= esc($pieceTypes[$tipo]['desc'] ?? '') ?></small>
                </label>

                <label id="campo-articulo">
                    <span>Artículo del blog</span>
                    <?php if (empty($posts)): ?>
                        <small style="color:var(--color-danger);">No hay artículos publicados. Publica uno en el blog para poder compartirlo.</small>
                    <?php else: ?>
                        <select name="blog_post_id">
                            <option value="">— Elige un artículo publicado —</option>
                            <?php foreach ($posts as $p): ?>
                                <option value="<?= (int) $p['id'] ?>" <?= $postSel === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['titulo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small style="display:block; margin-top:6px; color:var(--color-muted); font-size:.85rem;">El botón principal del correo lleva a este artículo. Si dejas vacíos los campos de abajo, la IA usa el título y el extracto del artículo.</small>
                    <?php endif; ?>
                </label>

                <label>
                    <span>Nombre interno (opcional)</span>
                    <input type="text" name="name" maxlength="200" placeholder="Ej. Artículo IA en SST — diciembre" value="<?= esc(old('name')) ?>">
                </label>

                <label>
                    <span>Tema principal <small class="campo-opcional" style="color:var(--color-muted);">(opcional al compartir un artículo)</small></span>
                    <textarea name="topic" rows="3" placeholder="Ej. Cómo los consultores SST pueden usar la IA con precisión sin delegar el criterio técnico." style="<?= $area ?>"><?= esc(old('topic')) ?></textarea>
                </label>

                <label>
                    <span>Objetivos a alcanzar <small class="campo-opcional" style="color:var(--color-muted);">(opcional al compartir un artículo)</small></span>
                    <textarea name="objectives" rows="3" placeholder="Ej. Que los consultores lean el artículo y conozcan cómo EnterpriseSST redacta borradores que ellos aprueban." style="<?= $area ?>"><?= esc(old('objectives')) ?></textarea>
                </label>

                <label>
                    <span>Cómo aporta valor <small class="campo-opcional" style="color:var(--color-muted);">(opcional al compartir un artículo)</small></span>
                    <textarea name="value_proposition" rows="3" placeholder="Ej. Siete prácticas para trabajar con IA en el SG-SST: contexto, verificación normativa, datos protegidos y revisión profesional." style="<?= $area ?>"><?= esc(old('value_proposition')) ?></textarea>
                </label>

                <p style="color:var(--color-muted); font-size:.88rem; margin:0;">En las piezas que no comparten un artículo, cada campo debe tener al menos 20 caracteres. Mientras más específico, mejor el resultado.</p>

                <div style="display:flex; gap:10px; margin-top:8px;">
                    <button type="submit" class="btn btn-primary">Crear y continuar al editor</button>
                    <a href="<?= base_url('admin/campanas') ?>" class="btn btn-ghost">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script <?= csp_script_nonce() ?>>
(function () {
    var tipo = document.getElementById('piece-type');
    var desc = document.getElementById('piece-type-desc');
    var articulo = document.getElementById('campo-articulo');
    var opcionales = document.querySelectorAll('.campo-opcional');
    function actualizar() {
        var compartir = tipo.value === 'articulo_blog';
        desc.textContent = tipo.options[tipo.selectedIndex].dataset.desc || '';
        // El artículo es obligatorio al compartir y opcional en las demás piezas.
        articulo.querySelector('span').textContent = compartir ? 'Artículo del blog' : 'Artículo del blog (opcional: el botón de contenido llevará a él)';
        opcionales.forEach(function (el) { el.style.display = compartir ? '' : 'none'; });
    }
    tipo.addEventListener('change', actualizar);
    actualizar();
}());
</script>
<?= $this->endSection() ?>
