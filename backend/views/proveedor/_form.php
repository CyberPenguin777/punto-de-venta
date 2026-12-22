<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Proveedor $model */
/** @var yii\bootstrap5\ActiveForm $form */
?>

<style>
    .proveedor-form { user-select: none; max-width: 960px; margin: 0 auto; }
    .proveedor-form .section-heading {
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--pos-text);
        padding-bottom: 8px;
        margin-bottom: 4px;
        border-bottom: 1px solid var(--pos-border);
    }
    .proveedor-form .form-label {
        font-weight: 500;
        color: var(--pos-text);
        font-size: 0.85rem;
        margin-bottom: 0.35rem;
    }
    .proveedor-form .form-control {
        border-radius: var(--pos-radius-md);
        border-color: var(--pos-border-strong);
        background: var(--pos-surface);
        color: var(--pos-text);
        padding: 0.55rem 0.85rem;
    }
    .opt-note {
        font-size: 0.75rem;
        font-weight: 400;
        color: var(--pos-text-muted);
    }
</style>

<div class="proveedor-form editorial-card p-4">
    <?php $form = ActiveForm::begin([
        'id' => 'proveedor-ajax-form',
        'options' => ['class' => 'no-select']
    ]); ?>

    <div class="row g-3">
        <!-- SECCIÓN: DATOS GENERALES -->
        <div class="col-12">
            <h2 class="section-heading">Información general</h2>
        </div>

        <div class="col-md-6">
            <?= $form->field($model, 'nombre_comercial', [
                'options' => ['class' => 'mb-2']
            ])->textInput(['maxlength' => true, 'placeholder' => 'Ej: Distribuidora Ejemplo', 'class' => 'form-control auto-normalize'])
              ->label('Nombre comercial <span style="color: var(--pos-danger);">*</span>') ?>
        </div>

        <div class="col-md-6">
            <?= $form->field($model, 'rfc', [
                'options' => ['class' => 'mb-2']
            ])->textInput([
                'maxlength' => 13,
                'placeholder' => 'Ej: XAXX010101000',
                'class' => 'form-control font-tabular uppercase-input',
                'id' => 'rfc-input',
            ])
            ->label('RFC fiscal <span class="opt-note">(opcional)</span>')
            ->hint('<span class="small" style="color: var(--pos-text-muted);">Si se omite, se usará el RFC genérico: <span class="font-tabular">XAXX010101000</span></span>') ?>
        </div>

        <!-- SECCIÓN: CONTACTO -->
        <div class="col-12 mt-4">
            <h2 class="section-heading">Persona de contacto</h2>
        </div>

        <div class="col-md-4">
            <?= $form->field($model, 'nombre_contacto', ['options' => ['class' => 'mb-2']])
              ->textInput(['class' => 'form-control auto-normalize', 'placeholder' => 'Nombre del contacto'])
              ->label('Nombre del contacto <span class="opt-note">(opcional)</span>') ?>
        </div>

        <div class="col-md-4">
            <?= $form->field($model, 'telefono', ['options' => ['class' => 'mb-2']])
              ->textInput(['class' => 'form-control font-tabular', 'placeholder' => '999 000 0000', 'oninput' => "this.value = this.value.replace(/[^0-9]/g, '')"])
              ->label('Teléfono <span class="opt-note">(opcional)</span>') ?>
        </div>

        <div class="col-md-4">
            <?= $form->field($model, 'email', ['options' => ['class' => 'mb-2']])
              ->textInput(['class' => 'form-control', 'placeholder' => 'correo@empresa.com'])
              ->label('Correo electrónico <span class="opt-note">(opcional)</span>') ?>
        </div>

        <!-- SECCIÓN: DIRECCIÓN -->
        <div class="col-12 mt-4">
            <h2 class="section-heading">Ubicación y logística <span class="opt-note">(opcional)</span></h2>
        </div>

        <div class="col-md-6">
            <?= $form->field($model, 'calle', ['options' => ['class' => 'mb-2']])
                ->textInput(['placeholder' => 'Calle o avenida', 'class' => 'form-control auto-normalize'])
                ->label('Calle o avenida') ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($model, 'num_ext', ['options' => ['class' => 'mb-2']])
                ->textInput([
                    'placeholder' => 'Número o SN',
                    'class' => 'form-control font-tabular num-sn-input',
                    'data-no-normalize' => 'true'
                ])
                ->label('Núm. ext. <span class="opt-note">(o SN)</span>') ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($model, 'num_int', ['options' => ['class' => 'mb-2']])
                ->textInput([
                    'placeholder' => 'Número o SN',
                    'class' => 'form-control font-tabular num-sn-input',
                    'data-no-normalize' => 'true'
                ])
                ->label('Núm. int. <span class="opt-note">(o SN)</span>') ?>
        </div>

        <div class="col-md-4">
            <?= $form->field($model, 'colonia', ['options' => ['class' => 'mb-2']])
                ->textInput(['placeholder' => 'Colonia', 'class' => 'form-control auto-normalize'])
                ->label('Colonia') ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'cp', ['options' => ['class' => 'mb-2']])
                ->textInput(['placeholder' => 'C.P.', 'class' => 'form-control font-tabular', 'oninput' => "this.value = this.value.replace(/[^0-9]/g, '')", 'maxlength' => 5])
                ->label('Código postal') ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'ciudad', ['options' => ['class' => 'mb-2']])
                ->textInput(['placeholder' => 'Ciudad o municipio', 'class' => 'form-control auto-normalize'])
                ->label('Ciudad o municipio') ?>
        </div>

        <div class="col-12">
            <?= $form->field($model, 'direccion', ['options' => ['class' => 'mb-2']])
                ->textInput(['placeholder' => 'Referencias adicionales...', 'class' => 'form-control sentence-case-input'])
              ->label('Referencias de ubicación') ?>
        </div>

        <!-- SECCIÓN: CONDICIONES -->
        <div class="col-12 mt-4">
            <h2 class="section-heading">Condiciones y notas</h2>
        </div>

        <div class="col-md-4">
            <?= $form->field($model, 'dias_credito', ['options' => ['class' => 'mb-2']])
              ->textInput(['type' => 'number', 'min' => 0, 'class' => 'form-control font-tabular'])
              ->label('Días de crédito <span class="opt-note">(opcional)</span>') ?>
        </div>

        <div class="col-md-8">
            <?= $form->field($model, 'comentarios', ['options' => ['class' => 'mb-2']])
              ->textarea(['rows' => 2, 'placeholder' => 'Observaciones...', 'class' => 'form-control sentence-case-input'])
              ->label('Observaciones adicionales <span class="opt-note">(opcional)</span>') ?>
        </div>
    </div>

    <div class="mt-4 pt-3 d-flex flex-wrap justify-content-between align-items-center gap-3" style="border-top: 1px solid var(--pos-border);">
        <span class="small" style="color: var(--pos-text-muted);"><span style="color: var(--pos-danger);">*</span> Campo obligatorio</span>
        <div class="d-flex gap-2">
            <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-editorial-neutral px-4 py-2']) ?>
            <?= Html::submitButton('Guardar proveedor', ['class' => 'btn btn-editorial-primary px-4 py-2']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<?php
$js = <<<JS
// 1. Sentence Case
$(document).on('input', '.sentence-case-input', function() {
    let val = \$(this).val();
    if (val.length > 0) {
        \$(this).val(val.charAt(0).toUpperCase() + val.slice(1).toLowerCase());
    }
});

// 2. Números o 'SN' — validación al escribir
$(document).on('input', '.num-sn-input', function() {
    let val = \$(this).val().toUpperCase();
    if (/^[0-9]+$/.test(val) || 'SN'.startsWith(val)) {
        \$(this).val(val);
    } else if (/^SN/.test(val)) {
        \$(this).val('SN');
    } else {
        val = val.slice(0, -1);
        \$(this).val(val);
    }
    let finalVal = \$(this).val();
    if (finalVal === '' || /^[0-9]+$/.test(finalVal) || finalVal === 'SN') {
        \$(this).removeClass('is-invalid').addClass(finalVal ? 'is-valid' : '');
    } else {
        \$(this).removeClass('is-valid').addClass('is-invalid');
    }
});

// 3. Campos siempre en mayúsculas (RFC)
$(document).on('input', '.uppercase-input', function() {
    \$(this).val(\$(this).val().toUpperCase());
});

// 4. RFC genérico SAT: si el campo queda vacío al salir, se sugiere el genérico
$(document).on('blur', '#rfc-input', function() {
    if (\$(this).val().trim() === '') {
        \$(this).val('XAXX010101000').addClass('text-muted');
    }
});
$(document).on('focus', '#rfc-input', function() {
    if (\$(this).val() === 'XAXX010101000') {
        \$(this).val('').removeClass('text-muted');
    }
});

// --- Lógica de Persistencia (Borrador) ---
function saveProveedorDraft() {
    var data = {};
    $('#proveedor-ajax-form').serializeArray().forEach(function(item) {
        data[item.name] = item.value;
    });
    localStorage.setItem('draft_modal_data_proveedor', JSON.stringify(data));
}

function restoreProveedorDraft() {
    var saved = localStorage.getItem('draft_modal_data_proveedor');
    if (saved) {
        var data = JSON.parse(saved);
        var form = $('#proveedor-ajax-form');
        $.each(data, function(name, value) {
            var el = form.find('[name="' + name + '"]');
            if (el.length > 0) {
                if (el.is(':checkbox')) {
                    el.prop('checked', value == 1).trigger('change');
                } else {
                    el.val(value).trigger('change');
                }
            }
        });
    }
}

$('#proveedor-ajax-form').on('input change', 'input, select, textarea', function() {
    saveProveedorDraft();
});

JS;
if ($model->isNewRecord) {
    $js .= "restoreProveedorDraft();";
}
$this->registerJs($js);
?>
