<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$status = $campaign['status'];
$id = (int) $campaign['id'];
$hasCopy = ! empty($campaign['subject']) && ! empty($campaign['copy_text']);
$hasHtml = ! empty($campaign['html_body']);
?>

<section class="page-hero">
    <div class="container">
        <div class="admin-bar">
            <div>
                <span class="eyebrow" style="display:inline-block; text-transform:uppercase; letter-spacing:.12em; font-size:.8rem; font-weight:600; color:var(--color-secondary); margin-bottom:8px;">Panel de administración · Campaña #<?= $id ?></span>
                <h1 style="margin-bottom:6px;"><?= esc($campaign['name'] ?? mb_substr($campaign['topic'], 0, 60) . '…') ?></h1>
                <p style="color:var(--color-muted); margin:0;">
                    Estado: <strong><?= esc($status) ?></strong> · Audiencia suscrita: <strong><?= (int) $audienceCount ?></strong> contactos
                    <?php if ($campaign['ai_model_used']): ?>· IA: <?= esc($campaign['ai_model_used']) ?><?php endif; ?>
                </p>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="<?= base_url('admin/campanas') ?>" class="btn btn-ghost">← Volver</a>
            </div>
        </div>

        <?php $error = session()->getFlashdata('error'); if (is_string($error) && $error !== ''): ?>
            <div class="auth-alert auth-alert-error"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php $success = session()->getFlashdata('success'); if (is_string($success) && $success !== ''): ?>
            <div class="auth-alert auth-alert-success"><?= esc($success) ?></div>
        <?php endif; ?>

        <!-- BRIEF -->
        <div class="admin-card">
            <h2 style="font-size:1.1rem; margin-bottom:14px;">Brief de la campaña</h2>
            <p style="margin:0 0 8px;">
                <strong>Tipo de pieza:</strong>
                <span style="display:inline-block; padding:2px 10px; background:var(--color-primary-light); color:var(--color-primary-dark); border-radius:6px; font-size:.82rem; font-weight:600;">
                    <?= esc(\App\Models\EmailCampaignModel::pieceTypeLabel((string) ($campaign['piece_type'] ?? 'articulo_blog'))) ?>
                </span>
            </p>
            <?php if (! empty($campaign['blog_post_id'])): ?>
                <p style="margin:0 0 8px;">
                    <strong>Artículo que se comparte:</strong>
                    <?php if ($post): ?>
                        <?= esc($post['titulo']) ?>
                        <?php if ((int) $post['publicado'] !== 1): ?>
                            <span style="color:var(--color-danger); font-weight:600;"> · no está publicado: publícalo antes de enviar</span>
                        <?php endif; ?>
                        <br><span style="font-size:.85rem; color:var(--color-muted);">El botón principal del correo lleva a: <a href="<?= esc($landingUrl) ?>" target="_blank" rel="noopener"><?= esc($landingUrl) ?></a></span>
                    <?php else: ?>
                        <span style="color:var(--color-danger);">el artículo fue eliminado; el botón llevará al blog.</span>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
            <p style="margin:0 0 8px;"><strong>Tema:</strong> <?= esc($campaign['topic']) ?></p>
            <p style="margin:0 0 8px;"><strong>Objetivos:</strong> <?= esc($campaign['objectives']) ?></p>
            <p style="margin:0;"><strong>Aporte de valor:</strong> <?= esc($campaign['value_proposition']) ?></p>
        </div>

        <!-- PASO 1: COPY -->
        <div class="admin-card">
            <h2 style="font-size:1.1rem; margin-bottom:6px;">Paso 1 — Texto del correo</h2>
            <p style="color:var(--color-muted); font-size:.9rem; margin-bottom:14px;">
                <?php if (! $hasCopy): ?>
                    Pulsa para que la IA redacte el asunto y el cuerpo del correo.
                <?php else: ?>
                    Edita libremente lo que la IA generó. Cuando esté listo, sigue al paso 2.
                <?php endif; ?>
            </p>

            <?php if (! $hasCopy): ?>
                <form method="post" action="<?= base_url('admin/campanas/' . $id . '/copy/generar') ?>" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary">Generar texto con IA</button>
                </form>
            <?php else: ?>
                <form method="post" action="<?= base_url('admin/campanas/' . $id . '/copy/guardar') ?>" class="admin-form">
                    <?= csrf_field() ?>
                    <label>
                        <span>Asunto del correo</span>
                        <input type="text" name="subject" required maxlength="255" value="<?= esc($campaign['subject']) ?>">
                    </label>
                    <label>
                        <span>Cuerpo del correo (texto editable)</span>
                        <textarea name="copy_text" rows="14" required style="width:100%; padding:12px 14px; border:1px solid var(--color-border); border-radius:10px; font-size:.95rem; font-family:inherit; box-sizing:border-box; resize:vertical;"><?= esc($campaign['copy_text']) ?></textarea>
                    </label>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="submit" class="btn btn-outline">Guardar cambios</button>
                        <button type="submit" name="approve" value="1" class="btn btn-primary">Guardar y continuar</button>
                    </div>
                </form>
                <?php // Fuera del formulario de guardar: en psyrisksite estaba anidado y el botón guardaba en vez de regenerar. ?>
                <form method="post" action="<?= base_url('admin/campanas/' . $id . '/copy/generar') ?>" style="margin:10px 0 0;" data-confirmar="¿Regenerar el texto? Se reemplaza el actual.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost">Regenerar con IA</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- PASO 2: HTML -->
        <?php if ($hasCopy): ?>
            <div class="admin-card">
                <h2 style="font-size:1.1rem; margin-bottom:6px;">Paso 2 — Diseño del correo (HTML)</h2>
                <p style="color:var(--color-muted); font-size:.9rem; margin-bottom:14px;">
                    <?php if (! $hasHtml): ?>
                        La IA generará un layout HTML diferente cada vez. Aprueba el texto primero, luego pulsa.
                    <?php else: ?>
                        Layout usado: <strong><?= esc($campaign['layout_seed']) ?></strong>. Edita el HTML si necesitas, o regenera para otro layout.
                    <?php endif; ?>
                </p>

                <?php if (! $hasHtml): ?>
                    <form method="post" action="<?= base_url('admin/campanas/' . $id . '/html/generar') ?>" style="margin:0;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary">Generar HTML con IA</button>
                    </form>
                <?php else: ?>
                    <div style="display:grid; grid-template-columns:1fr; gap:18px;">
                        <details>
                            <summary style="cursor:pointer; font-weight:600; color:var(--color-primary); padding:8px 0;">Vista previa (con un contacto de muestra)</summary>
                            <iframe src="<?= base_url('admin/campanas/' . $id . '/preview') ?>" style="width:100%; min-height:500px; border:1px solid var(--color-border); border-radius:10px; margin-top:10px; background:#fff;"></iframe>
                        </details>

                        <form method="post" action="<?= base_url('admin/campanas/' . $id . '/html/guardar') ?>" class="admin-form">
                            <?= csrf_field() ?>
                            <label>
                                <span>HTML del correo (editable, técnico)</span>
                                <textarea name="html_body" rows="20" required style="width:100%; padding:12px 14px; border:1px solid var(--color-border); border-radius:10px; font-size:.85rem; font-family:'Courier New',monospace; box-sizing:border-box; resize:vertical;"><?= esc($campaign['html_body']) ?></textarea>
                            </label>
                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <button type="submit" class="btn btn-outline">Guardar cambios</button>
                                <button type="submit" name="approve" value="1" class="btn btn-primary">Aprobar y continuar al envío</button>
                            </div>
                        </form>

                        <form method="post" action="<?= base_url('admin/campanas/' . $id . '/html/generar') ?>" style="margin:0;" data-confirmar="¿Regenerar HTML? Se reemplaza el actual con un layout distinto.">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-ghost">Regenerar HTML con otro layout</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- PASO 3: ENVÍO -->
        <?php if ($hasHtml): ?>
            <div class="admin-card">
                <h2 style="font-size:1.1rem; margin-bottom:6px;">Paso 3 — Envío</h2>
                <p style="color:var(--color-muted); font-size:.9rem; margin-bottom:14px;">
                    Antes del envío masivo, envíate una prueba a tu correo. Después dispara a los <strong><?= (int) $audienceCount ?></strong> contactos suscritos.
                </p>

                <form method="post" action="<?= base_url('admin/campanas/' . $id . '/test-send') ?>" class="admin-form" style="margin-bottom:24px;">
                    <?= csrf_field() ?>
                    <div class="form-row-2">
                        <label>
                            <span>Correo de prueba</span>
                            <input type="email" name="test_email" required value="<?= esc(session()->get('user_email')) ?>">
                        </label>
                        <div style="display:flex; align-items:end;">
                            <button type="submit" class="btn btn-outline">Enviar prueba</button>
                        </div>
                    </div>
                </form>

                <?php if ($status === 'sent'): ?>
                    <div class="auth-alert auth-alert-success">
                        Campaña enviada · <?= (int) $campaign['sent_count'] ?> entregados, <?= (int) $campaign['failed_count'] ?> fallos · <?= esc($campaign['sent_at']) ?>
                    </div>
                <?php elseif ($status === 'sending'): ?>
                    <div class="auth-alert" style="background:#FEF3C7; color:#92400E; border:1px solid #F59E0B; padding:12px 16px; border-radius:10px;">
                        Enviando en segundo plano · <?= (int) $campaign['sent_count'] ?> enviados, <?= (int) $campaign['failed_count'] ?> fallos · refresca para ver progreso.
                    </div>
                <?php else: ?>
                    <form method="post" action="<?= base_url('admin/campanas/' . $id . '/enviar') ?>" data-confirmar="¿Enviar a los <?= (int) $audienceCount ?> contactos suscritos? Esta acción no se puede deshacer.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary btn-lg" style="background:#1c2437;">
                            Enviar a <?= (int) $audienceCount ?> contactos suscritos
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?= $this->endSection() ?>
