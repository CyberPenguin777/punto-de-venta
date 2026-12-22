<?php

use yii\helpers\Url;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var float $ventasHoy */
/** @var int $conteoVentasHoy */
/** @var int $totalProductos */
/** @var array $productosBajosStock */
/** @var int $conteoBajosStock */
/** @var array $vencimientosProximos */
/** @var int $conteoVencimientos */
/** @var string $nombreAMostrar */

$this->title = 'Dashboard';

$meses = [
    'Jan' => 'enero', 'Feb' => 'febrero', 'Mar' => 'marzo', 'Apr' => 'abril', 'May' => 'mayo', 'Jun' => 'junio',
    'Jul' => 'julio', 'Aug' => 'agosto', 'Sep' => 'septiembre', 'Oct' => 'octubre', 'Nov' => 'noviembre', 'Dec' => 'diciembre'
];
$fechaEspanol = ltrim(date('d'), '0') . ' de ' . ($meses[date('M')] ?? date('F')) . ' de ' . date('Y');
?>

<div class="dashboard-home">
    <!-- Cabecera editorial compacta alineada a la izquierda -->
    <header class="dashboard-header mb-4">
        <h1 class="font-editorial m-0" style="font-size: 1.75rem; line-height: 1.2; color: var(--pos-text); letter-spacing: -0.015em;">Resumen del día</h1>
        <p class="m-0 mt-1" style="font-size: 0.9rem; color: var(--pos-text-muted);"><?= Html::encode($fechaEspanol) ?></p>
    </header>

    <!-- 4 métricas operativas -->
    <section class="row g-3 mb-4" aria-label="Indicadores diarios">
        <div class="col-sm-6 col-xl-3">
            <div class="editorial-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="mb-2">
                    <span style="font-size: 0.8rem; font-weight: 500; color: var(--pos-text-muted);">Total productos</span>
                </div>
                <div class="font-tabular" style="font-size: 1.65rem; font-weight: 500; color: var(--pos-text); line-height: 1.2;">
                    <?= number_format($totalProductos) ?>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="editorial-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="mb-2">
                    <span style="font-size: 0.8rem; font-weight: 500; color: var(--pos-text-muted);">Bajo stock</span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between gap-2">
                    <span class="font-tabular" style="font-size: 1.65rem; font-weight: 500; color: <?= $conteoBajosStock > 0 ? 'var(--pos-warning)' : 'var(--pos-text)' ?>; line-height: 1.2;">
                        <?= (int)$conteoBajosStock ?>
                    </span>
                    <?php if ($conteoBajosStock > 0): ?>
                        <span style="font-size: 0.72rem; font-weight: 500; padding: 2px 8px; border-radius: 999px; background: var(--pos-warning-soft); color: var(--pos-warning);">Revisar</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="editorial-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="mb-2">
                    <span style="font-size: 0.8rem; font-weight: 500; color: var(--pos-text-muted);">Por vencer (90 días)</span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between gap-2">
                    <span class="font-tabular" style="font-size: 1.65rem; font-weight: 500; color: <?= $conteoVencimientos > 0 ? 'var(--pos-danger)' : 'var(--pos-text)' ?>; line-height: 1.2;">
                        <?= (int)$conteoVencimientos ?>
                    </span>
                    <?php if ($conteoVencimientos > 0): ?>
                        <span style="font-size: 0.72rem; font-weight: 500; padding: 2px 8px; border-radius: 999px; background: var(--pos-danger-soft); color: var(--pos-danger);">Lotes</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="editorial-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="mb-2">
                    <span style="font-size: 0.8rem; font-weight: 500; color: var(--pos-text-muted);">Ventas de hoy</span>
                </div>
                <div class="font-tabular" style="font-size: 1.65rem; font-weight: 500; color: <?= $ventasHoy > 0 ? 'var(--pos-success)' : 'var(--pos-text)' ?>; line-height: 1.2;">
                    $<?= number_format($ventasHoy, 2) ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Tablas operativas lado a lado -->
    <section class="row g-3">
        <div class="col-lg-6">
            <div class="editorial-card h-100 overflow-hidden d-flex flex-column">
                <div class="px-3 py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--pos-border);">
                    <h2 class="font-editorial m-0" style="font-size: 1.05rem; color: var(--pos-text);">Reposición urgente</h2>
                    <?php if (!empty($productosBajosStock)): ?>
                        <a href="<?= Url::to(['/reporte/bajo-stock']) ?>" style="font-size: 0.8rem; color: var(--pos-primary); text-decoration: none; font-weight: 500;">Ver todos</a>
                    <?php endif; ?>
                </div>
                <div class="table-responsive flex-grow-1">
                    <table class="table editorial-table align-middle m-0">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th class="text-end">Stock</th>
                                <th class="text-end">Mín.</th>
                                <th class="text-end" style="width: 48px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productosBajosStock as $prod): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 500; color: var(--pos-text);"><?= Html::encode($prod->nombre) ?></div>
                                        <div style="font-size: 0.78rem; color: var(--pos-text-muted);"><?= $prod->marca ? Html::encode($prod->marca->nombre) : 'Sin marca' ?></div>
                                    </td>
                                    <td class="text-end font-tabular" style="color: <?= $prod->stock_total <= 0 ? 'var(--pos-danger)' : 'var(--pos-warning)' ?>;">
                                        <?= (int)$prod->stock_total ?>
                                    </td>
                                    <td class="text-end font-tabular" style="color: var(--pos-text-muted);"><?= (int)$prod->stock_minimo ?></td>
                                    <td class="text-end">
                                        <a href="<?= Url::to(['/producto/update', 'id' => $prod->id]) ?>" title="Editar producto" style="color: var(--pos-text-muted);"><i class="fas fa-pen fa-sm"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($productosBajosStock)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4" style="color: var(--pos-text-muted);">Todo el stock está en orden.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="editorial-card h-100 overflow-hidden d-flex flex-column">
                <div class="px-3 py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--pos-border);">
                    <h2 class="font-editorial m-0" style="font-size: 1.05rem; color: var(--pos-text);">Próximos vencimientos</h2>
                    <?php if (!empty($vencimientosProximos)): ?>
                        <a href="<?= Url::to(['/reporte/proximos-vencimientos']) ?>" style="font-size: 0.8rem; color: var(--pos-primary); text-decoration: none; font-weight: 500;">Ver todos</a>
                    <?php endif; ?>
                </div>
                <div class="table-responsive flex-grow-1">
                    <table class="table editorial-table align-middle m-0">
                        <thead>
                            <tr>
                                <th>Lote y producto</th>
                                <th class="text-end">Vence</th>
                                <th class="text-end">Quedan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vencimientosProximos as $lote): ?>
                                <?php
                                $dias = round((strtotime($lote->fecha_vencimiento) - strtotime(date('Y-m-d'))) / 86400);
                                $colorFecha = $dias <= 30 ? 'var(--pos-danger)' : ($dias <= 60 ? 'var(--pos-warning)' : 'var(--pos-text)');
                                ?>
                                <tr>
                                    <td>
                                        <div class="font-tabular" style="font-size: 0.82rem; font-weight: 500;">L-<?= Html::encode($lote->codigo_lote) ?></div>
                                        <div style="font-size: 0.8rem; color: var(--pos-text-muted); max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?= $lote->producto ? Html::encode($lote->producto->nombre) : 'Sin producto' ?>
                                        </div>
                                    </td>
                                    <td class="text-end font-tabular" style="color: <?= $colorFecha ?>;">
                                        <?= date('d/m/Y', strtotime($lote->fecha_vencimiento)) ?>
                                        <div style="font-size: 0.72rem; color: var(--pos-text-muted);"><?= (int)$dias ?> días</div>
                                    </td>
                                    <td class="text-end font-tabular">
                                        <?= (int)$lote->stock_actual ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($vencimientosProximos)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-4" style="color: var(--pos-text-muted);">No hay vencimientos próximos.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
    .dashboard-home {
        padding: 24px 28px;
        max-width: 1440px;
    }
    @media (max-width: 768px) {
        .dashboard-home {
            padding: 16px;
        }
    }
</style>
