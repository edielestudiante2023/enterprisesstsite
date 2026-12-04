<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="page-hero">
    <div class="container">
        <div class="admin-bar">
            <div>
                <span class="eyebrow" style="display:inline-block; text-transform:uppercase; letter-spacing:.12em; font-size:.8rem; font-weight:600; color:var(--color-secondary); margin-bottom:8px;">Panel de administración</span>
                <h1 style="margin-bottom:6px;">Campañas</h1>
                <p style="color:var(--color-muted); margin:0;">Sesión: <strong><?= esc(session()->get('user_name')) ?></strong> · <?= esc(session()->get('user_email')) ?></p>
            </div>
            <?= view('pages/admin/_nav', ['actual' => 'campanas']) ?>
        </div>

        <?php $error = session()->getFlashdata('error'); if (is_string($error) && $error !== ''): ?>
            <div class="auth-alert auth-alert-error"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php $success = session()->getFlashdata('success'); if (is_string($success) && $success !== ''): ?>
            <div class="auth-alert auth-alert-success"><?= esc($success) ?></div>
        <?php endif; ?>

        <div class="admin-card" style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h2 style="font-size:1.15rem; margin:0 0 4px;">Campañas (<?= count($campanas) ?>)</h2>
                <p style="margin:0; color:var(--color-muted); font-size:.9rem;">Comparte tus artículos del blog con tus contactos. Texto y diseño con IA (OpenAI), envío por SendGrid.</p>
            </div>
            <a href="<?= base_url('admin/campanas/nueva') ?>" class="btn btn-primary">Nueva campaña</a>
        </div>

        <div class="admin-card">
            <?php if (empty($campanas)): ?>
                <p style="color:var(--color-muted); margin:0; text-align:center; padding:24px 0;">Aún no has creado ninguna campaña. Empieza por la nueva.</p>
            <?php else: ?>
                <div class="ficha-table-wrap">
                    <table class="ficha-table">
                        <thead>
                            <tr>
                                <th>Tema</th>
                                <th>Asunto</th>
                                <th>Estado</th>
                                <th>Bienvenida</th>
                                <th>Enviados</th>
                                <th>Creada</th>
                                <th style="width:220px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($campanas as $c): ?>
                                <tr>
                                    <td><?= esc(mb_substr($c['topic'], 0, 80)) ?><?= mb_strlen($c['topic']) > 80 ? '…' : '' ?>
                                        <?php if (! empty($c['blog_post_id']) && isset($posts[(int) $c['blog_post_id']])): ?>
                                            <div style="font-size:.78rem; color:var(--color-muted); margin-top:2px;">Comparte: /blog/<?= esc($posts[(int) $c['blog_post_id']]['slug']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($c['subject'] ?? '—') ?></td>
                                    <td>
                                        <?php
                                        $statusColors = [
                                            'draft'           => '#6B7280',
                                            'copy_generated'  => '#8a6a2f',
                                            'html_generated'  => '#8a6a2f',
                                            'ready'           => '#1c2437',
                                            'sending'         => '#F59E0B',
                                            'sent'            => '#16A34A',
                                            'failed'          => '#DC2626',
                                        ];
                                        $color = $statusColors[$c['status']] ?? '#6B7280';
                                        ?>
                                        <span style="font-size:.78rem; padding:2px 8px; border-radius:6px; background:<?= $color ?>22; color:<?= $color ?>; font-weight:600;"><?= esc($c['status']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ((int) ($c['is_welcome'] ?? 0) === 1): ?>
                                            <span style="font-size:.72rem; padding:2px 8px; border-radius:6px; background:#1c2437; color:#fff; font-weight:700; letter-spacing:.04em;">BIENVENIDA</span>
                                        <?php else: ?>
                                            <span style="color:var(--color-muted); font-size:.85rem;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int) $c['sent_count'] ?> <?= $c['failed_count'] > 0 ? '/' . $c['failed_count'] . ' fallos' : '' ?></td>
                                    <td><?= esc($c['created_at']) ?></td>
                                    <td style="white-space:nowrap;">
                                        <a href="<?= base_url('admin/campanas/editar/' . $c['id']) ?>" class="btn btn-ghost" style="padding:4px 10px; font-size:.85rem;">Abrir</a>
                                        <?php if ((int) ($c['is_welcome'] ?? 0) === 1): ?>
                                            <form method="post" action="<?= base_url('admin/campanas/' . $c['id'] . '/welcome/desmarcar') ?>" style="display:inline; margin:0;">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-ghost" style="padding:4px 8px; font-size:.78rem; color:var(--color-muted);" title="Quitar como bienvenida">Quitar bienvenida</button>
                                            </form>
                                        <?php elseif (! empty($c['html_body'])): ?>
                                            <form method="post" action="<?= base_url('admin/campanas/' . $c['id'] . '/welcome/marcar') ?>" style="display:inline; margin:0;" data-confirmar="¿Usar esta campaña como bienvenida automática para los contactos nuevos? Reemplazará la actual si la hay.">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-ghost" style="padding:4px 8px; font-size:.78rem; color:var(--color-primary);" title="Marcar como bienvenida">★ Bienvenida</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" action="<?= base_url('admin/campanas/eliminar/' . $c['id']) ?>" style="display:inline; margin:0;" data-confirmar="¿Eliminar esta campaña?">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-ghost" style="color:var(--color-danger); padding:4px 8px; font-size:.85rem;">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pager): ?>
                    <div style="margin-top:16px;"><?= $pager->links() ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
