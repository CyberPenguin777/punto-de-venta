<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;
use common\models\Categoria;
use common\models\Marca;
use common\models\UnidadMedida;
use common\models\Impuesto;
use yii\helpers\ArrayHelper;
use kartik\select2\Select2;

/** @var yii\web\View $this */
/** @var common\models\Producto $model */
/** @var yii\bootstrap5\ActiveForm $form */

\yii\bootstrap5\BootstrapPluginAsset::register($this);
$this->registerJsFile('@web/js/currency-input.js?v=' . filemtime(Yii::getAlias('@webroot/js/currency-input.js')), ['depends' => [\yii\web\JqueryAsset::class]]);
$impuestosJson = json_encode(ArrayHelper::map(Impuesto::find()->all(), 'id', 'porcentaje'));
$createAjaxUrlsJson = json_encode([
    'categoria' => \yii\helpers\Url::to(['categoria/create-ajax']),
    'marca' => \yii\helpers\Url::to(['marca/create-ajax']),
    'unidad-medida' => \yii\helpers\Url::to(['unidad-medida/create-ajax']),
]);
?>

    <?php $form = ActiveForm::begin([
        'id' => 'producto-form',
        'options' => [
            'enctype' => 'multipart/form-data',
            'class' => 'no-select producto-form'
        ]
    ]); ?>

    <div class="row justify-content-center">
        <div class="col-xl-11 col-12 px-0">
            <div class="row g-4 justify-content-center">

                <!-- SELECTOR DE MODO: ¿Producto o Servicio? -->
                <div class="col-12">
                    <div id="mode-selector" class="editorial-card p-3 d-flex flex-wrap align-items-center gap-3"
                         style="background: var(--pos-surface-low);">
                        <div class="flex-shrink-0">
                            <div id="mode-icon" class="rounded-circle d-flex align-items-center justify-content-center"
                                 style="width: 44px; height: 44px; background: var(--pos-primary); color: var(--pos-on-primary); transition: background 0.2s;">
                                <i id="mode-icon-i" class="fas fa-box"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold" id="mode-label" style="font-size: 0.98rem; color: var(--pos-text);">Producto de inventario</div>
                            <div class="small" style="color: var(--pos-text-muted);" id="mode-desc">Requiere códigos, stock, precio de compra y lotes.</div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <label class="small fw-medium mb-0" style="color: var(--pos-text);" for="producto-es_servicio">¿Es un servicio?</label>
                            <div class="form-switch p-0 m-0">
                                <?= $form->field($model, 'es_servicio', ['options' => ['class' => 'm-0']])->checkbox([
                                    'id'    => 'producto-es_servicio',
                                    'class' => 'form-check-input m-0',
                                    'role'  => 'switch',
                                    'style' => 'width:3rem; height:1.5rem; float:none; cursor:pointer; padding-left:0 !important; margin-left:0 !important;'
                                ])->label(false) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECCIÓN: IDENTIFICACIÓN -->
                <div class="col-12 mt-2">
                    <h2 id="section-id-title" style="font-size: 0.95rem; font-weight: 600; color: var(--pos-text); padding-bottom: 8px; border-bottom: 1px solid var(--pos-border); margin: 0;">
                        <i class="fas fa-box me-2 d-none" id="section-id-icon"></i><span id="section-id-text">Identificación del producto</span>
                    </h2>
                </div>

                <!-- Nombre -->
                <div class="col-md-6" id="field-nombre">
                    <?= $form->field($model, 'nombre', ['options' => ['class' => 'mb-3 text-center']])
                      ->textInput(['maxlength' => true, 'placeholder' => 'Ej: Paracetamol 500mg...', 'class' => 'form-control text-center border-2 auto-normalize', 'id' => 'producto-nombre'])
                      ->label('<span class="text-nowrap">Nombre comercial <span class="text-danger">*</span></span><br><span class="x-small opacity-0">&nbsp;</span>') ?>
                </div>

                <!-- Nombre genérico (solo para productos) -->
                <div class="col-md-6" id="field-nombre-generico">
                    <?= $form->field($model, 'nombre_generico', ['options' => ['class' => 'mb-3 text-center']])
                      ->textInput(['maxlength' => true, 'placeholder' => 'Ej: Acetaminofén', 'class' => 'form-control text-center border-2 auto-normalize'])
                      ->label('<span class="text-nowrap">Nombre genérico</span><br><span class="badge bg-secondary text-white opacity-50 fw-normal mt-1" style="font-size:0.6rem;">Opcional</span>') ?>
                </div>

                <!-- Categoría -->
                <div class="col-md-4" id="field-categoria">
                    <?= $form->field($model, 'categoria_id', ['options' => ['class' => 'mb-3 text-center']])
                      ->widget(Select2::class, [
                        'initValueText' => $model->categoria ? $model->categoria->nombre : '',
                        'options' => ['placeholder' => 'Seleccionar...', 'id' => 'producto-categoria_id', 'class' => 'ajax-select', 'data-type' => 'categoria'],
                        'pluginOptions' => [
                            'allowClear' => true,
                            'minimumInputLength' => 1,
                            'tags' => true,
                            'dropdownParent' => new \yii\web\JsExpression('(document.getElementById("modal-producto") ? "#modal-producto" : "body")'),
                            'ajax' => [
                                'url'      => \yii\helpers\Url::to(['categoria/list']),
                                'dataType' => 'json',
                                'data'     => new \yii\web\JsExpression('function(params) { return {q:params.term}; }')
                            ],
                        ],
                    ])->label('<span class="text-nowrap">Categoría <span class="text-danger">*</span></span>') ?>
                </div>

                <!-- Marca (solo para productos) -->
                <div class="col-md-4" id="field-marca">
                    <?= $form->field($model, 'marca_id', ['options' => ['class' => 'mb-3 text-center']])
                      ->widget(Select2::class, [
                        'initValueText' => $model->marca ? $model->marca->nombre : '',
                        'options' => ['placeholder' => 'Seleccionar...', 'id' => 'producto-marca_id', 'class' => 'ajax-select', 'data-type' => 'marca'],
                        'pluginOptions' => [
                            'allowClear' => true,
                            'minimumInputLength' => 1,
                            'tags' => true,
                            'dropdownParent' => new \yii\web\JsExpression('(document.getElementById("modal-producto") ? "#modal-producto" : "body")'),
                            'ajax' => [
                                'url'      => \yii\helpers\Url::to(['marca/list']),
                                'dataType' => 'json',
                                'data'     => new \yii\web\JsExpression('function(params) { return {q:params.term}; }')
                            ],
                        ],
                    ])->label('<span class="text-nowrap">Marca <span class="text-danger">*</span></span>') ?>
                </div>

                <!-- Unidad de medida (solo para productos) -->
                <div class="col-md-4" id="field-unidad">
                    <?= $form->field($model, 'unidad_id', ['options' => ['class' => 'mb-3 text-center']])
                      ->widget(Select2::class, [
                        'initValueText' => $model->unidad ? $model->unidad->nombre : '',
                        'options' => ['placeholder' => 'Seleccionar...', 'id' => 'producto-unidad_id', 'class' => 'ajax-select', 'data-type' => 'unidad-medida'],
                        'pluginOptions' => [
                            'allowClear' => true,
                            'minimumInputLength' => 1,
                            'tags' => true,
                            'dropdownParent' => new \yii\web\JsExpression('(document.getElementById("modal-producto") ? "#modal-producto" : "body")'),
                            'ajax' => [
                                'url'      => \yii\helpers\Url::to(['unidad-medida/list']),
                                'dataType' => 'json',
                                'data'     => new \yii\web\JsExpression('function(params) { return {q:params.term}; }')
                            ],
                        ],
                    ])->label('<span class="text-nowrap">Unidad de medida <span class="text-danger">*</span></span>') ?>
                </div>



                <!-- ═══════════════════════════════════════════════════════ -->
                <!-- SECCIÓN: CÓDIGOS E IMAGEN (solo para productos)        -->
                <!-- ═══════════════════════════════════════════════════════ -->
                <div class="col-md-8" id="field-codigos">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'codigo_barras', ['options' => ['class' => 'mb-3 text-center']])
                              ->textInput([
                                'maxlength'   => true,
                                'placeholder' => 'Solo números...',
                                'class'       => 'form-control text-center bg-light-subtle fw-bold border-2 only-numbers',
                                'inputmode'   => 'numeric'
                              ])
                              ->label('<span class="text-nowrap">Código de barras</span>') ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'codigo_interno', [
                                'options' => ['class' => 'mb-0 text-center'],
                                'template' => '{label}<div class="input-group">{input}<button type="button" class="btn btn-outline-secondary border-2 border-start-0" id="btn-generar-codigo-interno" title="Generar código interno"><i class="fas fa-pencil-alt"></i></button></div>{error}{hint}'
                            ])->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Cód. propio...',
                                'class' => 'form-control text-center border-2',
                                'id' => 'producto-codigo_interno'
                            ])->label('<span class="text-nowrap">Código interno</span>') ?>
                            <div id="hint-codigo-interno" class="x-small mt-2 text-center" style="line-height: 1.3; text-wrap: balance; color: var(--pos-danger);">
                                <i class="fas fa-exclamation-circle me-1"></i> Este campo es necesario si no ingresa un código de barras.
                            </div>
                        </div>
                        
                        <!-- ¿Requiere receta? (Debajo de códigos y centrado) -->
                        <div class="col-12 d-flex justify-content-center" id="field-receta">
                            <div class="form-group text-center" style="min-width: 250px;">
                                <label class="fw-bold text-dark mb-2 d-block small">¿Requiere receta?</label>
                                <div class="d-flex justify-content-center align-items-center bg-white border-2 rounded-3 shadow-sm px-4" style="min-height:48px; border: 2px solid #e2e8f0;">
                                    <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                        <?= $form->field($model, 'requiere_receta', ['options' => ['class' => 'm-0']])->checkbox([
                                            'class' => 'form-check-input m-0',
                                            'role'  => 'switch',
                                            'style' => 'width:3.2rem; height:1.6rem; cursor:pointer;'
                                        ])->label(false) ?>
                                        <span class="ms-3 fw-bold text-primary" style="font-size:0.85rem; letter-spacing: 0.5px;">RECETA</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4" id="field-imagen">
                    <div class="p-3 bg-light rounded-4 border-2 text-center h-100 d-flex flex-column justify-content-center shadow-sm" style="min-height:200px;">
                        <div id="image-container" class="mb-3">
                            <?php if ($model->imagen_url): ?>
                                <?= Html::img($model->imagen_url, ['class' => 'img-fluid rounded shadow-sm', 'id' => 'img-preview', 'style' => 'max-height:100px;']) ?>
                            <?php else: ?>
                                <div id="no-img-placeholder" class="text-muted">
                                    <i class="fas fa-image fa-2x mb-2 opacity-50"></i>
                                    <p class="x-small mb-0 fw-bold">Sin imagen</p>
                                </div>
                                <img id="img-preview" class="img-fluid rounded shadow-sm d-none" style="max-height:100px;">
                            <?php endif; ?>
                        </div>
                        <div class="px-2">
                            <?= $form->field($model, 'imagen_url', ['options' => ['class' => 'm-0']])->fileInput([
                                'class'    => 'form-control form-control-sm',
                                'onchange' => 'previewImage(this)'
                            ])->label(false) ?>
                            <div class="mt-2 small text-muted fw-bold">Foto del producto</div>
                        </div>
                    </div>
                </div>

                <!-- Observaciones / Ubicación (Centrado y ancho completo) -->
                <div class="col-12" id="field-observaciones">
                    <?= $form->field($model, 'descripcion', ['options' => ['class' => 'mb-3 text-center']])
                      ->textarea(['rows' => 2, 'placeholder' => 'Ubicación, notas adicionales...', 'class' => 'form-control text-center auto-normalize border-2', 'id' => 'producto-descripcion'])
                      ->label('<span class="text-nowrap">Observaciones / Ubicación</span><br><span class="badge bg-secondary text-white opacity-50 fw-normal mt-1" style="font-size:0.6rem;">Opcional</span>') ?>
                </div>

                <!-- Descripción del Servicio (solo cuando es_servicio = 1) -->
                <div class="col-12" id="field-descripcion-servicio" style="display:none;">
                    <?= $form->field($model, 'descripcion', ['options' => ['class' => 'mb-0 text-center'], 'template' => '{label}{input}{error}'])
                      ->textarea(['rows' => 2, 'placeholder' => 'Descripción del servicio ofrecido (opcional)...', 'class' => 'form-control text-center auto-normalize border-2', 'id' => 'producto-descripcion-srv'])
                      ->label('<span class="text-nowrap">Descripción del servicio</span><br><span class="badge bg-secondary text-white opacity-50 fw-normal mt-1" style="font-size:0.6rem;">Opcional</span>') ?>
                </div>

                <!-- SECCIÓN: FINANZAS -->
                <div class="col-12 mt-2">
                    <h2 style="font-size: 0.95rem; font-weight: 600; color: var(--pos-text); padding-bottom: 8px; border-bottom: 1px solid var(--pos-border); margin: 0;">
                        Precios y rentabilidad
                    </h2>
                </div>

                <div class="col-12"><div class="row justify-content-center" id="section-precios">

                <!-- Precio de compra (solo productos) -->
                <div class="col-md-3" id="field-precio-compra">
                    <?= $form->field($model, 'precio_compra', ['options' => ['class' => 'mb-3 text-center']])
                      ->textInput([
                        'type'     => 'text', 'inputmode' => 'decimal', 'id' => 'precio-compra',
                        'class'    => 'form-control fw-bold text-center text-danger price-input ' . (!$model->isNewRecord ? 'bg-light border-0' : 'border-2'),
                        'readonly' => !$model->isNewRecord
                      ])->label('<span class="text-nowrap">Precio compra <span class="text-danger">*</span></span>') ?>
                </div>

                <!-- Precio de venta -->
                <div class="col-md-3" id="container-precio-venta">
                    <?= $form->field($model, 'precio_venta', ['options' => ['class' => 'mb-3 text-center']])
                      ->textInput(['type' => 'text', 'inputmode' => 'decimal', 'id' => 'precio-venta', 'class' => 'form-control fw-bold text-center text-success border-2 price-input'])
                      ->label('<span class="text-nowrap">Precio venta <span class="text-danger">*</span></span>') ?>
                </div>

                <!-- Impuesto aplicable -->
                <div class="col-md-3" id="container-impuesto">
                    <?= $form->field($model, 'impuesto_id', ['options' => ['class' => 'mb-3 text-center']])
                      ->dropDownList(ArrayHelper::map(Impuesto::find()->all(), 'id', 'nombre'), [
                          'id' => 'producto-impuesto_id',
                          'style' => 'text-align: center; text-align-last: center;',
                          'class' => 'form-select fw-bold text-center border-2'
                      ])->label('<span class="text-nowrap">Impuesto aplicable <span class="text-danger">*</span></span>') ?>
                </div>

                <!-- Stock mínimo (solo productos) -->
                <div class="col-md-3" id="container-stock-minimo">
                    <?= $form->field($model, 'stock_minimo', ['options' => ['class' => 'mb-3 text-center']])
                      ->textInput([
                          'type' => 'text', 
                          'inputmode' => 'decimal', 
                          'placeholder' => '0.00', 
                          'id' => 'producto-stock_minimo', 
                          'class' => 'form-control text-center border-2',
                          'value' => ($model->stock_minimo !== null) ? number_format($model->stock_minimo, 2, '.', '') : ''
                      ])
                      ->label('<span class="text-nowrap">Stock mínimo</span>') ?>
                </div>

                <!-- Utilidad estimada (solo productos) -->
                <div class="col-md-6 mt-3" id="container-utilidad">
                    <div class="form-group text-center">
                        <label class="mb-2 fw-bold text-muted small text-nowrap">Utilidad estimada</label>
                        <div class="p-2 border-2 rounded-3 bg-white shadow-sm d-flex align-items-center justify-content-center" style="min-height:48px; border: 2px solid #e2e8f0;">
                            <h5 id="profit-amount" class="mb-0 fw-bold text-primary">$0.00</h5>
                        </div>
                        <div id="tax-amount-container" class="x-small text-muted mt-1 text-nowrap">
                            <span id="tax-label">IVA (16%)</span>: <span id="tax-amount" class="fw-bold">$0.00</span>
                        </div>
                    </div>
                </div>

                </div></div> <!-- Fin section-precios -->

                <!-- Selector de estado: Activo / Inactivo -->
                <div class="col-md-6 mt-3">
                    <div class="editorial-card p-3 d-flex align-items-center justify-content-between gap-3" style="background: var(--pos-surface-low);">
                        <div>
                            <div class="fw-semibold" style="font-size: 0.92rem; color: var(--pos-text);">Estado del producto</div>
                            <div class="small" style="color: var(--pos-text-muted);">Determina si está disponible en ventas e inventarios.</div>
                        </div>
                        <div class="form-switch p-0 m-0 flex-shrink-0">
                            <?= $form->field($model, 'activo', ['options' => ['class' => 'm-0']])->checkbox([
                                'id'    => 'producto-activo',
                                'class' => 'form-check-input m-0',
                                'role'  => 'switch',
                                'style' => 'width:3rem; height:1.5rem; float:none; cursor:pointer; padding-left:0 !important; margin-left:0 !important;'
                            ])->label(false) ?>
                        </div>
                    </div>
                </div>
                <?= Html::hiddenInput('Producto[consumo_interno]', 0) ?>

            </div><!-- fin .row principal -->

            <div class="row mt-4 mb-4">
                <div class="col-12 d-flex flex-wrap justify-content-end gap-2">
                    <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-editorial-neutral px-4 py-2 btn-back-confirm']) ?>
                    <?= Html::submitButton('<span id="btn-save-label">Guardar producto</span>', ['class' => 'btn btn-editorial-primary px-4 py-2']) ?>
                </div>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

<!-- Footer del Modal para Alta Rápida -->
<div id="quick-add-footer" style="display:none;">
    <div class="d-flex justify-content-end gap-2 px-3 pt-2 pb-3">
        <button type="button" class="btn btn-sm btn-editorial-neutral px-4 py-2" data-bs-dismiss="modal">
            Cancelar
        </button>
        <button type="button" class="btn btn-sm btn-editorial-primary px-4 py-2" id="btnSaveQuickAdd">
            Guardar y seleccionar
        </button>
    </div>
</div>

<?php
$esServicioInit = (int)$model->es_servicio;
$js = <<<JS

/* ============================================================
   MODO: Producto vs Servicio
   ============================================================ */
function applyServiceMode(isServicio, animate) {
    var dur = animate ? 300 : 0;

    // Campos que SOLO aplican a productos físicos
    var onlyProduct = [
        '#field-nombre-generico', '#field-marca', '#field-unidad',
        '#field-codigos',         '#field-imagen',
        '#field-precio-compra',   '#container-utilidad',
        '#container-stock-minimo', '#field-receta', '#container-impuesto'
    ];

    if (isServicio) {
        // Ocultar campos de producto
        $.each(onlyProduct, function(i, sel) {
            animate ? $(sel).fadeOut(dur) : $(sel).hide();
        });
        // Mostrar descripción de servicio
        animate ? $('#field-descripcion-servicio').fadeIn(dur) : $('#field-descripcion-servicio').show();

        // Limpiar campos de inventario no aplicables a servicios
        $('#producto-stock_minimo').val(0);
        $('#precio-compra').val(0);

        // Ajuste visual del selector de modo
        $('#mode-icon').css('background', '#0891b2');
        $('#mode-icon-i').attr('class', 'fas fa-user-md fa-lg');
        $('#mode-label').text('Servicio / Consulta');
        $('#mode-desc').text('Sin inventario, sin código de barras, sin precio de compra.');
        // Ajustar anchos para que se vea bien como servicio
        $('#field-nombre').removeClass('col-md-6').addClass('col-md-12');
        $('#field-categoria').removeClass('col-md-4').addClass('col-md-12');
        $('#container-precio-venta').removeClass('col-md-3').addClass('col-md-12');

    } else {
        // Mostrar campos de producto
        $.each(onlyProduct, function(i, sel) {
            animate ? $(sel).fadeIn(dur) : $(sel).show();
        });
        animate ? $('#field-descripcion-servicio').fadeOut(dur) : $('#field-descripcion-servicio').hide();

        // Restaurar visibilidad de campos de producto

        // Restaurar anchos originales
        $('#field-nombre').removeClass('col-md-12').addClass('col-md-6');
        $('#field-categoria').removeClass('col-md-12').addClass('col-md-4');
        $('#container-precio-venta').removeClass('col-md-12').addClass('col-md-3');
    }

    // Sincronizar textarea descripción oculto/visible
    if (isServicio) {
        $('#producto-descripcion-srv').attr('name', 'Producto[descripcion]');
        $('#producto-descripcion').removeAttr('name');
    } else {
        $('#producto-descripcion').attr('name', 'Producto[descripcion]');
        $('#producto-descripcion-srv').removeAttr('name');
    }
}

// Aplicar modo inicial SIN animación
applyServiceMode($esServicioInit === 1, false);

// Reaccionar al cambio del toggle
$('#producto-es_servicio').on('change', function() {
    applyServiceMode($(this).is(':checked'), true);
    calculatePrices();
});

/* ============================================================
   LÓGICA DE PRECIOS Y UTILIDAD
   ============================================================ */
var taxesMap = {$impuestosJson};
var createAjaxUrls = {$createAjaxUrlsJson};

function calculatePrices() {
    var isServicio  = $('#producto-es_servicio').is(':checked');
    var saleInput   = $('#precio-venta');

    $('#container-precio-venta').show();
    if (!isServicio) {
        $('#container-utilidad, #container-stock-minimo, #container-impuesto').show();
    }

    var salePrice     = parseFloat(saleInput.val()) || 0;
    var purchasePrice = isServicio ? 0 : (parseFloat($('#precio-compra').val()) || 0);

    var impuestoId = $('#producto-impuesto_id').val();
    var porcentaje = parseFloat(taxesMap[impuestoId]) || 0;

    // Calcular IVA inclusive dinámico
    var factor = 1 + (porcentaje / 100);
    var netPrice  = salePrice / factor;
    var taxAmount = salePrice - netPrice;
    var profit    = netPrice - purchasePrice;

    // Actualizar etiqueta del impuesto en la UI
    var taxText = $('#producto-impuesto_id option:selected').text();
    $('#tax-label').text(taxText);

    $('#tax-amount').text('$' + taxAmount.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}));
    var profitDisplay = $('#profit-amount');
    profitDisplay.text('$' + profit.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}));
    profitDisplay.toggleClass('text-danger', profit < 0).toggleClass('text-primary', profit >= 0);
}

/* ============================================================
   IMAGEN
   ============================================================ */
window.previewImage = function(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#img-preview').attr('src', e.target.result).removeClass('d-none');
            $('#no-img-placeholder').hide();
        };
        reader.readAsDataURL(input.files[0]);
    }
};

/* ============================================================
   ALERT MODALES PARA QUICK-ADD
   ============================================================ */
if (typeof currentAddType === 'undefined') { var currentAddType = ''; }
if (typeof quickAddModal  === 'undefined') { var quickAddModal  = null; }

function saveViaAjax(type, name, \$select = null) {
    if (name.length > 0) {
        name = name.charAt(0).toUpperCase() + name.slice(1).toLowerCase();
    }
    var modelName = '';
    if (type === 'categoria')    { modelName = 'Categoria'; }
    if (type === 'marca')        { modelName = 'Marca'; }
    if (type === 'unidad-medida'){ modelName = 'UnidadMedida'; }

    var postData = {};
    postData[`\${modelName}[nombre]`] = name;
    postData[yii.getCsrfParam()] = yii.getCsrfToken();

    var ajaxUrl = createAjaxUrls[type];

    return $.post(ajaxUrl, postData).done(function(data) {
        if (data.success && \$select) {
            var newOption = new Option(data.nombre, data.id, true, true);
            \$select.find('option[value="' + name + '"]').remove();
            \$select.append(newOption).trigger('change');
        }
        return data;
    });
}

$('.quick-add-btn').off('click').on('click', function() {
    currentAddType = $(this).data('type');
    $('#quickAddTitle').text($(this).data('title'));
    $('#quickAddName').val('');
    $('#quickAddError').hide();
    if (!quickAddModal && typeof bootstrap !== 'undefined') {
        var modalEl = document.getElementById('quickAddModal');
        if (modalEl) quickAddModal = new bootstrap.Modal(modalEl);
    }
    if (quickAddModal) quickAddModal.show();
    else if ($.fn.modal) $('#quickAddModal').modal('show');
    setTimeout(() => $('#quickAddName').focus(), 500);
});

$('.ajax-select').off('select2:select').on('select2:select', function(e) {
    var data = e.params.data;
    if (data.id === data.text) {
        var \$select = $(this);
        var type = \$select.data('type');
        saveViaAjax(type, data.text, \$select).done(function(res) {
            if (!res.success) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo guardar el nuevo elemento: ' + (res.errors ? res.errors.join(', ') : 'Desconocido')
                });
                \$select.val(null).trigger('change');
            }
        }).fail(function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'No se pudo guardar el nuevo elemento por un problema de red o permisos.'
            });
            \$select.val(null).trigger('change');
        });
    }
});

$('#btnSaveQuickAdd').off('click').on('click', function() {
    var name = $('#quickAddName').val().trim();
    if (!name) return;
    var btn = $(this);
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Guardando...');
    var selectId = currentAddType === 'unidad-medida' ? 'producto-unidad_id' : `producto-\${currentAddType}_id`;
    saveViaAjax(currentAddType, name, $('#' + selectId))
    .done(function(data) {
        if (data.success) {
            if (quickAddModal) quickAddModal.hide(); else if ($.fn.modal) $('#quickAddModal').modal('hide');
        } else {
            $('#quickAddError').text(data.errors.join(', ')).show();
        }
    })
    .fail(function() { alert('Error al procesar la solicitud'); })
    .always(function() { btn.prop('disabled', false).html('<i class="fas fa-check me-2"></i>Guardar y seleccionar'); });
});

/* ============================================================
   EVENTOS GENERALES
   ============================================================ */
// Inicializar máscaras de moneda/decimal tipo POS
if (typeof CurrencyInput !== 'undefined') {
    CurrencyInput.init('#precio-compra', { onChange: calculatePrices });
    CurrencyInput.init('#precio-venta', { onChange: calculatePrices });
}

$('#precio-venta, #precio-compra, #producto-impuesto_id').on('change', calculatePrices);
calculatePrices();

// Garantizar que campos disabled envíen su valor al servidor
$('#producto-form').on('submit', function() {
    $('#producto-es_servicio').prop('disabled', false);
});

// Solo números (Enteros) con sobreescritura inteligente
$(document).off('input', '.only-numbers').on('input', '.only-numbers', function(e) {
    let val = this.value.replace(/[^0-9]/g, '');
    
    // Quitar ceros a la izquierda innecesarios (ej. 09 -> 9)
    if (val.length > 1 && val.startsWith('0')) {
        val = val.replace(/^0+/, '');
    }
    
    this.value = val;
});

// Al entrar al campo, seleccionar todo el texto para facilitar el reemplazo (Estilo POS)
$(document).on('focus', '.only-numbers, .price-input', function() {
    this.select();
});

// Si el valor es exactamente '0', la primera tecla numérica lo reemplaza
$(document).on('keydown', '.only-numbers', function(e) {
    if (this.value === '0' && e.key >= '0' && e.key <= '9') {
        this.value = '';
    }
});

// Bloquear caracteres no válidos (e, E, -, +)
$(document).off('keydown', '.price-input, #producto-stock_minimo').on('keydown', '.price-input, #producto-stock_minimo', function(e) {
    if (['e', 'E', '-', '+'].includes(e.key)) e.preventDefault();
});

// Código interno: indicador de obligatoriedad
var \$barcodeInput      = $('#producto-codigo_barras');
var \$internalCodeHint  = $('#hint-codigo-interno');
function updateInternalCodeLabel() {
    if (\$barcodeInput.val().trim() !== '') {
        \$internalCodeHint.fadeOut(200);
    } else {
        \$internalCodeHint.fadeIn(200);
    }
}
\$barcodeInput.off('input change').on('input change', updateInternalCodeLabel);
updateInternalCodeLabel();

// Auto-generación de código interno
$(document).off('click', '#btn-generar-codigo-interno').on('click', '#btn-generar-codigo-interno', function() {
    var code = 'INT' + Date.now().toString().slice(-6);
    $('#producto-codigo_interno').val(code).trigger('change');
    Swal.fire({
        icon: 'success',
        title: 'Código interno generado',
        text: 'Se ha asignado el código: ' + code,
        timer: 1500,
        showConfirmButton: false
    });
});

/* ============================================================
   BORRADOR (Draft) — persistencia entre recargas
   ============================================================ */
function saveProductDraft() {
    if (window.exitingForm) return;
    var form = $('#producto-form');
    if (!form.length) return;
    var data = {};
    form.serializeArray().forEach(function(item) { data[item.name] = item.value; });
    localStorage.setItem('draft_modal_data_producto', JSON.stringify(data));
}

function restoreProductDraft() {
    var saved = localStorage.getItem('draft_modal_data_producto');
    if (saved) {
        var data = JSON.parse(saved);
        var form = $('#producto-form');
        $.each(data, function(name, value) {
            var el = form.find('[name="' + name + '"]');
            if (el.length > 0) {
                if (el.is(':checkbox')) {
                    el.prop('checked', value == 1).trigger('change');
                } else if (el.hasClass('ajax-select') || el.data('select2')) {
                    if (value) el.val(value).trigger('change');
                } else {
                    el.val(value);
                }
            }
        });
        if (typeof calculatePrices === 'function') calculatePrices();
        if (typeof updateInternalCodeLabel === 'function') updateInternalCodeLabel();
    }
}

$('#producto-form').on('input change', 'input, select, textarea', function() { saveProductDraft(); });

JS;
if ($model->isNewRecord) {
    $js .= "setTimeout(restoreProductDraft, 100);";
}
$this->registerJs($js);
?>

<style>
    /* Bloqueo de selección para una apariencia de App nativa */
    .no-select, .no-select * { user-select: none !important; -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; }
    .no-select input, .no-select textarea, .no-select select, .no-select [contenteditable="true"], .select2-search__field {
        user-select: text !important; -webkit-user-select: text;
    }

    .form-control { border-radius: 8px; border: 1px solid #e2e8f0; padding: 10px 15px; transition: all 0.2s; }
    .form-control:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }

    .producto-form label { font-weight: 600; color: #475569; font-size: 0.85rem; margin-bottom: 0.5rem; }

    .form-switch {
        display: flex !important; align-items: center !important;
        justify-content: center !important; padding-left: 0 !important;
    }
    .form-check-input { margin: 0 !important; float: none !important; cursor: pointer; }
    .form-check-label { cursor: pointer; font-weight: 600 !important; color: #334155; font-size: 0.82rem !important; margin: 0 !important; }

    /* Toggle de modo principal */
    #mode-selector { transition: background 0.3s, border-color 0.3s; }
    #mode-icon     { transition: background 0.3s; }

    /* Select2 */
    .select2-container--bootstrap-5 .select2-selection,
    .select2-container--default .select2-selection {
        border-radius: 8px !important; border: 2px solid #e2e8f0 !important;
        min-height: 42px !important; text-align: center !important;
    }
    .select2-selection__clear { color: #ef4444 !important; font-size: 1.2rem !important; opacity: 0.7; }

    #profit-amount { letter-spacing: -0.02em; }
    #producto-impuesto_id { text-align: center !important; text-align-last: center !important; }

    .form-check-input:checked { background-color: #3b82f6 !important; border-color: #3b82f6 !important; }
    .form-check-input.is-valid:checked,
    .form-control.is-valid:focus,
    .was-validated .form-check-input:valid:checked {
        background-color: #3b82f6 !important; border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59,130,246,0.1) !important;
    }
    .form-check-input.is-valid, .was-validated .form-check-input:valid { border-color: #e2e8f0 !important; }
    .form-check-input.is-invalid:checked, .was-validated .form-check-input:invalid:checked {
        background-color: #ef4444 !important; border-color: #ef4444 !important;
    }
    .btn-primary { background-color: #3b82f6 !important; border-color: #3b82f6 !important; }
    .btn-primary:hover { background-color: #2563eb !important; border-color: #2563eb !important; }
    .x-small { font-size: 0.72rem; }
</style>
