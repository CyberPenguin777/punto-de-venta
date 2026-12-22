<?php
$this->registerCss("
    .no-select { user-select: none; }
    .reporte-utilidades-index { max-width: 1200px; margin: 0 auto; padding: 4px 4px 20px; }
    .table thead th { vertical-align: middle; }
    .date-error-msg { font-size: 0.75rem; color: var(--pos-danger); display: none; margin-top: 4px; font-weight: 500; }
    .is-invalid-date { border-color: var(--pos-danger) !important; }
    .reporte-utilidades-index .pagination .page-link { border: 1px solid var(--pos-border); color: var(--pos-text-muted); background: var(--pos-surface); border-radius: var(--pos-radius-sm); }
    .reporte-utilidades-index .pagination .active .page-link { background: var(--pos-primary); border-color: var(--pos-primary); color: var(--pos-on-primary) !important; }
    .reporte-utilidades-index .pagination .page-link:hover { background: var(--pos-surface-med); color: var(--pos-text); }
");

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\ActiveForm;
use backend\components\AppBackButton;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $fechaInicio */
/** @var string $fechaFin */
/** @var float $totalUnidades */
/** @var float $totalUtilidad */

$this->title = 'Reporte de utilidades';
$this->params['breadcrumbs'][] = ['label' => 'Reportes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

?>

<div class="reporte-utilidades-index no-select">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <?= AppBackButton::widget(['url' => ['index']]) ?>
            <h1 class="font-editorial mb-0" style="font-size: 1.65rem; color: var(--pos-text);"><?= Html::encode($this->title) ?></h1>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-8">
            <div class="editorial-card p-3 p-md-4 h-100 no-select">
                <?php $form = ActiveForm::begin([
                    'method' => 'get',
                    'action' => ['utilidades'],
                    'options' => ['class' => 'row g-3 align-items-end'],
                ]); ?>

                <div class="col-6 col-md-4">
                    <?= Html::label('Desde', 'fecha_inicio', ['class' => 'form-label small fw-medium']) ?>
                    <?= Html::input('date', 'fecha_inicio', $fechaInicio, [
                        'class' => 'form-control form-control-sm',
                        'id' => 'fecha_inicio',
                        'required' => true,
                        'max' => date('Y-m-d'),
                        'style' => 'border-color: var(--pos-border-strong);'
                    ]) ?>
                    <div id="error-fecha-inicio" class="date-error-msg">Debe ser menor a la final</div>
                </div>
                <div class="col-6 col-md-4">
                    <?= Html::label('Hasta', 'fecha_fin', ['class' => 'form-label small fw-medium']) ?>
                    <?= Html::input('date', 'fecha_fin', $fechaFin, [
                        'class' => 'form-control form-control-sm',
                        'id' => 'fecha_fin',
                        'required' => true,
                        'max' => date('Y-m-d'),
                        'style' => 'border-color: var(--pos-border-strong);'
                    ]) ?>
                    <div id="error-fecha-fin" class="date-error-msg">Debe ser mayor a la inicial</div>
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <?= Html::submitButton('Procesar', [
                        'id' => 'btn-procesar',
                        'class' => 'btn btn-sm btn-editorial-primary flex-grow-1 text-nowrap',
                    ]) ?>
                    <?php if ($dataProvider->getTotalCount() > 0): ?>
                        <?= Html::submitButton('<i class="fas fa-file-excel me-1"></i> Excel', [
                            'id' => 'btn-excel',
                            'class' => 'btn btn-sm btn-editorial-success text-nowrap',
                            'name' => 'export',
                            'value' => 'excel',
                        ]) ?>
                    <?php endif; ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>

        <div class="col-md-4">
            <div class="editorial-card p-3 p-md-4 h-100 d-flex flex-column justify-content-center" style="background: var(--pos-surface-low);">
                <span class="small mb-1" style="color: var(--pos-text-muted);">Utilidad bruta (periodo)</span>
                <div class="font-tabular fw-semibold" style="font-size: 1.75rem; color: var(--pos-success);">$<?= number_format($totalUtilidad, 2) ?></div>
            </div>
        </div>
    </div>

    <p class="small mb-3" style="color: var(--pos-text-muted);">
        Se muestran 50 productos por página. El archivo Excel incluye el listado completo del periodo.
    </p>

    <div id="utilidades-container" class="editorial-card overflow-hidden">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'summary' => '<div class="px-3 py-2 small mb-0" style="background: var(--pos-surface-low); border-bottom: 1px solid var(--pos-border); color: var(--pos-text-muted);">Mostrando <b>{begin}-{end}</b> de <b>{totalCount}</b> elementos.</div>',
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
            'emptyText' => '<div class="py-5" style="color: var(--pos-text-muted);">No se encontraron resultados para los filtros aplicados.</div>',
            'emptyTextOptions' => ['class' => 'text-center'],

            'columns' => [
                [
                    'class' => 'yii\grid\SerialColumn',
                    'contentOptions' => ['class' => 'text-center font-tabular small', 'style' => 'color: var(--pos-text-muted);'],
                    'headerOptions' => ['class' => 'text-center', 'style' => 'width: 50px;']
                ],
                [
                    'attribute' => 'codigo_barras',
                    'label' => 'Código de barras',
                    'contentOptions' => ['class' => 'text-start font-tabular small', 'style' => 'color: var(--pos-text-muted);'],
                    'headerOptions' => ['class' => 'text-start']
                ],
                [
                    'attribute' => 'producto',
                    'label' => 'Producto',
                    'contentOptions' => ['class' => 'text-start fw-medium'],
                    'headerOptions' => ['class' => 'text-start']
                ],
                [
                    'attribute' => 'unidades_vendidas',
                    'label' => 'Cant. vendida',
                    'contentOptions' => ['class' => 'text-end font-tabular fw-medium'],
                    'headerOptions' => ['class' => 'text-end']
                ],
                [
                    'attribute' => 'costo_promedio',
                    'label' => 'Costo est.',
                    'format' => ['currency'],
                    'contentOptions' => ['class' => 'text-end font-tabular', 'style' => 'color: var(--pos-text-muted);'],
                    'headerOptions' => ['class' => 'text-end']
                ],
                [
                    'attribute' => 'precio_venta_promedio',
                    'label' => 'Precio prom.',
                    'format' => ['currency'],
                    'contentOptions' => ['class' => 'text-end font-tabular'],
                    'headerOptions' => ['class' => 'text-end']
                ],
                [
                    'attribute' => 'utilidad_neta',
                    'label' => 'Utilidad neta',
                    'format' => ['currency'],
                    'contentOptions' => ['class' => 'text-end font-tabular fw-semibold', 'style' => 'color: var(--pos-success);'],
                    'headerOptions' => ['class' => 'text-end']
                ],
            ],
        ]); ?>
    </div>
</div>
<?php
$js = <<<'JS'
    $(document).on('change', '#fecha_inicio, #fecha_fin', function() {
        validarFechas();
    });

    function validarFechas() {
        var inicio = $('#fecha_inicio').val();
        var fin = $('#fecha_fin').val();
        var $elInicio = $('#fecha_inicio');
        var $elFin = $('#fecha_fin');
        var $msgInicio = $('#error-fecha-inicio');
        var $msgFin = $('#error-fecha-fin');
        var $btnProcesar = $('#btn-procesar');
        var $btnExcel = $('#btn-excel');
        var $container = $('#utilidades-container');

        if (inicio && fin && inicio > fin) {
            $elInicio.addClass('is-invalid-date');
            $elFin.addClass('is-invalid-date');
            $msgInicio.fadeIn();
            $msgFin.fadeIn();
            $btnProcesar.prop('disabled', true).addClass('opacity-50');
            $btnExcel.prop('disabled', true).addClass('opacity-50');
            $container.css('opacity', '0.3').css('pointer-events', 'none');
        } else {
            $elInicio.removeClass('is-invalid-date');
            $elFin.removeClass('is-invalid-date');
            $msgInicio.fadeOut();
            $msgFin.fadeOut();
            $btnProcesar.prop('disabled', false).removeClass('opacity-50');
            $btnExcel.prop('disabled', false).removeClass('opacity-50');
            $container.css('opacity', '1').css('pointer-events', 'auto');
        }
    }
    validarFechas();

    // Interceptar clic de descargar Excel con Save File Picker
    $(document).on('click', '#btn-excel', function(e) {
        e.preventDefault();
        var form = $('#fecha_inicio').closest('form');
        var actionUrl = form.attr('action') || 'index.php?r=reporte/utilidades';
        var basePath = actionUrl.split('?')[0];
        var url = basePath + '?' + form.serialize() + '&export=excel';
        descargarConSavePicker(url, 'Reporte_Utilidades_' + new Date().toISOString().slice(0,10).replace(/-/g, '') + '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    });
JS;
$this->registerJs($js);
?>
