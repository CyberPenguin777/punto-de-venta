<?php
use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->registerCssFile('@web/css/currency-input.css', ['depends' => [\yii\bootstrap5\BootstrapAsset::class]]);
$this->registerJsFile('@web/js/currency-input.js?v=' . filemtime(Yii::getAlias('@webroot/js/currency-input.js')), ['depends' => [\yii\web\JqueryAsset::class]]);

$this->title = 'Cierre de caja y arqueo';
?>

<style>
    body { user-select: none; }
    #monto-real-arqueo, #sesioncaja-observaciones { user-select: auto !important; }
</style>

<div id="caja-cerrar" class="d-flex flex-column align-items-center pt-3 pb-5" style="padding-left: 16px; padding-right: 16px;">

    <?php 
    $from = Yii::$app->request->get('from');
    $backUrl = ($from === 'arqueos') ? ['caja/index'] : ['pos/index'];
    $backLabel = ($from === 'arqueos') ? 'arqueos' : 'ventas';
    ?>
    
    <div class="mb-3" style="width: 100%; max-width: 520px;">
        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Volver a ' . $backLabel, $backUrl, [
            'class' => 'btn btn-sm btn-editorial-neutral px-3'
        ]) ?>
    </div>

    <div class="editorial-card p-4 p-md-5" style="width: 100%; max-width: 520px;">
        <div class="mb-4">
            <h1 class="font-editorial mb-3" style="font-size: 1.55rem; color: var(--pos-text);"><?= Html::encode($this->title) ?></h1>
            <div class="p-3 rounded" style="background: var(--pos-warning-soft); border: 1px solid var(--pos-warning); font-size: 0.85rem; color: var(--pos-warning);">
                <strong>Auditoría de caja ciega activada</strong><br>
                <span>Declarar el monto exacto de efectivo físico en el cajón. El sistema calculará las diferencias de forma automática.</span>
            </div>
        </div>

        <?php $form = ActiveForm::begin(['id' => 'form-cierre-caja']); ?>

            <div class="form-group mb-3">
                <label class="form-label small fw-medium" style="color: var(--pos-text);">Efectivo real en cajón ($)</label>
                <?= $form->field($model, 'monto_real_efectivo')->textInput([
                    'id' => 'monto-real-arqueo',
                    'class' => 'form-control money-input-lg font-tabular',
                    'placeholder' => '0.00',
                    'autocomplete' => 'off',
                    'style' => 'border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text);'
                ])->label(false) ?>
            </div>

            <?= $form->field($model, 'observaciones')->textarea([
                'id' => 'sesioncaja-observaciones',
                'rows' => 2, 
                'placeholder' => 'Notas sobre el arqueo (opcional)',
                'autocomplete' => 'off',
                'style' => 'border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text);'
            ]) ?>

            <div class="form-group mt-4">
                <?= Html::submitButton('<i class="fas fa-lock me-1"></i> Cerrar turno e imprimir acta', ['class' => 'btn btn-editorial-danger w-100 py-2']) ?>
            </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

<?php
$js = <<<JS
// Inicializar utilidad de moneda
CurrencyInput.init('#monto-real-arqueo');

// Mantener foco persistente
const ArqueoFocus = {
    init: function() {
        const inputEfectivo = $('#monto-real-arqueo');
        const inputObs = $('#sesioncaja-observaciones');

        // Foco inicial
        setTimeout(() => inputEfectivo.focus(), 500);

        // Re-enfocar si se pierde foco, a menos que sea el campo de observaciones
        $(document).on('mousedown', (e) => {
            if ($(e.target).closest('#sesioncaja-observaciones, button, input').length) {
                return; // No interferir si es un control
            }
            setTimeout(() => inputEfectivo.focus(), 10);
        });

        // Asegurar foco al terminar de escribir en observaciones y presionar Enter?
        // No, mejor solo forzar si hacen clic en el fondo blanco.
    }
};

ArqueoFocus.init();
JS;
$this->registerJs($js);
?>
