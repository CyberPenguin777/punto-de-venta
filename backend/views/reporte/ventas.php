<?php
$this->registerCss("
    .no-select { user-select: none; }
    .reporte-ventas-index { max-width: 1200px; margin: 0 auto; padding: 4px 4px 20px; }
    .table thead th { vertical-align: middle; }
    .date-error-msg { font-size: 0.75rem; color: var(--pos-danger); display: none; margin-top: 4px; font-weight: 500; }
    .is-invalid-date { border-color: var(--pos-danger) !important; }
    #resultados-producto-reporte { background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-md); box-shadow: 0 8px 24px rgba(0,0,0,0.08); }
");

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\ActiveForm;
use common\models\Usuario;
use common\models\Marca;
use yii\helpers\ArrayHelper;
use backend\components\AppBackButton;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $fechaInicio */
/** @var string $fechaFin */
/** @var int|null $usuarioId */
/** @var int|null $marcaId */

$this->title = 'Reporte de ventas';
$this->params['breadcrumbs'][] = ['label' => 'Reportes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$usuarios = ArrayHelper::map(Usuario::find()->all(), 'id', 'username');
$marcas = ArrayHelper::map(Marca::find()->all(), 'id', 'nombre');
?>

<div class="reporte-ventas-index no-select">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <?= AppBackButton::widget(['url' => ['index']]) ?>
            <h1 class="font-editorial mb-0" style="font-size: 1.65rem; color: var(--pos-text);"><?= Html::encode($this->title) ?></h1>
        </div>
        <div class="small font-tabular" style="color: var(--pos-text-muted);">
            <?= date('d/m/Y') ?>
        </div>
    </div>

    <div class="editorial-card p-3 p-md-4 mb-3 no-select">
        <?php $form = ActiveForm::begin([
            'id' => 'form-ventas-reporte',
            'method' => 'get',
            'action' => ['ventas'],
            'options' => ['class' => 'row g-3 align-items-end'],
        ]); ?>

        <div class="col-6 col-md-2">
            <?= Html::label('Fecha inicio', 'fecha_inicio', ['class' => 'form-label small fw-medium']) ?>
            <?= Html::input('date', 'fecha_inicio', $fechaInicio, ['class' => 'form-control form-control-sm date-filter', 'id' => 'fecha_inicio', 'max' => date('Y-m-d'), 'style' => 'border-color: var(--pos-border-strong);']) ?>
            <div id="error-fecha-inicio" class="date-error-msg">Debe ser menor a la final</div>
        </div>
        <div class="col-6 col-md-2">
            <?= Html::label('Fecha fin', 'fecha_fin', ['class' => 'form-label small fw-medium']) ?>
            <?= Html::input('date', 'fecha_fin', $fechaFin, ['class' => 'form-control form-control-sm date-filter', 'id' => 'fecha_fin', 'max' => date('Y-m-d'), 'style' => 'border-color: var(--pos-border-strong);']) ?>
            <div id="error-fecha-fin" class="date-error-msg">Debe ser mayor a la inicial</div>
        </div>
        <div class="col-12 col-md-3 position-relative">
            <?= Html::label('Producto', 'nombre_producto', ['class' => 'form-label small fw-medium']) ?>
            <?= Html::textInput('nombre_producto', $nombreProducto, [
                'id' => 'busqueda-producto-reporte',
                'class' => 'form-control form-control-sm',
                'style' => 'border-color: var(--pos-border-strong);',
                'placeholder' => 'Buscar por nombre...',
                'autocomplete' => 'off'
            ]) ?>
            <div id="resultados-producto-reporte" class="list-group position-absolute w-100" style="z-index: 1050; display: none; top: 100%; max-height: 250px; overflow-y: auto;"></div>
        </div>
        <div class="col-6 col-md-2">
            <?= Html::label('Vendedor', 'usuario_id', ['class' => 'form-label small fw-medium']) ?>
            <?= Html::dropDownList('usuario_id', $usuarioId, $usuarios, ['prompt' => 'Todos', 'class' => 'form-select form-select-sm', 'style' => 'border-color: var(--pos-border-strong);']) ?>
        </div>
        <div class="col-6 col-md-2">
            <?= Html::label('Marca', 'marca_id', ['class' => 'form-label small fw-medium']) ?>
            <?= Html::dropDownList('marca_id', $marcaId, $marcas, ['prompt' => 'Todas', 'class' => 'form-select form-select-sm', 'style' => 'border-color: var(--pos-border-strong);']) ?>
        </div>
        <div class="col-12 col-md-1 d-flex gap-1 justify-content-md-end">
            <?= Html::submitButton('<i class="fas fa-search"></i>', ['class' => 'btn btn-sm btn-editorial-primary w-100', 'title' => 'Filtrar']) ?>
            <?php if ($nombreProducto || $usuarioId || $marcaId): ?>
                <a href="<?= \yii\helpers\Url::to(['ventas']) ?>" class="btn btn-sm btn-editorial-neutral" title="Limpiar filtros"><i class="fas fa-undo"></i></a>
            <?php endif; ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>

    <?php \yii\widgets\Pjax::begin(['id' => 'ventas-pjax', 'timeout' => 5000]); ?>

    <?php if ($dataProvider->getTotalCount() > 0): ?>
        <div class="d-flex justify-content-end mb-3">
             <?= Html::submitButton('<i class="fas fa-file-excel me-1"></i> Descargar Excel', [
                 'form' => 'form-ventas-reporte',
                 'class' => 'btn btn-sm btn-editorial-success px-3',
                 'name' => 'export',
                 'value' => 'excel',
                 'data-pjax' => '0'
             ]) ?>
        </div>
    <?php endif; ?>
    <div class="editorial-card overflow-hidden">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "<div class='px-3 py-2 small' style='background: var(--pos-surface-low); border-bottom: 1px solid var(--pos-border); color: var(--pos-text-muted);'>{summary}</div><div class='table-responsive'>{items}</div><div class='p-3 d-flex justify-content-end' style='background: var(--pos-surface-low); border-top: 1px solid var(--pos-border);'>{pager}</div>",
            'tableOptions' => ['class' => 'table editorial-table align-middle mb-0'],
            'emptyText' => '<div class="py-5" style="color: var(--pos-text-muted);">No se encontraron resultados para los filtros aplicados.</div>',
            'emptyTextOptions' => ['class' => 'text-center'],
            'columns' => [
                [
                    'class' => 'yii\grid\SerialColumn',
                    'contentOptions' => ['class' => 'text-center font-tabular small', 'style' => 'color: var(--pos-text-muted);'],
                    'headerOptions' => ['class' => 'text-center', 'style' => 'width: 50px;']
                ],
                [
                    'attribute' => 'numero_ticket',
                    'label' => 'Ticket',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-start'],
                    'headerOptions' => ['class' => 'text-start'],
                    'value' => function ($data) {
                        return '<span class="editorial-pill editorial-pill-neutral font-tabular">' . Html::encode($data['numero_ticket']) . '</span>';
                    }
                ],
                [
                    'attribute' => 'fecha',
                    'format' => ['date', 'php:d/m/Y H:i'],
                    'label' => 'Fecha de venta',
                    'contentOptions' => ['class' => 'text-start font-tabular text-nowrap'],
                    'headerOptions' => ['class' => 'text-start'],
                ],
                [
                    'attribute' => 'vendedor',
                    'label' => 'Vendedor',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-start'],
                    'headerOptions' => ['class' => 'text-start'],
                    'value' => function ($data) {
                        $vendedor = trim(($data['vendedor_nombres'] ?? '') . ' ' . ($data['vendedor_paterno'] ?? '') . ' ' . ($data['vendedor_materno'] ?? ''));
                        return Html::encode($vendedor);
                    }
                ],
                [
                    'attribute' => 'marca',
                    'label' => 'Marca',
                    'contentOptions' => ['class' => 'text-start'],
                    'headerOptions' => ['class' => 'text-start'],
                ],
                [
                    'attribute' => 'producto',
                    'label' => 'Producto',
                    'contentOptions' => ['class' => 'text-start fw-medium'],
                    'headerOptions' => ['class' => 'text-start'],
                ],
                [
                    'attribute' => 'cantidad',
                    'label' => 'Cant.',
                    'contentOptions' => ['class' => 'text-end font-tabular'],
                    'headerOptions' => ['class' => 'text-end']
                ],
                [
                    'attribute' => 'total_linea',
                    'label' => 'Total',
                    'format' => ['currency'],
                    'contentOptions' => ['class' => 'text-end font-tabular fw-semibold', 'style' => 'color: var(--pos-success);'],
                    'headerOptions' => ['class' => 'text-end']
                ],
            ],
        ]); ?>
    </div>
    <?php \yii\widgets\Pjax::end(); ?>
</div>

<?php
$js = <<<'JS'
    var searchTimeout;

    // Detectar si el usuario hizo clic en descargar Excel
    $(document).on('click', 'button[name="export"]', function(e) {
        e.preventDefault();
        var form = $('#form-ventas-reporte');
        var actionUrl = form.attr('action') || 'index.php?r=reporte/ventas';
        var basePath = actionUrl.split('?')[0];
        var url = basePath + '?' + form.serialize() + '&export=excel';
        descargarConSavePicker(url, 'Reporte_Ventas_' + new Date().toISOString().slice(0,10).replace(/-/g, '') + '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    });

    // Autocompletado mientras se escribe
    $(document).on('keyup', '#busqueda-producto-reporte', function() {
        var query = $(this).val();
        if (query.length < 2) {
            $('#resultados-producto-reporte').hide();
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                if (validarFechas()) {
                    $('#form-ventas-reporte').trigger('submit');
                }
            }, 500);
            return;
        }

        $.get('index.php?r=compra/buscar-producto', {q: query}, function(data) {
            var escapeHtml = function(str) {
                return String(str ?? '').replace(/[&<>"']/g, function(ch) {
                    return ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'})[ch];
                });
            };
            var html = '';
            if (data.length > 0) {
                data.forEach(p => {
                    var safeNombre = escapeHtml(p.nombre);
                    var displayMarca = p.marca_nombre ? ' <span class="small" style="color: var(--pos-text-muted);"> - ' + escapeHtml(p.marca_nombre) + '</span>' : '';
                    html += '<button type="button" class="list-group-item list-group-item-action item-prod-res py-2" data-nombre="' + safeNombre + '">' +
                                '<small class="fw-medium">' + safeNombre + '</small>' + displayMarca +
                             '</button>';
                });
                $('#resultados-producto-reporte').html(html).show();
            } else {
                $('#resultados-producto-reporte').hide();
            }
        });

        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            if (validarFechas()) {
                $('#form-ventas-reporte').trigger('submit');
            }
        }, 600);
    });

    $(document).on('click', '.item-prod-res', function() {
        var nombre = $(this).data('nombre');
        $('#busqueda-producto-reporte').val(nombre);
        $('#resultados-producto-reporte').hide();
        if (validarFechas()) {
            $('#form-ventas-reporte').trigger('submit');
        }
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#busqueda-producto-reporte, #resultados-producto-reporte').length) {
            $('#resultados-producto-reporte').hide();
        }
    });

    $(document).on('submit', '#form-ventas-reporte', function(e) {
        e.preventDefault();
        $.pjax.reload({
            container: '#ventas-pjax',
            url: $(this).attr('action'),
            data: $(this).serialize(),
            push: false,
            replace: false,
            scrollTo: false,
            timeout: 5000
        });
    });

    $(document).on('change', '#fecha_inicio', function() {
        var inicio = $(this).val();
        var fin = $('#fecha_fin').val();
        if (inicio && !fin) {
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            const localToday = `${yyyy}-${mm}-${dd}`;
            $('#fecha_fin').val(localToday);
        }
        if (validarFechas()) {
            $('#form-ventas-reporte').trigger('submit');
        }
    });

    $(document).on('change', '#fecha_fin', function() {
        if (validarFechas()) {
            $('#form-ventas-reporte').trigger('submit');
        }
    });

    function validarFechas() {
        var inicio = $('#fecha_inicio').val();
        var fin = $('#fecha_fin').val();
        var $elInicio = $('#fecha_inicio');
        var $elFin = $('#fecha_fin');
        var $msgInicio = $('#error-fecha-inicio');
        var $msgFin = $('#error-fecha-fin');

        if (inicio && fin && inicio > fin) {
            $elInicio.addClass('is-invalid-date');
            $elFin.addClass('is-invalid-date');
            $msgInicio.fadeIn();
            $msgFin.fadeIn();
            $('#ventas-pjax').fadeTo(200, 0.5); // Atenuar tabla
            return false;
        } else {
            $elInicio.removeClass('is-invalid-date');
            $elFin.removeClass('is-invalid-date');
            $msgInicio.fadeOut();
            $msgFin.fadeOut();
            $('#ventas-pjax').fadeTo(200, 1);
            return true;
        }
    }

    $(document).on('change', '#form-ventas-reporte select', function() {
        if (validarFechas()) {
            $('#form-ventas-reporte').trigger('submit');
        }
    });

    $(document).on('pjax:end', '#ventas-pjax', function() {
        if ($('#busqueda-producto-reporte').is(':focus')) {
            var input = $('#busqueda-producto-reporte');
            var val = input.val();
            input.focus().val('').val(val);
        }
        validarFechas(); // Re-validar visualmente tras cada carga
    });
JS;
$this->registerJs($js);
?>
