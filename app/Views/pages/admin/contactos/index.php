<?php
// Versión de los assets de DataTables para invalidar cache del navegador y del service worker.
$dtVer = (string) (@filemtime(FCPATH . 'assets/vendor/datatables/datatables.min.js') ?: '1');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/datatables/datatables.min.css') ?>?v=<?= $dtVer ?>">
<style>
    /* Barra de filtros por columna, encima de la tabla */
    .dt-toolbar {
        margin-bottom: 18px;
        padding-top: 18px;
        border-top: 1px solid var(--color-border);
    }
    .dt-toolbar-title {
        margin: 0 0 12px;
        font-size: .9rem;
        font-weight: 700;
        color: var(--color-text);
    }
    .dt-toolbar-title span { font-weight: 400; color: var(--color-muted); }
    .dt-toolbar-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 14px;
    }
    .dt-toolbar label { display: flex; flex-direction: column; gap: 4px; margin: 0; }
    .dt-toolbar label span {
        font-size: .78rem;
        text-transform: uppercase;
        letter-spacing: .08em;
        color: var(--color-muted);
    }
    .dt-toolbar select {
        padding: 8px 12px;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-sm, 6px);
        background: #fff;
        color: var(--color-text);
        font-size: .9rem;
        min-width: 170px;
    }
    .dt-toolbar-hint {
        flex: 1 1 260px;
        margin: 0;
        font-size: .82rem;
        color: var(--color-muted);
        line-height: 1.4;
    }

    /* El contenedor de DataTables reemplaza la caja de la tabla estática */
    .dt-wrap {
        background: transparent;
        border: 0;
        box-shadow: none;
        overflow: visible;
    }
    .dt-wrap .dt-scrollx {
        overflow-x: auto;
        background: #fff;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-sm);
    }
    .dt-wrap .dt-container { color: var(--color-text-soft); }
    .dt-wrap .dt-layout-row { margin-bottom: 12px; }
    .dt-wrap .dt-layout-row:last-child { margin-bottom: 0; margin-top: 14px; }
    .dt-wrap .dt-search input,
    .dt-wrap .dt-length select {
        padding: 7px 11px;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-sm, 6px);
        font-size: .9rem;
        color: var(--color-text);
    }
    .dt-wrap .dt-search label,
    .dt-wrap .dt-length label { font-size: .86rem; color: var(--color-muted); }
    .dt-wrap .dt-info { font-size: .86rem; color: var(--color-muted); }

    /* Botones de descarga con el mismo lenguaje visual del sitio */
    .dt-wrap .dt-buttons { display: flex; flex-wrap: wrap; gap: 8px; }
    .dt-wrap button.dt-button {
        margin: 0;
        padding: 9px 16px;
        border-radius: var(--radius-sm, 6px);
        border: 1px solid var(--color-primary);
        background: var(--color-primary);
        color: #fff;
        font-size: .86rem;
        font-weight: 600;
        cursor: pointer;
        transition: background .18s ease, color .18s ease;
    }
    .dt-wrap button.dt-button:hover,
    .dt-wrap button.dt-button:focus-visible {
        background: var(--color-primary-dark);
        border-color: var(--color-primary-dark);
        color: #fff;
    }
    .dt-wrap button.dt-button.dt-btn-soft {
        background: transparent;
        color: var(--color-primary);
    }
    .dt-wrap button.dt-button.dt-btn-soft:hover,
    .dt-wrap button.dt-button.dt-btn-soft:focus-visible {
        background: var(--color-primary);
        color: #fff;
    }

    .dt-wrap .dt-paging .dt-paging-button {
        padding: 6px 12px;
        border-radius: var(--radius-sm, 6px);
        color: var(--color-text-soft);
    }
    .dt-wrap .dt-paging .dt-paging-button.current {
        background: var(--color-primary-light);
        border-color: var(--color-border);
        color: var(--color-primary-dark);
        font-weight: 700;
    }

    @media (max-width: 640px) {
        .dt-toolbar select { min-width: 100%; }
        .dt-toolbar label { width: 100%; }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<section class="page-hero">
    <div class="container">
        <div class="admin-bar">
            <div>
                <span class="eyebrow" style="display:inline-block; text-transform:uppercase; letter-spacing:.12em; font-size:.8rem; font-weight:600; color:var(--color-secondary); margin-bottom:8px;">Panel de administración</span>
                <h1 style="margin-bottom:6px;">Contactos</h1>
                <p style="color:var(--color-muted); margin:0;">Sesión: <strong><?= esc(session()->get('user_name')) ?></strong> · <?= esc(session()->get('user_email')) ?></p>
                <p style="color:var(--color-muted); margin:4px 0 0; font-size:.9rem;">Lista compartida con PsyRisk: los contactos, las bajas y los cambios aplican a los dos sitios.</p>
            </div>
            <?= view('pages/admin/_nav', ['actual' => 'contactos']) ?>
        </div>

        <?php $error = session()->getFlashdata('error'); if (is_string($error) && $error !== ''): ?>
            <div class="auth-alert auth-alert-error"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php $success = session()->getFlashdata('success'); if (is_string($success) && $success !== ''): ?>
            <div class="auth-alert auth-alert-success"><?= esc($success) ?></div>
        <?php endif; ?>

        <div class="admin-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
            <div style="display:flex; gap:24px; flex-wrap:wrap;">
                <div>
                    <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Total</div>
                    <strong style="font-size:1.4rem; color:var(--color-text);"><?= (int) $stats['total'] ?></strong>
                </div>
                <div>
                    <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Suscritos</div>
                    <strong style="font-size:1.4rem; color:var(--color-success);"><?= (int) $stats['subscribed'] ?></strong>
                </div>
                <div>
                    <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Dados de baja</div>
                    <strong style="font-size:1.4rem; color:var(--color-muted);"><?= (int) $stats['unsubscribed'] ?></strong>
                </div>
                <div title="Correos que rebotaron. No se listan, no se exportan y no reciben campañas.">
                    <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Lista negra (rebotados)</div>
                    <strong style="font-size:1.4rem; color:var(--color-muted);"><?= (int) $stats['bounced'] ?></strong>
                </div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="<?= base_url('admin/contactos/timeline') ?>" class="btn btn-ghost" title="Ver crecimiento de contactos por semana">Línea de tiempo</a>
                <a href="<?= base_url('admin/contactos/plantilla') ?>" class="btn btn-ghost" title="Descarga el CSV modelo con las columnas correctas">Descargar plantilla</a>
                <a href="<?= base_url('admin/contactos/agregar') ?>" class="btn btn-outline" title="Agregar un email directo, sin IA">+ Agregar directo</a>
                <a href="<?= base_url('admin/contactos/extraer') ?>" class="btn btn-outline">Extraer con IA</a>
                <a href="<?= base_url('admin/contactos/importar') ?>" class="btn btn-primary">Importar CSV</a>
            </div>
        </div>

        <div class="admin-card">
            <form method="get" action="<?= base_url('admin/contactos') ?>" class="admin-form" style="margin-bottom:18px;">
                <div class="form-row-2">
                    <label>
                        <span>Buscar (email, nombre o empresa)</span>
                        <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="hr@empresa.com">
                    </label>
                    <label>
                        <span>Estado</span>
                        <select name="subscribed">
                            <option value="">Todos</option>
                            <option value="1" <?= $filters['subscribed'] === '1' ? 'selected' : '' ?>>Suscritos</option>
                            <option value="0" <?= $filters['subscribed'] === '0' ? 'selected' : '' ?>>Dados de baja</option>
                        </select>
                    </label>
                </div>
                <div class="form-row-2">
                    <label>
                        <span>Fuente</span>
                        <select name="source">
                            <option value="">Todas</option>
                            <option value="csv"           <?= $filters['source'] === 'csv'           ? 'selected' : '' ?>>CSV</option>
                            <option value="ad-extraction" <?= $filters['source'] === 'ad-extraction' ? 'selected' : '' ?>>Extracción IA</option>
                            <option value="manual"        <?= $filters['source'] === 'manual'        ? 'selected' : '' ?>>Manual</option>
                        </select>
                    </label>
                    <div style="display:flex; gap:8px; align-items:end;">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <a href="<?= base_url('admin/contactos') ?>" class="btn btn-ghost">Limpiar</a>
                    </div>
                </div>
            </form>

            <?php if (empty($contactos)): ?>
                <p style="color:var(--color-muted); margin:0; text-align:center; padding:24px 0;">Sin resultados. Importa contactos desde un CSV para comenzar.</p>
            <?php else: ?>
                <div id="dt-toolbar" class="dt-toolbar">
                    <p class="dt-toolbar-title">Filtro rápido de la tabla <span>— se aplica al instante, sin recargar la página</span></p>
                    <div class="dt-toolbar-controls">
                        <label>
                            <span>Fuente</span>
                            <select id="dt-filtro-fuente"><option value="">Todas</option></select>
                        </label>
                        <label>
                            <span>Estado</span>
                            <select id="dt-filtro-estado"><option value="">Todos</option></select>
                        </label>
                        <p class="dt-toolbar-hint">Lo que descargues incluye únicamente las filas visibles según los filtros y la búsqueda que tengas activos. Sin filtros, baja el listado completo.</p>
                    </div>
                </div>

                <div class="ficha-table-wrap dt-wrap">
                    <table class="ficha-table" id="tabla-contactos">
                        <thead>
                            <tr>
                                <th>Email</th>
                                <th>Nombre</th>
                                <th>Empresa</th>
                                <th>Fuente</th>
                                <th>Estado</th>
                                <th>Importado</th>
                                <th class="no-export" style="width:160px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($contactos as $c): ?>
                                <tr>
                                    <td><?= esc($c['email']) ?></td>
                                    <td><?= esc($c['name'] ?? '-') ?></td>
                                    <td><?= esc($c['company'] ?? '-') ?></td>
                                    <td>
                                        <span style="font-size:.78rem; padding:2px 8px; border-radius:6px; background:var(--color-bg-alt); color:var(--color-muted);"><?= esc($c['source']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ((int) $c['subscribed'] === 1): ?>
                                            <span style="color:var(--color-success); font-weight:600;">Activo</span>
                                        <?php else: ?>
                                            <span style="color:var(--color-muted);">De baja</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($c['imported_at'] ?? $c['created_at']) ?></td>
                                    <td class="no-export" style="white-space:nowrap;">
                                        <form method="post" action="<?= base_url('admin/contactos/toggle/' . $c['id']) ?>" style="display:inline; margin:0;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-ghost" style="padding:4px 8px; font-size:.8rem;">
                                                <?= (int) $c['subscribed'] === 1 ? 'Dar de baja' : 'Resuscribir' ?>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= base_url('admin/contactos/eliminar/' . $c['id']) ?>" style="display:inline; margin:0;" data-confirmar="¿Eliminar este contacto? La lista es compartida con PsyRisk: se borra también allá, con su historial de envíos.">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-ghost" style="color:var(--color-danger); padding:4px 8px; font-size:.8rem;">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if (! empty($contactos)): ?>
<script src="<?= base_url('assets/vendor/datatables/jquery.min.js') ?>?v=<?= $dtVer ?>"></script>
<script src="<?= base_url('assets/vendor/datatables/datatables.min.js') ?>?v=<?= $dtVer ?>"></script>
<script <?= csp_script_nonce() ?>>
(function ($) {
    'use strict';

    var COL_FUENTE = 3;
    var COL_ESTADO = 4;
    var COL_IMPORTADO = 5;

    // Nombre del archivo descargado: contactos-enterprisesst-AAAA-MM-DD
    var hoy = new Date();
    var stamp = hoy.getFullYear()
        + '-' + String(hoy.getMonth() + 1).padStart(2, '0')
        + '-' + String(hoy.getDate()).padStart(2, '0');
    var nombreArchivo = 'contactos-enterprisesst-' + stamp;

    // Solo columnas de datos: se excluye "Acciones" (marcada con .no-export).
    // Por defecto Buttons exporta TODAS las páginas respetando la búsqueda y los
    // filtros activos: sin filtros baja el listado completo, con filtros baja el segmento.
    var opcionesExport = { columns: ':not(.no-export)' };

    var tabla = new DataTable('#tabla-contactos', {
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Todos']],
        order: [[COL_IMPORTADO, 'desc']],
        columnDefs: [
            { targets: -1, orderable: false, searchable: false }
        ],
        layout: {
            top1Start: {
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: 'Descargar Excel',
                        title: '',
                        filename: nombreArchivo,
                        sheetName: 'Contactos',
                        exportOptions: opcionesExport
                    },
                    {
                        extend: 'csvHtml5',
                        text: 'Descargar CSV',
                        className: 'dt-btn-soft',
                        title: '',
                        filename: nombreArchivo,
                        bom: true,          // BOM UTF-8 para que Excel respete tildes y eñes
                        fieldSeparator: ';', // separador que espera Excel en español
                        exportOptions: opcionesExport
                    },
                    {
                        extend: 'copyHtml5',
                        text: 'Copiar',
                        className: 'dt-btn-soft',
                        title: '',
                        exportOptions: opcionesExport
                    },
                    {
                        extend: 'print',
                        text: 'Imprimir',
                        className: 'dt-btn-soft',
                        title: 'Contactos EnterpriseSST',
                        exportOptions: opcionesExport
                    }
                ]
            },
            topStart: 'pageLength',
            topEnd: 'search',
            bottomStart: 'info',
            bottomEnd: 'paging'
        },
        language: {
            emptyTable: 'No hay contactos para mostrar',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ contactos',
            infoEmpty: 'Mostrando 0 de 0 contactos',
            infoFiltered: '(filtrados de _MAX_ contactos en total)',
            lengthMenu: 'Mostrar _MENU_ contactos',
            loadingRecords: 'Cargando...',
            processing: 'Procesando...',
            search: 'Buscar:',
            searchPlaceholder: 'Email, nombre o empresa',
            zeroRecords: 'Ningún contacto coincide con la búsqueda',
            paginate: {
                first: 'Primero',
                last: 'Último',
                next: 'Siguiente',
                previous: 'Anterior'
            },
            aria: {
                sortAscending: ': activar para ordenar de forma ascendente',
                sortDescending: ': activar para ordenar de forma descendente'
            },
            buttons: {
                copyTitle: 'Copiado al portapapeles',
                copyKeys: 'Presiona Ctrl + C para copiar los datos.',
                copySuccess: { _: '%d filas copiadas', 1: '1 fila copiada' }
            }
        }
    });

    // El scroll horizontal queda en la tabla, no en los controles de DataTables.
    $('#tabla-contactos').wrap('<div class="dt-scrollx"></div>');

    // Filtros por columna: se alimentan de los valores que realmente existen en la tabla.
    function poblarFiltro(selector, indiceColumna) {
        var $select = $(selector);
        if ($select.length === 0) {
            return;
        }
        var vistos = {};
        var valores = [];
        tabla.column(indiceColumna).data().each(function (valor) {
            var texto = $('<div>').html(valor).text().trim();
            if (texto !== '' && ! vistos[texto]) {
                vistos[texto] = true;
                valores.push(texto);
            }
        });
        valores.sort(function (a, b) { return a.localeCompare(b, 'es'); });
        valores.forEach(function (texto) {
            $select.append($('<option>').val(texto).text(texto));
        });

        $select.on('change', function () {
            var valor = this.value;
            // Coincidencia exacta para no confundir valores que comparten prefijo.
            var termino = valor === ''
                ? ''
                : '^' + valor.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$';
            tabla.column(indiceColumna).search(termino, true, false).draw();
        });
    }

    poblarFiltro('#dt-filtro-fuente', COL_FUENTE);
    poblarFiltro('#dt-filtro-estado', COL_ESTADO);
}(jQuery));
</script>
<?php endif; ?>
<?= $this->endSection() ?>
