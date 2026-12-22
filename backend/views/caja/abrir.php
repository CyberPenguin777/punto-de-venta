<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\SesionCaja $model */

$this->title = 'Apertura de caja';
?>

<div id="caja-abrir" class="d-flex justify-content-center align-items-center" style="min-height: 70vh; padding: 16px;">

    <div class="editorial-card p-4 p-md-5" style="width: 100%; max-width: 440px;">
        <div class="mb-4">
            <h1 class="font-editorial mb-1" style="font-size: 1.6rem; color: var(--pos-text);"><?= Html::encode($this->title) ?></h1>
            <p class="small mb-0" style="color: var(--pos-text-muted);">Ingresar el monto inicial de efectivo en el cajón.</p>
        </div>

        <?php $form = ActiveForm::begin(); ?>

            <div class="mb-3">
                <label class="form-label small fw-medium" style="color: var(--pos-text);">Fondo inicial ($)</label>
                <?= $form->field($model, 'monto_apertura')->textInput([
                    'class' => 'form-control form-control-lg text-center font-tabular fw-semibold',
                    'placeholder' => '0.00',
                    'autocomplete' => 'off',
                    'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57) || event.charCode == 46',
                    'style' => 'font-size: 1.75rem; border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text); height: 68px;'
                ])->label(false) ?>
            </div>

            <p class="small mb-4" style="color: var(--pos-text-muted);">
                Esta acción habilitará el punto de venta para el turno actual.
            </p>

            <div class="d-flex flex-column gap-2">
                <?= Html::submitButton('Abrir turno de venta', ['class' => 'btn btn-editorial-primary w-100 py-2']) ?>
                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Volver', ['/site/index'], ['class' => 'btn btn-editorial-neutral w-100 py-2']) ?>
            </div>

        <?php ActiveForm::end(); ?>
    </div>

</div>
