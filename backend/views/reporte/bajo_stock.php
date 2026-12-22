<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use backend\components\AppBackButton;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Reposición urgente (stock crítico)';
$this->params['breadcrumbs'][] = ['label' => 'Reportes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="reporte-bajo-stock" style="max-width: 1200px; margin: 0 auto; padding: 4px 4px 20px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-3 mb-1">
                <?= AppBackButton::widget(['url' => Yii::$app->session->get('bajo_stock_return_url', ['/site/dashboard'])]) ?>
                <h1 class="font-editorial mb-0" style="font-size: 1.65rem; color: var(--pos-text);">Reposición urgente</h1>
            </div>
            <p class="small mb-0" style="color: var(--pos-text-muted);">Productos cuyo stock total es menor o igual al stock mínimo configurado.</p>
        </div>
        <?php if ($dataProvider->getTotalCount() > 0): ?>
            <?= Html::a('<i class="fas fa-file-excel me-1"></i> Excel', ['bajo-stock', 'export' => 'excel'], ['class' => 'btn btn-sm btn-editorial-success px-3 py-2']) ?>
        <?php endif; ?>
    </div>

    <p class="small mb-3" style="color: var(--pos-text-muted);">
        Se muestran 50 productos por página. El archivo Excel incluye el listado completo del inventario.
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
                        'attribute' => 'nombre',
                        'label' => 'Producto y marca',
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start'],
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<div>
                                <div class="fw-medium">' . Html::encode($model->nombre) . '</div>
                                <div class="small" style="color: var(--pos-text-muted);">' . ($model->marca ? Html::encode($model->marca->nombre) : 'Sin marca') . '</div>
                            </div>';
                        }
                    ],
                    [
                        'attribute' => 'codigo_barras',
                        'label' => 'Código de barras',
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start font-tabular small', 'style' => 'color: var(--pos-text-muted);'],
                    ],
                    [
                        'attribute' => 'stock_total',
                        'label' => 'Stock actual',
                        'headerOptions' => ['class' => 'text-end'],
                        'contentOptions' => ['class' => 'text-end'],
                        'format' => 'raw',
                        'value' => function($model) {
                            $pillClass = $model->stock_total <= 0 ? 'editorial-pill-danger' : 'editorial-pill-warning';
                            $unidad = $model->unidad ? Html::encode($model->unidad->abreviatura) : 'u';
                            return '<span class="editorial-pill font-tabular ' . $pillClass . '">' . $model->stock_total . ' ' . $unidad . '</span>';
                        }
                    ],
                    [
                        'attribute' => 'stock_minimo',
                        'label' => 'Stock mínimo',
                        'headerOptions' => ['class' => 'text-end'],
                        'contentOptions' => ['class' => 'text-end font-tabular'],
                        'value' => function($model) {
                            return $model->stock_minimo . ' ' . ($model->unidad ? $model->unidad->abreviatura : 'u');
                        }
                    ],
                    [
                        'label' => 'Diferencia',
                        'headerOptions' => ['class' => 'text-end'],
                        'contentOptions' => ['class' => 'text-end font-tabular fw-semibold', 'style' => 'color: var(--pos-danger);'],
                        'value' => function($model) {
                            return ($model->stock_total - $model->stock_minimo);
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>

<style>
    .reporte-bajo-stock .pagination .page-link { border: 1px solid var(--pos-border); color: var(--pos-text-muted); background: var(--pos-surface); border-radius: var(--pos-radius-sm); }
    .reporte-bajo-stock .pagination .active .page-link { background-color: var(--pos-primary); border-color: var(--pos-primary); color: var(--pos-on-primary) !important; }
    .reporte-bajo-stock .pagination .page-link:hover { background-color: var(--pos-surface-med); color: var(--pos-text); }
</style>
