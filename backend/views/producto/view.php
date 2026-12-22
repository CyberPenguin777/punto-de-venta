<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var common\models\Producto $model */
/** @var array $lotes */
/** @var array $movimientos */
/** @var string $tipo_fec */
/** @var string $desde */
/** @var string $hasta */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Productos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// Registro de assets
\yii\web\YiiAsset::register($this);
if (class_exists('yii\bootstrap5\BootstrapPluginAsset')) {
    \yii\bootstrap5\BootstrapPluginAsset::register($this);
}

// Variables con fallback por seguridad
$tipo_fec = $tipo_fec ?? 'venc';
$desde = $desde ?? '';
$hasta = $hasta ?? '';

// Cálculo de stock real (usando la relación correcta loteProductos)
$stockRealCount = 0;
if ($model->loteProductos) {
    foreach ($model->loteProductos as $l) {
        if ($l->estado === 'ACTIVO' && strtotime($l->fecha_vencimiento) > time()) {
            $stockRealCount += $l->stock_actual;
        }
    }
}

// Cálculos de utilidad
$porcentajeImpuesto = $model->impuesto ? $model->impuesto->porcentaje : 0;
$precioNeto = $model->precio_venta / (1 + ($porcentajeImpuesto / 100));
$utilidad = $precioNeto - $model->precio_compra;
?>

<style>
    .producto-view {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 28px;
    }
    #productTabs {
        border-bottom: 1px solid var(--pos-border) !important;
        margin-bottom: 16px;
        gap: 4px;
    }
    #productTabs .nav-link {
        background: transparent !important;
        border: none !important;
        border-bottom: 2px solid transparent !important;
        color: var(--pos-text-muted) !important;
        padding: 10px 18px !important;
        font-weight: 500 !important;
        font-size: 0.9rem;
        box-shadow: none !important;
    }
    #productTabs .nav-link:hover {
        color: var(--pos-text) !important;
    }
    #productTabs .nav-link.active {
        color: var(--pos-primary) !important;
        border-bottom: 2px solid var(--pos-primary) !important;
        font-weight: 600 !important;
    }
    .metric-card {
        padding: 16px 18px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .metric-title {
        font-size: 0.8rem;
        font-weight: 500;
        color: var(--pos-text-muted);
        margin-bottom: 6px;
    }
    .metric-value {
        font-size: 1.55rem;
        font-weight: 600;
        color: var(--pos-text);
        line-height: 1.2;
        margin-bottom: 4px;
    }
    .metric-subtitle {
        font-size: 0.78rem;
        color: var(--pos-text-muted);
    }
    .modal.modal-static .modal-dialog {
        transform: none !important;
        transition: none !important;
    }
    #modalIngreso .modal-content,
    #modalSeguridadLote .modal-content,
    #modalToggleConfirmacion .modal-content {
        background: var(--pos-surface);
        border: 1px solid var(--pos-border);
        border-radius: var(--pos-radius-lg);
        color: var(--pos-text);
    }
    #modalIngreso .modal-header,
    #modalSeguridadLote .modal-header {
        background: var(--pos-surface);
        border-bottom: 1px solid var(--pos-border);
        padding: 16px 20px;
    }
    #modalIngreso .modal-footer {
        background: var(--pos-surface-low);
        border-top: 1px solid var(--pos-border);
        padding: 12px 20px;
    }
</style>

<div class="producto-view">

    <!-- Cabecera de acciones -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <?= \backend\components\AppBackButton::widget(['url' => ['index']]) ?>
            <div>
                <h1 class="font-editorial mb-0" style="font-size: 1.65rem; color: var(--pos-text);">
                    <?= Html::encode($this->title) ?>
                    <?php if ($model->es_servicio): ?>
                        <span class="editorial-pill editorial-pill-neutral align-middle ms-2">Servicio</span>
                    <?php endif; ?>
                </h1>
                <?php if ($model->codigo_barras): ?>
                    <div class="small" style="color: var(--pos-text-muted);">Código de barras: <span class="font-tabular fw-medium"><?= Html::encode($model->codigo_barras) ?></span></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a('<i class="fas fa-edit me-1"></i> Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-sm btn-editorial-primary px-3 py-2']) ?>
            <?php if ($model->activo): ?>
                <?= Html::a('<i class="fas fa-ban me-1"></i> Desactivar', '#', [
                    'class' => 'btn btn-sm btn-editorial-danger px-3 py-2 btn-toggle-activo',
                    'data-id' => $model->id,
                    'data-action' => 'desactivar',
                    'data-nombre' => Html::encode($model->nombre),
                ]) ?>
            <?php else: ?>
                <?= Html::a('<i class="fas fa-check-circle me-1"></i> Activar', '#', [
                    'class' => 'btn btn-sm btn-editorial-success px-3 py-2 btn-toggle-activo',
                    'data-id' => $model->id,
                    'data-action' => 'activar',
                    'data-nombre' => Html::encode($model->nombre),
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <?php Pjax::begin(['id' => 'pjax-producto-details']); ?>

    <!-- Tarjetas de resumen -->
    <div class="row g-3 mb-4">
        <?php if (!$model->es_servicio): ?>
        <div class="col-6 col-md-3">
            <div class="editorial-card metric-card">
                <div class="metric-title">Stock disponible real</div>
                <div class="metric-value font-tabular"><?= number_format($stockRealCount, 0) ?> <small style="font-family: var(--font-sans); font-size: 0.85rem; font-weight: 400; color: var(--pos-text-muted);"><?= $model->unidad ? Html::encode($model->unidad->abreviatura) : '' ?></small></div>
                <div class="metric-subtitle">Existencia en buen estado</div>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-6 col-md-3">
            <div class="editorial-card metric-card">
                <div class="metric-title">Precio de venta</div>
                <div class="metric-value font-tabular" style="color: var(--pos-success);">$<?= number_format($model->precio_venta, 2) ?></div>
                <div class="metric-subtitle">IVA incluido</div>
            </div>
        </div>

        <?php if (!$model->es_servicio): ?>
        <div class="col-6 col-md-3">
            <div class="editorial-card metric-card">
                <div class="metric-title">Existencia total</div>
                <div class="metric-value font-tabular"><?= number_format($model->stock_total, 0) ?></div>
                <div class="metric-subtitle"><?= $model->unidad ? Html::encode(ucfirst(strtolower($model->unidad->nombre))) : 'Unidades' ?></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-6 col-md-3">
            <div class="editorial-card metric-card">
                <div class="metric-title">Utilidad real (u.)</div>
                <div class="metric-value font-tabular">$<?= number_format($utilidad, 2) ?></div>
                <div class="metric-subtitle">Ganancia neta</div>
            </div>
        </div>
    </div>

    <!-- Pestañas -->
    <ul class="nav nav-tabs border-0" id="productTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button" role="tab">General</button>
        </li>
        <?php if (!$model->es_servicio): ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="inventory-tab" data-bs-toggle="tab" data-bs-target="#inventory" type="button" role="tab">Lotes y existencias</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="kardex-tab" data-bs-toggle="tab" data-bs-target="#kardex" type="button" role="tab">Historial (Kardex)</button>
        </li>
        <?php endif; ?>
    </ul>

    <div class="tab-content editorial-card p-3 p-md-4 mb-4" id="productTabsContent">

        <!-- Pestaña: General -->
        <div class="tab-pane fade show active" id="details" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-7">
                    <h2 class="mb-3" style="font-size: 0.95rem; font-weight: 600; color: var(--pos-text);">Información técnica</h2>
                    <div class="table-responsive">
                        <table class="table editorial-table align-middle mb-0">
                            <tbody>
                                <tr>
                                    <th class="ps-0" style="width: 40%; background: transparent !important;">Nombre genérico</th>
                                    <td class="fw-medium"><?= Html::encode($model->nombre_generico ?: 'No aplica') ?></td>
                                </tr>
                                <tr>
                                    <th class="ps-0" style="background: transparent !important;">Receta médica</th>
                                    <td>
                                        <span class="editorial-pill <?= $model->requiere_receta ? 'editorial-pill-danger' : 'editorial-pill-neutral' ?>">
                                            <?= $model->requiere_receta ? 'Obligatoria' : 'No necesaria' ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="ps-0" style="background: transparent !important;">Marca o laboratorio</th>
                                    <td><?= $model->marca ? Html::encode($model->marca->nombre) : '<span style="color: var(--pos-text-muted);">Sin marca</span>' ?></td>
                                </tr>
                                <tr>
                                    <th class="ps-0" style="background: transparent !important;">Categoría</th>
                                    <td><?= $model->categoria ? Html::encode($model->categoria->nombre) : 'Sin categoría' ?></td>
                                </tr>
                                <?php if ($model->codigo_barras): ?>
                                <tr>
                                    <th class="ps-0" style="background: transparent !important;">Código de barras</th>
                                    <td class="font-tabular"><?= Html::encode($model->codigo_barras) ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <th class="ps-0" style="background: transparent !important;">Precio de compra</th>
                                    <td class="font-tabular fw-semibold">$<?= number_format($model->precio_compra, 2) ?></td>
                                </tr>
                                <tr>
                                    <th class="ps-0" style="background: transparent !important;">IVA aplicado</th>
                                    <td class="font-tabular"><?= $model->impuesto ? Html::encode($model->impuesto->nombre) : 'N/A' ?> (<?= $porcentajeImpuesto ?>%)</td>
                                </tr>
                                <tr>
                                    <th class="ps-0" style="background: transparent !important;">Stock mínimo</th>
                                    <td><span class="editorial-pill editorial-pill-neutral font-tabular"><?= $model->stock_minimo ?> <?= $model->unidad ? Html::encode($model->unidad->abreviatura) : '' ?></span></td>
                                </tr>
                                <tr>
                                    <th class="ps-0" style="background: transparent !important;">Estado</th>
                                    <td>
                                        <span class="editorial-pill <?= $model->activo ? 'editorial-pill-success' : 'editorial-pill-danger' ?>"><?= $model->activo ? 'Activo' : 'Inactivo' ?></span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="col-lg-5">
                    <h2 class="mb-3" style="font-size: 0.95rem; font-weight: 600; color: var(--pos-text);">Imagen del producto</h2>
                    <div class="editorial-card p-3 d-flex align-items-center justify-content-center" style="min-height: 220px; background: var(--pos-surface-low);">
                        <?php if ($model->imagen_url): ?>
                            <?= Html::img($model->imagen_url, ['class' => 'img-fluid rounded', 'style' => 'max-height: 240px;', 'alt' => $model->nombre]) ?>
                        <?php else: ?>
                            <div class="text-center small" style="color: var(--pos-text-muted);"><i class="fas fa-image fa-lg mb-2 d-block"></i>Sin imagen</div>
                        <?php endif; ?>
                    </div>
                    <?php if ($model->descripcion): ?>
                    <div class="mt-3 p-3 rounded" style="background: var(--pos-surface-low); border: 1px solid var(--pos-border);">
                        <div class="small fw-semibold mb-1" style="color: var(--pos-text);">Descripción</div>
                        <div class="small" style="color: var(--pos-text-muted);"><?= nl2br(Html::encode($model->descripcion)) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!$model->es_servicio): ?>
        <!-- Pestaña: Lotes -->
        <div class="tab-pane fade" id="inventory" role="tabpanel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <form method="get" class="d-flex flex-wrap align-items-center gap-2">
                    <input type="hidden" name="r" value="producto/view">
                    <input type="hidden" name="id" value="<?= $model->id ?>">
                    <select name="tipo_fec" class="form-select form-select-sm" style="width: auto; border-color: var(--pos-border-strong);">
                        <option value="venc" <?= $tipo_fec === 'venc' ? 'selected' : '' ?>>Vencimiento</option>
                        <option value="ing" <?= $tipo_fec === 'ing' ? 'selected' : '' ?>>Ingreso</option>
                    </select>
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Del</span>
                        <input type="date" name="desde" id="lotes-desde" class="form-control" style="border-color: var(--pos-border-strong);" value="<?= Html::encode($desde) ?>">
                    </div>
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Al</span>
                        <input type="date" name="hasta" id="lotes-hasta" class="form-control" style="border-color: var(--pos-border-strong);" value="<?= Html::encode($hasta) ?>">
                    </div>
                    <button type="submit" class="btn btn-sm btn-editorial-primary px-3" id="btn-lotes-filter"><i class="fas fa-filter"></i></button>
                </form>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-sm btn-editorial-success px-3" data-bs-toggle="modal" data-bs-target="#modalIngreso"><i class="fas fa-plus me-1"></i> Nuevo ingreso</button>
                    <button class="btn btn-sm btn-editorial-warning px-3" data-bs-toggle="modal" data-bs-target="#modalAjuste"><i class="fas fa-sliders-h me-1"></i> Ajuste manual</button>
                </div>
            </div>
            <div class="editorial-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table editorial-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="text-start">Código de lote</th>
                                <th class="text-start">Vencimiento</th>
                                <th class="text-start">Días para vencer</th>
                                <th class="text-end">Stock actual</th>
                                <th class="text-center">Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lotes)): ?>
                                <tr><td colspan="6" class="text-center py-4 small" style="color: var(--pos-text-muted);">No se encontraron lotes activos.</td></tr>
                            <?php else: foreach ($lotes as $lote):
                                $fechaV = new \DateTime($lote->fecha_vencimiento); $hoy = new \DateTime(); $diasV = (int)$hoy->diff($fechaV)->format("%r%a");
                                $colorV = ($diasV < 0) ? 'var(--pos-danger)' : (($diasV <= 90) ? 'var(--pos-warning)' : 'var(--pos-success)'); ?>
                                <tr>
                                    <td class="text-start font-tabular fw-medium"><?= Html::encode($lote->codigo_lote) ?></td>
                                    <td class="text-start font-tabular"><?= Yii::$app->formatter->asDate($lote->fecha_vencimiento) ?></td>
                                    <td class="text-start font-tabular fw-medium" style="color: <?= $colorV ?>;"><?= $diasV < 0 ? 'Vencido' : "$diasV días" ?></td>
                                    <td class="text-end font-tabular fw-semibold"><?= number_format($lote->stock_actual, 0) ?></td>
                                    <td class="text-center"><span class="editorial-pill <?= ($lote->estado === 'ACTIVO' ? 'editorial-pill-success' : 'editorial-pill-danger') ?>"><?= Html::encode(ucfirst(strtolower($lote->estado))) ?></span></td>
                                    <td class="text-end text-nowrap">
                                        <button class="btn btn-sm btn-editorial-danger" onclick="requestLoteAction(<?= $lote->id ?>, 'BAJA', 'Baja por mermas o error')">
                                            <i class="fas fa-arrow-down me-1"></i> Baja
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pestaña: Kardex -->
        <div class="tab-pane fade" id="kardex" role="tabpanel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h2 class="mb-0" style="font-size: 0.95rem; font-weight: 600; color: var(--pos-text);">Historial de movimientos</h2>
                <form method="get" class="d-flex flex-wrap align-items-center gap-2">
                    <input type="hidden" name="r" value="producto/view">
                    <input type="hidden" name="id" value="<?= $model->id ?>">
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Del</span>
                        <input type="date" name="desde" id="kardex-desde" class="form-control" style="border-color: var(--pos-border-strong);" value="<?= Html::encode($desde) ?>">
                    </div>
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Al</span>
                        <input type="date" name="hasta" id="kardex-hasta" class="form-control" style="border-color: var(--pos-border-strong);" value="<?= Html::encode($hasta) ?>">
                    </div>
                    <button type="submit" class="btn btn-sm btn-editorial-primary px-3" id="btn-kardex-filter"><i class="fas fa-filter"></i></button>
                </form>
            </div>
            <div class="editorial-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table editorial-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="text-start">Fecha y hora</th>
                                <th class="text-start">Operación</th>
                                <th class="text-start">Lote</th>
                                <th class="text-end">Cant.</th>
                                <th class="text-end">Stock anterior</th>
                                <th class="text-end">Stock nuevo</th>
                                <th class="text-start">Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($movimientos)): ?>
                                <tr><td colspan="7" class="text-center py-4 small" style="color: var(--pos-text-muted);">No se encontraron movimientos registrados.</td></tr>
                            <?php else: foreach ($movimientos as $mov): ?>
                                <tr>
                                    <td class="text-start font-tabular small"><?= Yii::$app->formatter->asDatetime($mov->fecha) ?></td>
                                    <td class="text-start"><span class="editorial-pill editorial-pill-neutral"><?= Html::encode(ucfirst(strtolower($mov->motivo))) ?></span></td>
                                    <td class="text-start font-tabular small"><?= $mov->lote ? Html::encode($mov->lote->codigo_lote) : '<span style="color: var(--pos-text-muted);">N/A</span>' ?></td>
                                    <td class="text-end font-tabular fw-semibold" style="color: <?= $mov->tipo === 'ENTRADA' ? 'var(--pos-success)' : 'var(--pos-danger)' ?>;">
                                        <?= ($mov->tipo === 'ENTRADA' ? '+' : '-') . number_format($mov->cantidad, 0) ?>
                                    </td>
                                    <td class="text-end font-tabular small" style="color: var(--pos-text-muted);"><?= number_format($mov->stock_anterior, 0) ?></td>
                                    <td class="text-end font-tabular fw-semibold"><?= number_format($mov->stock_nuevo, 0) ?></td>
                                    <td class="text-start small"><?= $mov->usuario ? Html::encode($mov->usuario->nombre_completo) : 'N/A' ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php Pjax::end(); ?>
</div>

<!-- Modal: Ingreso de stock -->
<div class="modal fade" id="modalIngreso" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial mb-0">Carga de stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formIngreso" onsubmit="event.preventDefault(); window.procesarIngreso(this);">
                <div class="modal-body p-4">
                    <div id="error-ingreso" class="alert alert-danger d-none py-2 small"></div>
                    <input type="hidden" name="producto_id" value="<?= $model->id ?>">
                    <div class="row g-3">
                        <div class="col-7">
                            <label class="form-label small fw-medium">Código de lote</label>
                            <input type="text" name="codigo_lote" class="form-control font-tabular" style="border-color: var(--pos-border-strong);" required placeholder="Identificador de lote">
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-medium">Vencimiento</label>
                            <input type="date" name="fecha_vencimiento" class="form-control" style="border-color: var(--pos-border-strong);" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-medium">Cantidad</label>
                            <input type="number" name="cantidad" class="form-control font-tabular" style="border-color: var(--pos-border-strong);" required min="1">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-medium">Costo unitario</label>
                            <input type="number" step="0.01" name="precio_compra" class="form-control font-tabular" style="border-color: var(--pos-border-strong);" required value="<?= $model->precio_compra ?>">
                        </div>
                        <div class="col-12">
                            <div class="p-3 rounded" style="background: var(--pos-danger-soft); border: 1px solid var(--pos-danger);">
                                <label class="form-label fw-semibold small mb-2" style="color: var(--pos-danger);">Contraseña de autorización</label>
                                <input type="password" name="password" class="form-control mb-2" style="border-color: var(--pos-danger);" required placeholder="Contraseña actual" autocomplete="new-password">
                                <input type="password" name="password_retry" class="form-control" style="border-color: var(--pos-danger);" required placeholder="Repetir contraseña" autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-editorial-neutral px-3 py-2" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-editorial-primary px-4 py-2" id="btn-submit-ingreso">Procesar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Seguridad para baja de lotes -->
<div class="modal fade" id="modalSeguridadLote" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial mb-0">Autorizar acción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <div id="seg-error" class="alert alert-danger d-none py-2 small fw-medium text-center"></div>
                <p id="seg-msg" class="small mb-3" style="color: var(--pos-text-muted);"></p>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Contraseña de administrador</label>
                    <input type="password" id="seg-pass" class="form-control mb-2" style="border-color: var(--pos-danger);" required autocomplete="new-password" placeholder="Contraseña actual">
                    <input type="password" id="seg-pass-retry" class="form-control" style="border-color: var(--pos-danger);" required autocomplete="new-password" placeholder="Repetir contraseña">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Motivo o descripción</label>
                    <textarea id="seg-motivo" class="form-control" style="border-color: var(--pos-border-strong);" rows="3" placeholder="Explicar brevemente el ajuste..."></textarea>
                </div>
                <input type="hidden" id="seg-id">
                <input type="hidden" id="seg-estado">
                <div class="d-grid mt-3">
                    <button type="button" class="btn btn-editorial-danger py-2" id="btn-confirm-seg" onclick="window.confirmarAccionSegura()">Procesar cambios</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DE CONFIRMACIÓN DE ESTADO -->
<div class="modal fade" id="modalToggleConfirmacion" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-4 text-center">
                <div class="mb-3" id="modal-confirm-icon-container"></div>
                <h4 class="font-editorial mb-2" style="color: var(--pos-text);" id="modal-confirm-title"></h4>
                <p class="small mb-4" style="color: var(--pos-text-muted);" id="modal-confirm-message"></p>

                <div class="d-flex gap-2 justify-content-center">
                    <button class="btn btn-sm btn-editorial-neutral px-4 py-2" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-sm px-4 py-2" id="modal-confirm-accept-btn">Aceptar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$urlLoteStatus = Url::to(['producto/ajax-cambiar-estado-lote']);
$urlIngreso = Url::to(['producto/ajax-ingreso']);
$urlToggleActivo = Url::to(['producto/toggle-activo', 'id' => '__ID__']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$js = <<<JS
// Manejador del modal de desactivar/activar producto
const UrlToggleActivo = '$urlToggleActivo';
const YiiCsrfParam = '$csrfParam';
const YiiCsrfToken = '$csrfToken';

$(document).on('click', '.btn-toggle-activo', function(e) {
    e.preventDefault();
    let id = $(this).data('id');
    let action = $(this).data('action');

    let title = action === 'desactivar' ? 'Desactivar producto' : 'Activar producto';
    let question = action === 'desactivar'
        ? '¿Desactivar este producto?'
        : '¿Activar este producto?';
    let detail = action === 'desactivar'
        ? 'Dejará de aparecer en ventas e inventarios.'
        : 'Volverá a estar disponible en ventas e inventarios.';

    let iconHtml = '';
    let btnClass = action === 'desactivar' ? 'btn-editorial-danger' : 'btn-editorial-success';

    let messageHtml = question + '<br><span class="d-block mt-2" style="font-size: 0.85rem;">' + detail + '</span>';

    $('#modal-confirm-title').text(title);
    $('#modal-confirm-message').html(messageHtml);
    $('#modal-confirm-icon-container').html(iconHtml);

    let confirmBtn = $('#modal-confirm-accept-btn');
    confirmBtn.removeClass().addClass('btn btn-sm px-4 py-2 ' + btnClass);

    confirmBtn.off('click').on('click', function() {
        $('#modalToggleConfirmacion').modal('hide');
        let form = $('<form>', {
            action: UrlToggleActivo.replace('__ID__', id),
            method: 'POST'
        });
        form.append($('<input>', {
            type: 'hidden',
            name: YiiCsrfParam,
            value: YiiCsrfToken
        }));
        $('body').append(form);
        form.submit();
    });

    let myModal = new bootstrap.Modal(document.getElementById('modalToggleConfirmacion'));
    myModal.show();
});

window.procesarIngreso = function(form) {
    var btn = $('#btn-submit-ingreso');
    var p1 = $(form).find('input[name="password"]').val();
    var p2 = $(form).find('input[name="password_retry"]').val();
    var errorDiv = $('#error-ingreso');
    
    errorDiv.addClass('d-none');
    if (p1 !== p2) {
        errorDiv.text('Las contraseñas no coinciden.').removeClass('d-none');
        return;
    }

    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Procesando...');
    $.post('$urlIngreso', $(form).serialize())
        .done(function(res) {
            if (res.success) { $('#modalIngreso').modal('hide'); $.pjax.reload({container: '#pjax-producto-details'}); }
            else { errorDiv.text(res.message).removeClass('d-none'); btn.prop('disabled', false).text('Procesar cambios'); }
        });
};

window.requestLoteAction = function(id, estado, msg) {
    $('#seg-id').val(id); $('#seg-estado').val(estado);
    $('#seg-msg').text(msg); 
    $('#seg-pass, #seg-pass-retry, #seg-motivo').val('');
    $('#seg-error').addClass('d-none');
    $('#modalSeguridadLote').modal('show');
    setTimeout(() => $('#seg-pass').focus(), 500);
}

window.confirmarAccionSegura = function() {
    const id = $('#seg-id').val(); const est = $('#seg-estado').val();
    const p1 = $('#seg-pass').val(); const p2 = $('#seg-pass-retry').val();
    const mot = $('#seg-motivo').val();
    const btn = $('#btn-confirm-seg');
    const err = $('#seg-error');
    
    err.addClass('d-none');
    if (!p1 || !p2) { err.text('Debe completar ambos campos de contraseña').removeClass('d-none'); return; }
    if (p1 !== p2) { err.text('Las contraseñas no coinciden').removeClass('d-none'); return; }
    
    btn.prop('disabled', true).text('Procesando...');
    $.post('$urlLoteStatus', { lote_id: id, nuevo_estado: est, password: p1, motivo: mot })
        .done(function(res) {
            if (res.success) { $('#modalSeguridadLote').modal('hide'); $.pjax.reload({container: '#pjax-producto-details'}); }
            else { err.text(res.message).removeClass('d-none'); btn.prop('disabled', false).text('Procesar cambios'); }
        });
}

// Validación de fechas
$(document).on('change', '#lotes-desde, #lotes-hasta, #kardex-desde, #kardex-hasta', function() {
    var form = $(this).closest('form');
    var ini = form.find('input[name="desde"]').val();
    var fin = form.find('input[name="hasta"]').val();
    var btn = form.find('button[type="submit"]');
    if (ini && fin && ini > fin) { btn.prop('disabled', true).addClass('opacity-50'); }
    else { btn.prop('disabled', false).removeClass('opacity-50'); }
});

// Persistencia de pestañas
$(document).ready(function() {
    var activeTab = localStorage.getItem('lastActiveTab');
    if (activeTab) { var el = document.querySelector('#' + activeTab); if (el) { new bootstrap.Tab(el).show(); } }
    $(document).on('click', 'button[data-bs-toggle="tab"]', function() { localStorage.setItem('lastActiveTab', this.id); });
});

$(document).on('pjax:end', function() {
    var activeTab = localStorage.getItem('lastActiveTab');
    if (activeTab) { var el = document.querySelector('#' + activeTab); if (el) { new bootstrap.Tab(el).show(); } }
});
JS;
$this->registerJs($js);
?>
