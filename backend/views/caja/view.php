<?php
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\SesionCaja $model */
/** @var common\models\Venta[] $ventas */

$this->title = 'Detalle de arqueo #' . $model->id;
?>
<style>
    .arqueo-view {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 24px;
    }
    .metric-card {
        padding: 16px 18px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .metric-label {
        font-size: 0.8rem;
        font-weight: 500;
        color: var(--pos-text-muted);
        margin-bottom: 6px;
    }
    .metric-value {
        font-size: 1.4rem;
        font-weight: 600;
        color: var(--pos-text);
        line-height: 1.2;
    }
    .metric-subtitle {
        font-size: 0.78rem;
        color: var(--pos-text-muted);
        margin-top: 4px;
    }
</style>

<div class="arqueo-view">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="<?= Url::to(['index']) ?>" style="color: var(--pos-text-muted);">Arqueos de caja</a></li>
                    <li class="breadcrumb-item active" style="color: var(--pos-text);">Sesión #<?= $model->id ?></li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                <?= \backend\components\AppBackButton::widget(['url' => ['index']]) ?>
                <h1 class="font-editorial mb-0" style="font-size: 1.6rem; color: var(--pos-text);">Sesión de caja <span class="font-tabular">#<?= $model->id ?></span></h1>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php $isOpen = $model->estado === 'ABIERTA'; ?>
            <span class="editorial-pill <?= $isOpen ? 'editorial-pill-success' : 'editorial-pill-neutral' ?>">
                <?= Html::encode(ucfirst(strtolower($model->estado))) ?>
            </span>
            <?= Html::a('<i class="fas fa-file-pdf me-1"></i> Exportar PDF', ['generar-pdf', 'id' => $model->id], [
                'class' => 'btn btn-sm btn-editorial-neutral px-3 trigger-save-picker',
                'data-mime' => 'application/pdf',
                'data-name' => 'Arqueo_Turno_' . $model->id . '.pdf'
            ]) ?>
        </div>
    </div>

    <!-- INFO STRIP -->
    <div class="editorial-card p-3 px-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <small class="d-block" style="color: var(--pos-text-muted);">Cajero responsable</small>
            <span class="fw-semibold" style="color: var(--pos-text);"><?= Html::encode($model->usuario->nombre_completo ?? 'Sin asignar') ?></span>
        </div>
        <div class="text-md-end">
            <small class="d-block" style="color: var(--pos-text-muted);">Periodo de turno</small>
            <span class="font-tabular fw-medium" style="color: var(--pos-text);">
                <?= date('d/m/Y H:i', strtotime($model->fecha_apertura)) ?>
                &rarr;
                <?= $model->fecha_cierre ? date('d/m/Y H:i', strtotime($model->fecha_cierre)) : '<span class="editorial-pill editorial-pill-success ms-1">En curso</span>' ?>
            </span>
        </div>
    </div>

    <!-- METRICS GRID -->
    <?php 
        $totalDigital = (float)($model->monto_ventas_tarjeta + $model->monto_ventas_transferencia);
        $balanceGlobal = (float)$model->monto_esperado_efectivo + $totalDigital;
        
        $totalRetirosV = 0;
        foreach ($movimientos as $mv) {
            if ($mv->tipo === \common\models\CajaMovimiento::TIPO_EGRESO) {
                $totalRetirosV += $mv->monto;
            }
        }
    ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md">
            <div class="editorial-card metric-card">
                <div class="metric-label">Fondo inicial</div>
                <div class="metric-value font-tabular">$<?= number_format($model->monto_apertura, 2) ?></div>
                <div class="metric-subtitle">Saldo de apertura</div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="editorial-card metric-card">
                <div class="metric-label">Retiros</div>
                <div class="metric-value font-tabular" style="color: <?= $totalRetirosV > 0 ? 'var(--pos-danger)' : 'var(--pos-text)' ?>;">-$<?= number_format($totalRetirosV, 2) ?></div>
                <div class="metric-subtitle">Salidas de efectivo</div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="editorial-card metric-card">
                <div class="metric-label">Efectivo esperado</div>
                <div class="metric-value font-tabular" style="color: var(--pos-success);">$<?= number_format($model->monto_esperado_efectivo, 2) ?></div>
                <div class="metric-subtitle">Debe haber en caja</div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="editorial-card metric-card">
                <div class="metric-label">Cobro electrónico</div>
                <div class="metric-value font-tabular">$<?= number_format($totalDigital, 2) ?></div>
                <div class="metric-subtitle">Tarjeta y transferencia</div>
            </div>
        </div>
        <div class="col-12 col-md">
            <div class="editorial-card metric-card" style="background: var(--pos-surface-low);">
                <div class="metric-label">Balance total</div>
                <div class="metric-value font-tabular">$<?= number_format($balanceGlobal, 2) ?></div>
                <div class="metric-subtitle">Efectivo más digital</div>
            </div>
        </div>
    </div>

    <?php if ($model->estado === 'CERRADA'): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="editorial-card metric-card p-4">
                <div class="metric-label">Efectivo contado (real)</div>
                <div class="metric-value font-tabular" style="font-size: 1.85rem;">$<?= number_format($model->monto_real_efectivo, 2) ?></div>
                <div class="metric-subtitle">Monto físico reportado al cierre.</div>
            </div>
        </div>
        <div class="col-md-6">
            <?php
                $diffBg = $model->diferencia < 0 ? 'var(--pos-danger-soft)' : ($model->diferencia > 0 ? 'var(--pos-success-soft)' : 'var(--pos-surface-low)');
                $diffColor = $model->diferencia < 0 ? 'var(--pos-danger)' : ($model->diferencia > 0 ? 'var(--pos-success)' : 'var(--pos-text)');
                $diffLabel = $model->diferencia < 0 ? 'Faltante' : ($model->diferencia > 0 ? 'Sobrante' : 'Cuadrado');
            ?>
            <div class="editorial-card metric-card p-4" style="background: <?= $diffBg ?>; border-color: <?= $model->diferencia == 0 ? 'var(--pos-border)' : $diffColor ?>;">
                <div class="metric-label" style="color: <?= $diffColor ?>;">Auditoría (<?= $diffLabel ?>)</div>
                <div class="metric-value font-tabular" style="font-size: 1.85rem; color: <?= $diffColor ?>;">$<?= number_format($model->diferencia, 2) ?></div>
                <div class="metric-subtitle" style="color: <?= $diffColor ?>;">
                    <?= $model->diferencia == 0 ? 'El efectivo coincide con el sistema.' : 'Diferencia contra el efectivo esperado.' ?>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="editorial-card p-3 mb-4 small" style="background: var(--pos-surface-low); color: var(--pos-text-muted);">
        <i class="fas fa-lock me-2"></i><strong>Turno en curso:</strong> los campos de efectivo real y diferencia se mostrarán al cerrar la caja.
    </div>
    <?php endif; ?>

    <!-- MOVIMIENTOS DE CAJA -->
    <div class="editorial-card overflow-hidden mb-4">
        <div class="d-flex justify-content-between align-items-center px-4 py-3" style="border-bottom: 1px solid var(--pos-border);">
            <h2 class="font-editorial mb-0" style="font-size: 1.1rem; color: var(--pos-text);">Otros movimientos de caja</h2>
            <span class="editorial-pill editorial-pill-neutral font-tabular"><?= count($movimientos) ?> movimientos</span>
        </div>
        <div class="table-responsive">
            <table class="table editorial-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-start">Tipo</th>
                        <th class="text-start">Fecha y hora</th>
                        <th class="text-start">Concepto o motivo</th>
                        <th class="text-end">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalEgresos = 0;
                    foreach ($movimientos as $m): 
                        if ($m->tipo === \common\models\CajaMovimiento::TIPO_EGRESO) {
                            $totalEgresos += $m->monto;
                        }
                        $isEgreso = $m->tipo === \common\models\CajaMovimiento::TIPO_EGRESO;
                    ?>
                        <tr>
                            <td class="text-start">
                                <span class="editorial-pill <?= $isEgreso ? 'editorial-pill-danger' : 'editorial-pill-success' ?>">
                                    <?= Html::encode(ucfirst(strtolower($m->tipo))) ?>
                                </span>
                            </td>
                            <td class="text-start font-tabular"><?= date('d/m/Y H:i', strtotime($m->fecha)) ?></td>
                            <td class="text-start" style="color: var(--pos-text-muted);"><?= Html::encode($m->motivo) ?></td>
                            <td class="text-end font-tabular fw-semibold" style="color: <?= $isEgreso ? 'var(--pos-danger)' : 'var(--pos-success)' ?>;">
                                <?= $isEgreso ? '-' : '' ?>$<?= number_format($m->monto, 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($movimientos)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 small" style="color: var(--pos-text-muted);">
                                No se registraron retiros ni movimientos adicionales en este turno.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($movimientos)): ?>
                <tfoot style="background: var(--pos-surface-low);">
                    <tr>
                        <td colspan="3" class="text-end fw-semibold">Total egresos registrados:</td>
                        <td class="text-end font-tabular fw-semibold" style="color: var(--pos-danger);">-$<?= number_format($totalEgresos, 2) ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <!-- SALES TABLE -->
    <div class="editorial-card overflow-hidden mb-4">
        <div class="d-flex justify-content-between align-items-center px-4 py-3" style="border-bottom: 1px solid var(--pos-border);">
            <h2 class="font-editorial mb-0" style="font-size: 1.1rem; color: var(--pos-text);">Ventas del turno</h2>
            <span class="editorial-pill editorial-pill-neutral font-tabular"><?= count($ventas) ?> transacciones</span>
        </div>
        <div class="table-responsive">
            <table class="table editorial-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-start">Ticket</th>
                        <th class="text-start">Fecha y hora</th>
                        <th class="text-start">Método</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalVentas = 0;
                    foreach ($ventas as $v): 
                        $totalVentas += $v->total;
                    ?>
                        <tr>
                            <td class="text-start font-tabular fw-semibold">
                                <?= Html::a('#' . Html::encode($v->numero_ticket), ['pos/imprimir', 'id' => $v->id], ['target' => '_blank', 'class' => 'text-decoration-none', 'style' => 'color: var(--pos-primary);', 'title' => 'Ver o reimprimir ticket']) ?>
                            </td>
                            <td class="text-start font-tabular"><?= date('d/m/Y H:i', strtotime($v->fecha)) ?></td>
                            <td class="text-start">
                                <?php
                                $pillClass = 'editorial-pill-neutral';
                                if ($v->metodo_pago === 'EFECTIVO') {
                                    $pillClass = 'editorial-pill-success';
                                } elseif ($v->metodo_pago === 'MIXTO') {
                                    $pillClass = 'editorial-pill-warning';
                                }
                                ?>
                                <span class="editorial-pill <?= $pillClass ?>">
                                    <?= Html::encode(ucfirst(strtolower($v->metodo_pago))) ?>
                                </span>
                                <?php 
                                $refList = [];
                                foreach ($v->ventaPagos as $vp) {
                                    if (!empty($vp->referencia)) {
                                        $refList[] = $vp->metodo . ': ' . $vp->referencia;
                                    }
                                }
                                if (!empty($refList)): ?>
                                    <div class="small mt-1" style="color: var(--pos-text-muted);">
                                        <?= Html::encode(implode(', ', $refList)) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end font-tabular fw-semibold">$<?= number_format($v->total, 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($ventas)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 small" style="color: var(--pos-text-muted);">
                                No hay ventas registradas en esta sesión.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot style="background: var(--pos-surface-low);">
                    <tr>
                        <td colspan="3" class="text-end fw-semibold">Suma total de ventas:</td>
                        <td class="text-end font-tabular fw-semibold" style="color: var(--pos-success); font-size: 1.05rem;">$<?= number_format($totalVentas, 2) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    
    <?php if ($model->estado === 'ABIERTA'): ?>
        <div class="editorial-card p-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="background: var(--pos-warning-soft); border-color: var(--pos-warning);">
            <div style="color: var(--pos-warning);">
                <div class="fw-semibold">Esta sesión de caja sigue abierta</div>
                <div class="small">Realizar el arqueo y cierre al finalizar el turno para registrar los saldos reales.</div>
            </div>
            <?= Html::a('Ir a cierre', ['cerrar', 'id' => $model->id], ['class' => 'btn btn-sm btn-editorial-danger px-3 py-2']) ?>
        </div>
    <?php endif; ?>
</div>
