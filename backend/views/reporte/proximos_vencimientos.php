<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use backend\components\AppBackButton;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Lotes próximos a vencer (90 días)';
$this->params['breadcrumbs'][] = ['label' => 'Reportes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="reporte-vencimientos" style="max-width: 1200px; margin: 0 auto; padding: 4px 4px 20px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-3 mb-1">
                <?= AppBackButton::widget(['url' => Yii::$app->session->get('proximos_vencimientos_return_url', ['/site/dashboard'])]) ?>
                <h1 class="font-editorial mb-0" style="font-size: 1.65rem; color: var(--pos-text);">Lotes próximos a vencer</h1>
            </div>
            <p class="small mb-0" style="color: var(--pos-text-muted);">Lotes con existencias que caducan en los próximos 90 días (logística FEFO).</p>
        </div>
        <?php if ($dataProvider->getTotalCount() > 0): ?>
            <?= Html::a('<i class="fas fa-file-excel me-1"></i> Excel', ['proximos-vencimientos', 'export' => 'excel'], ['class' => 'btn btn-sm btn-editorial-success px-3 py-2']) ?>
        <?php endif; ?>
    </div>

    <p class="small mb-3" style="color: var(--pos-text-muted);">
        Se muestran 50 lotes por página. El archivo Excel incluye el listado completo del inventario.
    </p>

    <div class="editorial-card overflow-hidden">
        <div class="card-body p-0">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'summary' => '<div class="px-3 py-2 small mb-0" style="background: var(--pos-surface-low); border-bottom: 1px solid var(--pos-border); color: var(--pos-text-muted);">Mostrando <b>{begin}-{end}</b> de <b>{totalCount}</b> registrados.</div>',
                'layout' => "<div class='table-responsive'>{items}</div><div class='p-3 d-flex justify-content-end' style='background: var(--pos-surface-low); border-top: 1px solid var(--pos-border);'>{pager}</div>",
                'tableOptions' => ['class' => 'table editorial-table mb-0 align-middle'],
                'pager' => [
                    'options' => ['class' => 'pagination pagination-sm m-0'],
                    'linkContainerOptions' => ['class' => 'page-item mx-1'],
                    'linkOptions' => ['class' => 'page-link'],
                    'prevPageLabel' => '<i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i>',
                    'nextPageLabel' => '<i class="fas fa-chevron-right" style="font-size: 0.7rem;"></i>',
                    'firstPageLabel' => '<i class="fas fa-angle-double-left" style="font-size: 0.7rem;"></i>',
                    'lastPageLabel' => '<i class="fas fa-angle-double-right" style="font-size: 0.7rem;"></i>',
                    'disabledPageCssClass' => 'disabled opacity-50',
                    'activePageCssClass' => 'active fw-bold',
                    'maxButtonCount' => 10,
                ],
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn',
                        'headerOptions' => ['class' => 'text-center', 'style' => 'width: 50px;'],
                        'contentOptions' => ['class' => 'text-center font-tabular small', 'style' => 'color: var(--pos-text-muted);'],
                    ],
                    [
                        'attribute' => 'codigo_lote',
                        'label' => 'Código de lote',
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start font-tabular small'],
                        'value' => function($model) {
                            return 'L-' . $model->codigo_lote;
                        }
                    ],
                    [
                        'attribute' => 'producto_id',
                        'label' => 'Producto y marca',
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start'],
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<div>
                                <div class="fw-medium">' . ($model->producto ? Html::encode($model->producto->nombre) : 'Sin producto') . '</div>
                                <div class="small" style="color: var(--pos-text-muted);">' . ($model->producto && $model->producto->marca ? Html::encode($model->producto->marca->nombre) : 'Sin marca') . '</div>
                            </div>';
                        }
                    ],
                    [
                        'attribute' => 'fecha_vencimiento',
                        'label' => 'Vencimiento',
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start'],
                        'format' => 'raw',
                        'value' => function($model) {
                            $dias = (strtotime($model->fecha_vencimiento) - strtotime(date('Y-m-d'))) / 86400;
                            $pillClass = $dias <= 30 ? 'editorial-pill-danger' : ($dias <= 60 ? 'editorial-pill-warning' : 'editorial-pill-neutral');
                            return '<div>
                                <span class="editorial-pill font-tabular ' . $pillClass . '">' . date('d/m/Y', strtotime($model->fecha_vencimiento)) . '</span>
                                <div class="small mt-1" style="color: var(--pos-text-muted);">' . round($dias) . ' días restantes</div>
                            </div>';
                        }
                    ],
                    [
                        'attribute' => 'stock_actual',
                        'label' => 'Existencias',
                        'headerOptions' => ['class' => 'text-end'],
                        'contentOptions' => ['class' => 'text-end font-tabular'],
                        'value' => function($model) {
                            return $model->stock_actual . ' ' . ($model->producto && $model->producto->unidad ? $model->producto->unidad->abreviatura : 'u');
                        }
                    ],
                    [
                        'label' => 'Acción',
                        'headerOptions' => ['class' => 'text-end', 'style' => 'width: 120px;'],
                        'contentOptions' => ['class' => 'text-end text-nowrap'],
                        'format' => 'raw',
                        'value' => function($model) {
                            return Html::a('<i class="fas fa-pencil-alt me-1"></i> Editar', ['/producto/update', 'id' => $model->producto_id], [
                                'class' => 'btn btn-sm btn-editorial-neutral',
                                'title' => 'Editar producto'
                            ]);
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>

<style>
    .reporte-vencimientos .pagination .page-link { border: 1px solid var(--pos-border); color: var(--pos-text-muted); background: var(--pos-surface); border-radius: var(--pos-radius-sm); }
    .reporte-vencimientos .pagination .active .page-link { background-color: var(--pos-primary); border-color: var(--pos-primary); color: var(--pos-on-primary) !important; }
    .reporte-vencimientos .pagination .page-link:hover { background-color: var(--pos-surface-med); color: var(--pos-text); }
</style>
