<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="page-hero">
    <div class="container" style="max-width:560px; text-align:center;">
        <?php if ($status === 'success'): ?>
            <div style="font-size:3rem; margin-bottom:16px;">✓</div>
            <h1>Te diste de baja</h1>
            <p class="lead">Hemos eliminado <strong><?= esc($email ?? 'tu correo') ?></strong> de nuestro listado de comunicaciones. No volverás a recibir correos comerciales de Cycloid Talent (EnterpriseSST y PsyRisk).</p>
            <p style="color:var(--color-muted); font-size:.92rem;">Si te diste de baja por error, contáctanos en <a href="mailto:notificacion.cycloidtalent@cycloidtalent.com">notificacion.cycloidtalent@cycloidtalent.com</a>.</p>
        <?php elseif ($status === 'already'): ?>
            <div style="font-size:3rem; margin-bottom:16px;">✓</div>
            <h1>Ya estás dado de baja</h1>
            <p class="lead">Tu correo ya estaba fuera de nuestro listado de comunicaciones. Todo en orden — no te volveremos a contactar.</p>
        <?php else: ?>
            <h1>Enlace inválido</h1>
            <p class="lead">No encontramos un contacto asociado a este enlace. Es posible que ya esté caducado o haya sido modificado.</p>
            <p style="color:var(--color-muted); font-size:.92rem;">Si no quieres recibir nuestros correos, escríbenos a <a href="mailto:notificacion.cycloidtalent@cycloidtalent.com">notificacion.cycloidtalent@cycloidtalent.com</a> con la solicitud y la procesaremos manualmente.</p>
        <?php endif; ?>

        <div style="margin-top:32px;">
            <a href="<?= base_url('/') ?>" class="btn btn-outline">Volver a EnterpriseSST</a>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
