<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Arqueos';
?>
<style>
    body { user-select: none; }
    .caja-index {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 20px;
    }
    .caja-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.25rem;
    }
    .caja-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0;
        letter-spacing: -0.01em;
    }
    .caja-toolbar {
        padding: 14px 18px;
        margin-bottom: 1.25rem;
    }
    .caja-note {
        font-size: 0.82rem;
        color: var(--pos-text-muted);
    }
</style>
<div class="caja-index">
    <?php
    $tieneCajaAbierta = \common\models\SesionCaja::find()
        ->where(['usuario_id' => \common\models\Usuario::getLoggedId(), 'estado' => 'ABIERTA'])
        ->exists();
    ?>

    <div class="caja-header">
        <h1 class="font-editorial">Arqueos de caja</h1>
        <?php if (!$tieneCajaAbierta): ?>
            <?= Html::a('<i class="fas fa-plus me-1"></i> Apertura de caja', ['abrir'], ['class' => 'btn btn-sm btn-editorial-primary px-3 py-2']) ?>
        <?php endif; ?>
    </div>

    <div class="editorial-card caja-toolbar">
        <form method="get" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <input type="hidden" name="r" value="caja/index">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="width: auto; min-width: 185px;">
                    <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Desde</span>
                    <input type="date" name="desde" class="form-control" style="border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text);" value="<?= Html::encode($desde ?? '') ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="input-group input-group-sm" style="width: auto; min-width: 185px;">
                    <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Hasta</span>
                    <input type="date" name="hasta" class="form-control" style="border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text);" value="<?= Html::encode($hasta ?? '') ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <button type="submit" class="btn btn-sm btn-editorial-primary px-3">
                    <i class="fas fa-filter me-1"></i> Filtrar
                </button>
                <?php if (!empty($desde) || !empty($hasta)): ?>
                    <a href="<?= \yii\helpers\Url::to(['index']) ?>" class="btn btn-sm btn-editorial-neutral px-2" title="Limpiar">
                        <i class="fas fa-times me-1"></i> Limpiar
                    </a>
                <?php endif; ?>
            </div>
            <?php if (empty($desde) && empty($hasta)): ?>
                <span class="caja-note">Mostrando los últimos 10 arqueos</span>
            <?php endif; ?>
        </form>
    </div>

    <div class="editorial-card overflow-hidden">
        <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'summary' => false,
                'tableOptions' => ['class' => 'table editorial-table align-middle mb-0'],
                'columns' => [
                    [
                        'attribute' => 'usuario_id',
                        'label' => 'Cajero',
                        'enableSorting' => false,
                        'value' => function($model) { return $model->usuario->nombre_completo ?? 'Sin asignar'; },
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start fw-medium'],
                    ],
                    [
                        'attribute' => 'fecha_apertura',
                        'label' => 'Fecha de apertura',
                        'enableSorting' => false,
                        'format' => ['datetime', 'php:d/m/Y H:i'],
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start font-tabular'],
                    ],
                    [
                        'attribute' => 'monto_apertura',
                        'label' => 'Monto de apertura',
                        'enableSorting' => false,
                        'value' => function($model) { return '$' . number_format($model->monto_apertura, 2); },
                        'headerOptions' => ['class' => 'text-end'],
                        'contentOptions' => ['class' => 'text-end font-tabular fw-semibold'],
                    ],
                    [
                        'attribute' => 'monto_esperado_efectivo',
                        'label' => 'Efectivo en caja',
                        'enableSorting' => false,
                        'value' => function($model) { return '$' . number_format($model->monto_esperado_efectivo, 2); },
                        'headerOptions' => ['class' => 'text-end'],
                        'contentOptions' => ['class' => 'text-end font-tabular fw-semibold'],
                    ],
                    [
                        'attribute' => 'estado',
                        'label' => 'Estado',
                        'enableSorting' => false,
                        'format' => 'raw',
                        'value' => function($model) {
                            $isOpen = $model->estado === 'ABIERTA';
                            $pillClass = $isOpen ? 'editorial-pill-success' : 'editorial-pill-neutral';
                            $label = ucfirst(strtolower($model->estado));
                            return Html::tag('span', Html::encode($label), ['class' => 'editorial-pill ' . $pillClass]);
                        },
                        'headerOptions' => ['class' => 'text-center', 'style' => 'width: 110px;'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'template' => '{view} {pdf} {cerrar}',
                        'header' => 'Acciones',
                        'headerOptions' => ['class' => 'text-end', 'style' => 'min-width: 240px;'],
                        'contentOptions' => ['class' => 'text-end text-nowrap'],
                        'buttons' => [
                            'view' => function($url) {
                                return Html::a('<i class="fas fa-eye me-1"></i> Ver', $url, [
                                    'class' => 'btn btn-sm btn-editorial-neutral me-1',
                                    'title' => 'Ver detalles'
                                ]);
                            },
                            'pdf' => function($url, $model) {
                                return Html::a('<i class="fas fa-file-pdf me-1"></i> PDF', ['generar-pdf', 'id' => $model->id], [
                                    'class' => 'btn btn-sm btn-editorial-neutral trigger-save-picker',
                                    'title' => 'Descargar arqueo PDF',
                                    'data-pjax' => '0',
                                    'data-mime' => 'application/pdf',
                                    'data-name' => 'Arqueo_Turno_' . $model->id . '.pdf'
                                ]);
                            },
                            'cerrar' => function($url, $model) {
                                if ($model->estado === 'ABIERTA') {
                                    return Html::a('<i class="fas fa-lock me-1"></i> Cerrar caja', ['cerrar', 'id' => $model->id, 'from' => 'arqueos'], [
                                        'class' => 'btn btn-sm btn-editorial-danger ms-1'
                                    ]);
                                }
                                return '';
                            }
                        ]
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>
<?php
// La validación de fechas ahora es global y se encuentra en el layout principal (main.php)
?>
