<?php
/**
 * Menú del panel. $actual: 'blog', 'contactos', 'campanas' o 'usuarios' (se marca como página actual).
 */
$actual  = $actual ?? '';
$enlaces = [
    'blog'      => ['Blog', base_url('admin/blog')],
    'contactos' => ['Contactos', base_url('admin/contactos')],
    'campanas'  => ['Campañas', base_url('admin/campanas')],
    'usuarios'  => ['Usuarios', base_url('admin/usuarios')],
];
?>
<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
    <?php foreach ($enlaces as $clave => [$texto, $url]): ?>
        <a href="<?= $url ?>" class="btn <?= $actual === $clave ? 'btn-outline' : 'btn-ghost' ?>"<?= $actual === $clave ? ' aria-current="page"' : '' ?>><?= esc($texto) ?></a>
    <?php endforeach; ?>
    <form method="post" action="<?= base_url('cerrar-sesion') ?>" style="margin:0;">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost">Cerrar sesión</button>
    </form>
</div>
