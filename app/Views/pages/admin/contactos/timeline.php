<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<style>
    .tl-bar-track { background: var(--color-bg-alt); border-radius: 6px; height: 14px; width: 100%; overflow: hidden; min-width: 80px; }
    .tl-bar-fill  { background: var(--color-primary); height: 100%; border-radius: 6px; transition: width .2s ease; }
    .tl-num       { font-variant-numeric: tabular-nums; }
    .tl-chart-wrap { width: 100%; overflow-x: auto; }
    .tl-chart svg { display: block; width: 100%; height: auto; }
    .tl-axis-label { fill: var(--color-muted); font-size: 12px; font-family: inherit; }
    .tl-value-label { fill: var(--color-primary); font-size: 13px; font-weight: 700; font-family: inherit; }
    .tl-legend { display:flex; align-items:center; gap:8px; color:var(--color-muted); font-size:.85rem; margin-bottom:6px; }
    .tl-legend .dot { width:10px; height:10px; border-radius:50%; background:var(--color-primary); display:inline-block; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$mesesAbr = [1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic'];

$fmtRange = static function (string $start, string $end) use ($mesesAbr): string {
    $s = strtotime($start);
    $e = strtotime($end);
    $sd = date('d', $s);
    $sm = $mesesAbr[(int) date('n', $s)];
    $ed = date('d', $e);
    $em = $mesesAbr[(int) date('n', $e)];
    $ey = date('Y', $e);
    if (date('n', $s) === date('n', $e) && date('Y', $s) === date('Y', $e)) {
        return "{$sd}–{$ed} {$em} {$ey}";
    }
    return "{$sd} {$sm} – {$ed} {$em} {$ey}";
};
$fmtDate = static function (string $d) use ($mesesAbr): string {
    $t = strtotime($d);
    return date('d', $t) . ' ' . $mesesAbr[(int) date('n', $t)] . ' ' . date('Y', $t);
};
// Formato compacto tipo 5.27K (como la imagen de referencia).
$fmtK = static function ($v): string {
    $v = (int) $v;
    if (abs($v) >= 1000) {
        return rtrim(rtrim(number_format($v / 1000, 2, '.', ''), '0'), '.') . 'K';
    }
    return (string) $v;
};
?>

<section class="page-hero">
    <div class="container">
        <div class="admin-bar">
            <div>
                <span class="eyebrow" style="display:inline-block; text-transform:uppercase; letter-spacing:.12em; font-size:.8rem; font-weight:600; color:var(--color-secondary); margin-bottom:8px;">Panel de administración</span>
                <h1 style="margin-bottom:6px;">Crecimiento de contactos</h1>
                <p style="color:var(--color-muted); margin:0;">Evolución semanal de la base de contactos (lunes a domingo).</p>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="<?= base_url('admin/contactos') ?>" class="btn btn-ghost">← Volver a contactos</a>
            </div>
        </div>

        <div class="admin-card">
            <form method="get" action="<?= base_url('admin/contactos/timeline') ?>" class="admin-form" style="margin:0;">
                <div class="form-row-2">
                    <label>
                        <span>Año</span>
                        <select name="year">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y ?>" <?= (int) $filters['year'] === (int) $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div></div>
                </div>
                <div class="form-row-2">
                    <label>
                        <span>Desde (opcional)</span>
                        <input type="date" name="from" value="<?= esc($filters['from'], 'attr') ?>">
                    </label>
                    <label>
                        <span>Hasta (opcional)</span>
                        <input type="date" name="to" value="<?= esc($filters['to'], 'attr') ?>">
                    </label>
                </div>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="<?= base_url('admin/contactos/timeline') ?>" class="btn btn-ghost">Limpiar</a>
                    <span style="color:var(--color-muted); font-size:.85rem;">
                        <?php if ($filters['mode'] === 'range'): ?>
                            Rango: <strong><?= esc($fmtDate($summary['startDate'])) ?></strong> a <strong><?= esc($fmtDate($summary['endDate'])) ?></strong>
                        <?php else: ?>
                            Mostrando todo el año <strong><?= (int) $filters['year'] ?></strong>. Usa "desde/hasta" para acotar un periodo.
                        <?php endif; ?>
                    </span>
                </div>
            </form>
        </div>

        <?php
        // ─── Construcción del gráfico SVG (curva de crecimiento de la base) ───
        $points = [];
        foreach ($weeks as $w) {
            $points[] = (int) $w['cumulativeTotal'];
        }
        $n = count($points);

        if ($n >= 2):
            // Lienzo y área de dibujo.
            $W = 880; $H = 300;
            $PADL = 60; $PADR = 64; $PADT = 28; $PADB = 44;
            $plotW = $W - $PADL - $PADR;
            $plotH = $H - $PADT - $PADB;
            $plotBottom = $PADT + $plotH;

            // Escala Y ajustada al rango de datos (con aire arriba/abajo), estilo sparkline.
            $yMin = min($points);
            $yMax = max($points);
            $span = $yMax - $yMin;
            if ($span <= 0) { $span = max(1, (int) round($yMax * 0.1)); }
            $yLo = $yMin - $span * 0.12;
            $yHi = $yMax + $span * 0.12;
            $yRange = $yHi - $yLo ?: 1;

            // Coordenadas de cada punto.
            $coords = [];
            foreach ($points as $i => $val) {
                $x = $n === 1 ? $PADL + $plotW / 2 : $PADL + ($i / ($n - 1)) * $plotW;
                $y = $PADT + (1 - ($val - $yLo) / $yRange) * $plotH;
                $coords[] = [round($x, 1), round($y, 1)];
            }

            // Path suave (Catmull-Rom -> Bézier cúbica).
            $smooth = static function (array $pts): string {
                $m = count($pts);
                if ($m < 2) { return ''; }
                if ($m === 2) { return "M{$pts[0][0]},{$pts[0][1]} L{$pts[1][0]},{$pts[1][1]}"; }
                $d = "M{$pts[0][0]},{$pts[0][1]}";
                for ($i = 0; $i < $m - 1; $i++) {
                    $p0 = $pts[$i === 0 ? 0 : $i - 1];
                    $p1 = $pts[$i];
                    $p2 = $pts[$i + 1];
                    $p3 = $pts[$i + 2 < $m ? $i + 2 : $m - 1];
                    $cp1x = round($p1[0] + ($p2[0] - $p0[0]) / 6, 1);
                    $cp1y = round($p1[1] + ($p2[1] - $p0[1]) / 6, 1);
                    $cp2x = round($p2[0] - ($p3[0] - $p1[0]) / 6, 1);
                    $cp2y = round($p2[1] - ($p3[1] - $p1[1]) / 6, 1);
                    $d .= " C{$cp1x},{$cp1y} {$cp2x},{$cp2y} {$p2[0]},{$p2[1]}";
                }
                return $d;
            };
            $linePath = $smooth($coords);
            $first = $coords[0];
            $last  = $coords[$n - 1];
            $areaPath = $linePath . " L{$last[0]},{$plotBottom} L{$first[0]},{$plotBottom} Z";

            // Etiquetas de mes en el eje X (marca el primer punto de cada mes).
            $monthLabels = [];
            $prevMonth = null;
            foreach ($weeks as $i => $w) {
                $mn = (int) date('n', strtotime($w['start']));
                if ($mn !== $prevMonth) {
                    $monthLabels[] = ['x' => $coords[$i][0], 'label' => ucfirst($mesesAbr[$mn])];
                    $prevMonth = $mn;
                }
            }
        ?>
        <div class="admin-card">
            <div class="tl-legend"><span class="dot"></span> Total de contactos en la base, semana a semana</div>
            <div class="tl-chart-wrap">
                <div class="tl-chart">
                    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="xMidYMid meet" role="img"
                         aria-label="Curva de crecimiento de la base de contactos">
                        <defs>
                            <linearGradient id="tlFill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%"   stop-color="#bd9751" stop-opacity="0.20"/>
                                <stop offset="100%" stop-color="#bd9751" stop-opacity="0"/>
                            </linearGradient>
                        </defs>

                        <!-- eje X base -->
                        <line x1="<?= $PADL ?>" y1="<?= $plotBottom ?>" x2="<?= $PADL + $plotW ?>" y2="<?= $plotBottom ?>"
                              stroke="var(--color-bg-alt)" stroke-width="1"/>

                        <!-- área bajo la curva -->
                        <path d="<?= $areaPath ?>" fill="url(#tlFill)" stroke="none"/>

                        <!-- línea de tendencia -->
                        <path d="<?= $linePath ?>" fill="none" stroke="#bd9751" stroke-width="2.5"
                              stroke-linejoin="round" stroke-linecap="round"/>

                        <!-- puntos en extremos -->
                        <circle cx="<?= $first[0] ?>" cy="<?= $first[1] ?>" r="4" fill="#bd9751"/>
                        <circle cx="<?= $last[0] ?>"  cy="<?= $last[1] ?>"  r="4" fill="#bd9751"/>

                        <!-- valor inicio (izquierda) y fin (derecha), como la imagen -->
                        <text class="tl-value-label" x="<?= $first[0] - 10 ?>" y="<?= $first[1] + 4 ?>" text-anchor="end"><?= esc($fmtK($points[0])) ?></text>
                        <text class="tl-value-label" x="<?= $last[0] + 10 ?>"  y="<?= $last[1] + 4 ?>"  text-anchor="start"><?= esc($fmtK($points[$n - 1])) ?></text>

                        <!-- etiquetas de mes -->
                        <?php foreach ($monthLabels as $ml): ?>
                            <text class="tl-axis-label" x="<?= $ml['x'] ?>" y="<?= $H - 16 ?>" text-anchor="middle"><?= esc($ml['label']) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="admin-card">
            <p style="color:var(--color-muted); margin:0; text-align:center; padding:18px 0;">
                Se necesitan al menos 2 semanas con altas para dibujar la curva de crecimiento. Prueba con un año o rango más amplio.
            </p>
        </div>
        <?php endif; ?>

        <div class="admin-card" style="display:flex; gap:24px; flex-wrap:wrap;">
            <div>
                <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Base al inicio</div>
                <strong class="tl-num" style="font-size:1.4rem; color:var(--color-muted);"><?= (int) $summary['baseStart'] ?></strong>
            </div>
            <div>
                <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Base al final</div>
                <strong class="tl-num" style="font-size:1.4rem; color:var(--color-primary);"><?= (int) $summary['baseEnd'] ?></strong>
            </div>
            <div>
                <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Nuevos en el periodo</div>
                <strong class="tl-num" style="font-size:1.4rem; color:var(--color-success);">+<?= (int) $summary['totalPeriod'] ?></strong>
            </div>
            <div>
                <div style="font-size:.78rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.08em;">Promedio por semana</div>
                <strong class="tl-num" style="font-size:1.4rem; color:var(--color-text);"><?= esc($summary['avgPerWeek']) ?></strong>
            </div>
        </div>

        <div class="admin-card">
            <?php if (empty($weeks)): ?>
                <p style="color:var(--color-muted); margin:0; text-align:center; padding:24px 0;">
                    No hay altas de contactos en este periodo. Prueba con otro año o rango de fechas.
                </p>
            <?php else: ?>
                <div class="ficha-table-wrap">
                    <table class="ficha-table">
                        <thead>
                            <tr>
                                <th style="width:210px;">Semana</th>
                                <th style="width:90px;">Nuevos</th>
                                <th style="width:130px;">Total base</th>
                                <th>Crecimiento semanal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($weeks as $w): ?>
                                <?php $pct = $maxWeekly > 0 ? max(3, round($w['count'] / $maxWeekly * 100)) : 0; ?>
                                <tr>
                                    <td><?= esc($fmtRange($w['start'], $w['end'])) ?></td>
                                    <td class="tl-num"><strong>+<?= (int) $w['count'] ?></strong></td>
                                    <td class="tl-num" style="color:var(--color-primary);"><?= (int) $w['cumulativeTotal'] ?></td>
                                    <td>
                                        <div class="tl-bar-track" title="<?= (int) $w['count'] ?> nuevo(s)">
                                            <div class="tl-bar-fill" style="width:<?= $pct ?>%;"></div>
                                        </div>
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
