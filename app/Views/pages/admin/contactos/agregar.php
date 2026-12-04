<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="page-hero">
    <div class="container">
        <div class="admin-bar">
            <div>
                <span class="eyebrow" style="display:inline-block; text-transform:uppercase; letter-spacing:.12em; font-size:.8rem; font-weight:600; color:var(--color-secondary); margin-bottom:8px;">Panel de administración</span>
                <h1 style="margin-bottom:6px;">Agregar contacto directo</h1>
                <p style="color:var(--color-muted); margin:0;">Sin IA. Útil cuando ya conoces el email — incluso de dominio personal (gmail, hotmail) que la IA descarta.</p>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="<?= base_url('admin/contactos') ?>" class="btn btn-ghost">← Volver</a>
            </div>
        </div>

        <?php $error = session()->getFlashdata('error'); if (is_string($error) && $error !== ''): ?>
            <div class="auth-alert auth-alert-error"><?= esc($error) ?></div>
        <?php endif; ?>

        <?php if (! empty($welcome)): ?>
            <div class="admin-card" style="background:#F0FDF4; border-color:var(--color-success);">
                <strong style="color:var(--color-success);">✓ Bienvenida automática activa:</strong>
                <span style="color:var(--color-text-soft);"> "<?= esc($welcome['subject']) ?>"</span>
                <p style="margin:6px 0 0; font-size:.88rem; color:var(--color-muted);">
                    El contacto que guardes aquí recibirá automáticamente este email.
                </p>
            </div>
        <?php else: ?>
            <div class="admin-card" style="background:#FEF3C7; border-color:#F59E0B;">
                <strong style="color:#92400E;">⚠ Sin campaña de bienvenida activa</strong>
                <p style="margin:6px 0 0; font-size:.88rem; color:var(--color-text-soft);">
                    El contacto se guardará pero NO recibirá email automático.
                    <a href="<?= base_url('admin/campanas') ?>" style="color:var(--color-primary);">Marca una campaña como bienvenida</a> para activar el envío automático.
                </p>
            </div>
        <?php endif; ?>

        <div class="admin-card">
            <h2 style="font-size:1.15rem; margin-bottom:6px;">Datos del contacto</h2>
            <p style="color:var(--color-muted); font-size:.9rem; margin-bottom:18px;">
                Solo el email es obligatorio. La empresa se guarda en MAYÚSCULA SOSTENIDA automáticamente (igual que el resto del sitio).
            </p>

            <form method="post" action="<?= base_url('admin/contactos/agregar-directo') ?>" class="admin-form">
                <?= csrf_field() ?>

                <label>
                    <span>Email <span style="color:var(--color-danger);">*</span></span>
                    <input type="email" name="email" required maxlength="190" autofocus placeholder="contacto@empresa.com">
                </label>

                <div class="form-row-2">
                    <label>
                        <span>Empresa (opcional)</span>
                        <input type="text" name="company" maxlength="160" placeholder="Empresa XYZ S.A.S.">
                    </label>

                    <label>
                        <span>Nombre (opcional)</span>
                        <input type="text" name="name" maxlength="160" placeholder="Ana Pérez">
                    </label>
                </div>

                <div style="display:flex; gap:10px; margin-top:8px;">
                    <button type="submit" class="btn btn-primary">Guardar contacto</button>
                    <a href="<?= base_url('admin/contactos') ?>" class="btn btn-ghost">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
