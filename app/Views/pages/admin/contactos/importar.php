<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="page-hero">
    <div class="container">
        <div class="admin-bar">
            <div>
                <span class="eyebrow" style="display:inline-block; text-transform:uppercase; letter-spacing:.12em; font-size:.8rem; font-weight:600; color:var(--color-secondary); margin-bottom:8px;">Panel de administración</span>
                <h1 style="margin-bottom:6px;">Importar contactos</h1>
                <p style="color:var(--color-muted); margin:0;">Sube un archivo CSV con los contactos que recibirán las comunicaciones.</p>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="<?= base_url('admin/contactos') ?>" class="btn btn-ghost">← Volver</a>
            </div>
        </div>

        <?php $error = session()->getFlashdata('error'); if (is_string($error) && $error !== ''): ?>
            <div class="auth-alert auth-alert-error"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php $success = session()->getFlashdata('success'); if (is_string($success) && $success !== ''): ?>
            <div class="auth-alert auth-alert-success"><?= esc($success) ?></div>
        <?php endif; ?>

        <?php if (! empty($result) && is_array($result)): ?>
            <div class="admin-card">
                <h2 style="font-size:1.1rem; margin-bottom:14px;">Resumen de la última importación</h2>
                <div style="display:flex; gap:24px; flex-wrap:wrap; margin-bottom:16px;">
                    <div>
                        <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Importados</div>
                        <strong style="font-size:1.4rem; color:var(--color-success);"><?= (int) $result['imported'] ?></strong>
                    </div>
                    <div>
                        <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Duplicados (saltados)</div>
                        <strong style="font-size:1.4rem; color:var(--color-warning);"><?= (int) $result['duplicates'] ?></strong>
                    </div>
                    <div>
                        <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Inválidos</div>
                        <strong style="font-size:1.4rem; color:var(--color-danger);"><?= count($result['invalid']) ?></strong>
                    </div>
                    <div>
                        <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Total filas</div>
                        <strong style="font-size:1.4rem; color:var(--color-text);"><?= (int) $result['total'] ?></strong>
                    </div>
                </div>
                <?php if (! empty($result['invalid'])): ?>
                    <details style="margin-top:8px;">
                        <summary style="cursor:pointer; font-weight:600; color:var(--color-danger);">Ver detalle de las <?= count($result['invalid']) ?> filas inválidas</summary>
                        <div class="ficha-table-wrap" style="margin-top:10px;">
                            <table class="ficha-table">
                                <thead>
                                    <tr><th style="width:80px;">Línea</th><th>Email</th><th>Razón</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($result['invalid'] as $row): ?>
                                        <tr>
                                            <td><?= (int) $row['line'] ?></td>
                                            <td><?= esc($row['email']) ?></td>
                                            <td><?= esc($row['reason']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="admin-card">
            <h2 style="font-size:1.15rem; margin-bottom:6px;">Subir archivo</h2>
            <p style="color:var(--color-muted); margin:0 0 16px; font-size:.92rem;">
                Tamaño máximo: 5 MB · Formato: CSV con cabecera en la primera fila ·
                Separadores aceptados: <code>,</code> <code>;</code> <code>|</code>.
            </p>

            <div style="background:var(--color-primary-light); border-radius:10px; padding:12px 16px; margin-bottom:18px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                <span style="color:var(--color-primary-dark); font-size:.92rem;">¿Primera vez? Descarga la plantilla con el formato correcto.</span>
                <a href="<?= base_url('admin/contactos/plantilla') ?>" class="btn btn-outline" style="white-space:nowrap;">Descargar plantilla CSV</a>
            </div>

            <form method="post" action="<?= base_url('admin/contactos/importar/procesar') ?>" enctype="multipart/form-data" class="admin-form">
                <?= csrf_field() ?>
                <label>
                    <span>Archivo CSV</span>
                    <input type="file" name="csv" accept=".csv,text/csv" required>
                </label>
                <button type="submit" class="btn btn-primary">Importar</button>
            </form>
        </div>

        <div class="admin-card">
            <h3 style="font-size:1rem; margin-bottom:10px;">Formato esperado</h3>
            <p style="color:var(--color-muted); font-size:.92rem; margin:0 0 12px;">
                La cabecera debe contener al menos <code>email</code>. Aliases aceptados:
            </p>
            <ul style="color:var(--color-text-soft); font-size:.92rem; margin:0; padding-left:20px;">
                <li><strong>email</strong> · acepta: <code>email</code>, <code>correo</code>, <code>e-mail</code>, <code>mail</code></li>
                <li><strong>name</strong> (opcional) · acepta: <code>name</code>, <code>nombre</code>, <code>nombres</code></li>
                <li><strong>company</strong> (opcional) · acepta: <code>company</code>, <code>empresa</code>, <code>organización</code></li>
                <li><strong>notes</strong> (opcional) · acepta: <code>notes</code>, <code>notas</code>, <code>observaciones</code></li>
            </ul>
            <p style="color:var(--color-muted); font-size:.85rem; margin:14px 0 0;">
                Las columnas se detectan por nombre, no por orden. Cualquier columna extra se ignora.
                El nombre de la empresa se guarda en <strong>MAYÚSCULA SOSTENIDA</strong> automáticamente.
            </p>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
