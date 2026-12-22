<?php
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Compra $model */
/** @var common\models\CompraDetalle[] $detalles */

$this->title = 'Detalle de compra: ' . $model->numero_documento;
?>
<style>
    .compra-view { max-width: 1200px; margin: 0 auto; padding: 4px 4px 24px; user-select: none; }
    .metric-label { font-size: 0.8rem; font-weight: 500; color: var(--pos-text-muted); margin-bottom: 6px; }
    .metric-value { font-size: 1.75rem; font-weight: 600; color: var(--pos-text); line-height: 1.2; }
</style>

<div class="compra-view">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="<?= Url::to(['index']) ?>" style="color: var(--pos-text-muted);">Historial de compras</a></li>
                    <li class="breadcrumb-item active" style="color: var(--pos-text);">Detalle de factura</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                <?= \backend\components\AppBackButton::widget(['url' => ['index']]) ?>
                <h1 class="font-editorial mb-0" style="font-size: 1.65rem; color: var(--pos-text);">Factura <span class="font-tabular">#<?= Html::encode($model->numero_documento) ?></span></h1>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="editorial-pill editorial-pill-success">Recibido</span>
            <?= Html::a('<i class="fas fa-file-pdf me-1"></i> Exportar PDF', ['generar-pdf', 'id' => $model->id], [
                'class' => 'btn btn-sm btn-editorial-neutral px-3 trigger-save-picker',
                'data-mime' => 'application/pdf',
                'data-name' => 'Compra_' . Html::encode($model->numero_documento) . '.pdf'
            ]) ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="editorial-card p-4 h-100">
                <div class="row g-3">
                    <div class="col-md-6" style="border-right: 1px solid var(--pos-border);">
                        <div class="metric-label">Proveedor</div>
                        <div class="fw-semibold fs-6 mb-1" style="color: var(--pos-text);"><?= Html::encode($model->proveedor->nombre_comercial ?? 'Sin proveedor') ?></div>
                        <div class="small font-tabular" style="color: var(--pos-text-muted);">RFC: <?= Html::encode($model->proveedor->rfc ?? ($model->proveedor->rif ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-md-6 ps-md-4">
                        <div class="metric-label">Información del documento</div>
                        <div class="fw-semibold mb-1" style="color: var(--pos-text);"><?= Html::encode(ucfirst(strtolower((string)$model->tipo_documento))) ?>: <span class="font-tabular"><?= Html::encode($model->numero_documento) ?></span></div>
                        <div class="small font-tabular" style="color: var(--pos-text-muted);">Recepción: <?= date('d/m/Y H:i', strtotime($model->fecha_recepcion)) ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="editorial-card p-4 h-100 d-flex flex-column justify-content-center" style="background: var(--pos-surface-low);">
                <div class="metric-label">Monto total de factura</div>
                <div class="metric-value font-tabular">$<?= number_format($model->total, 2) ?></div>
                <div class="small mt-1" style="color: var(--pos-text-muted);">Incluye impuestos acreditados</div>
            </div>
        </div>
    </div>

    <!-- ITEMS TABLE -->
    <div class="editorial-card overflow-hidden">
        <div class="px-4 py-3" style="border-bottom: 1px solid var(--pos-border);">
            <h2 class="font-editorial mb-0" style="font-size: 1.1rem; color: var(--pos-text);">Productos adquiridos</h2>
        </div>
        <div class="table-responsive">
            <table class="table editorial-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="text-start">Descripción del producto</th>
                        <th class="text-end">Cant.</th>
                        <th class="text-end">Costo unitario</th>
                        <th class="text-end">Total línea</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalles as $d): ?>
                        <tr>
                            <td class="text-start fw-medium"><?= Html::encode($d->producto->nombre) ?></td>
                            <td class="text-end"><span class="editorial-pill editorial-pill-neutral font-tabular"><?= number_format($d->cantidad) ?></span></td>
                            <td class="text-end font-tabular">$<?= number_format($d->precio_costo, 2) ?></td>
                            <td class="text-end font-tabular fw-semibold">$<?= number_format($d->total_linea, 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot style="background: var(--pos-surface-low);">
                    <tr>
                        <td colspan="3" class="text-end fw-semibold">Valor total de reposición de inventario:</td>
                        <td class="text-end font-tabular fw-semibold" style="font-size: 1.1rem;">$<?= number_format($model->total, 2) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
