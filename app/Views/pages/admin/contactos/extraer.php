<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="page-hero">
    <div class="container">
        <div class="admin-bar">
            <div>
                <span class="eyebrow" style="display:inline-block; text-transform:uppercase; letter-spacing:.12em; font-size:.8rem; font-weight:600; color:var(--color-secondary); margin-bottom:8px;">Panel de administración</span>
                <h1 style="margin-bottom:6px;">Extraer contactos con IA</h1>
                <p style="color:var(--color-muted); margin:0;">Pega el texto completo del anuncio de empleo, o solo un email suelto. La IA extrae empresa + email automáticamente.</p>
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

        <!-- Aviso sobre welcome campaign activa -->
        <?php if ($welcome): ?>
            <div class="admin-card" style="background:#F0FDF4; border-color:var(--color-success);">
                <strong style="color:var(--color-success);">✓ Bienvenida automática activa:</strong>
                <span style="color:var(--color-text-soft);"> "<?= esc($welcome['subject']) ?>"</span>
                <p style="margin:6px 0 0; font-size:.88rem; color:var(--color-muted);">
                    Cada contacto que guardes aquí recibirá automáticamente este email.
                </p>
            </div>
        <?php else: ?>
            <div class="admin-card" style="background:#FEF3C7; border-color:#F59E0B;">
                <strong style="color:#92400E;">⚠ Sin campaña de bienvenida activa</strong>
                <p style="margin:6px 0 0; font-size:.88rem; color:var(--color-text-soft);">
                    Los contactos se guardarán pero NO recibirán email automático.
                    <a href="<?= base_url('admin/campanas') ?>" style="color:var(--color-primary);">Marca una campaña como bienvenida</a> para activar el envío automático.
                </p>
            </div>
        <?php endif; ?>

        <!-- FORM: pegar texto -->
        <div class="admin-card">
            <h2 style="font-size:1.15rem; margin-bottom:6px;">1. Pega el texto del anuncio o un email</h2>
            <p style="color:var(--color-muted); font-size:.9rem; margin-bottom:14px;">
                Funciona con anuncios de LinkedIn, Computrabajo, Elempleo, Facebook, etc.
                <strong>También sirve si solo tienes un email suelto</strong> (ej. <code>rrhh@empresa.com</code>) — la IA infiere la empresa del dominio.
                La IA solo extrae emails que aparezcan textualmente, no inventa.
            </p>

            <form method="post" action="<?= base_url('admin/contactos/extraer/preview') ?>" class="admin-form">
                <?= csrf_field() ?>
                <label>
                    <span>Texto del anuncio o email</span>
                    <textarea name="ad_text" rows="10" required placeholder="Empresa XYZ S.A.S. busca Coordinador de Talento... O simplemente: rrhh@empresa.com" style="width:100%; padding:12px 14px; border:1px solid var(--color-border); border-radius:10px; font-size:.95rem; font-family:inherit; box-sizing:border-box; resize:vertical;"><?= esc(is_string($oldText ?? null) ? $oldText : '') ?></textarea>
                </label>
                <button type="submit" class="btn btn-primary">Extraer con IA</button>
            </form>
        </div>

        <!-- PREVIEW de extracción -->
        <?php if (! empty($extractedRows) && is_array($extractedRows)): ?>
            <div class="admin-card">
                <h2 style="font-size:1.15rem; margin-bottom:6px;">2. Revisa y selecciona</h2>
                <p style="color:var(--color-muted); font-size:.9rem; margin-bottom:14px;">
                    Marca solo los contactos que quieres guardar.
                    <strong>Duplicado</strong> = ya existe en la base. <strong>Personal</strong> = es @gmail / @hotmail (revísalo dos veces).
                </p>

                <form method="post" action="<?= base_url('admin/contactos/extraer/guardar') ?>">
                    <?= csrf_field() ?>
                    <div class="ficha-table-wrap">
                        <table class="ficha-table">
                            <thead>
                                <tr>
                                    <th style="width:40px;">✓</th>
                                    <th>Email</th>
                                    <th>Empresa</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($extractedRows as $i => $r): ?>
                                    <tr>
                                        <td>
                                            <?php if ($r['exists']): ?>
                                                <input type="checkbox" disabled>
                                            <?php else: ?>
                                                <input type="checkbox" name="rows[<?= $i ?>][selected]" value="1" checked>
                                                <input type="hidden" name="rows[<?= $i ?>][email]" value="<?= esc($r['email']) ?>">
                                                <input type="hidden" name="rows[<?= $i ?>][company]" value="<?= esc($r['company']) ?>">
                                            <?php endif; ?>
                                        </td>
                                        <td><?= esc($r['email']) ?></td>
                                        <td><?= esc($r['company'] !== '' ? $r['company'] : '—') ?></td>
                                        <td>
                                            <?php if ($r['exists']): ?>
                                                <span style="color:var(--color-muted);">Duplicado</span>
                                            <?php elseif ($r['isPersonal']): ?>
                                                <span style="color:#F59E0B;">Personal</span>
                                            <?php else: ?>
                                                <span style="color:var(--color-success);">Nuevo</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top:14px;">
                        <button type="submit" class="btn btn-primary">Guardar seleccionados</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<?= $this->endSection() ?>
