<?php
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\SesionCaja $model */

$this->title = 'Apertura de Caja';
?>
<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="card shadow-lg border-0 rounded-4">
            <div class="card-body p-5 text-center">
                <div class="mb-4">
                    <i class="fas fa-cash-register fa-4x text-primary mb-3"></i>
                    <h2 class="fw-bold">Iniciar turno</h2>
                    <p class="text-muted">Ingrese el fondo inicial disponible en la gaveta para comenzar a facturar.</p>
                </div>

                <?php $form = ActiveForm::begin(['id' => 'form-abrir-caja']); ?>
                    
                    <div class="mb-4 text-start">
                        <?= $form->field($model, 'monto_apertura', [
                            'template' => '{label}<div class="input-group input-group-lg border-primary shadow-sm"><span class="input-group-text bg-primary text-white">$</span>{input}</div>{error}',
                            'labelOptions' => ['class' => 'form-label fw-bold']
                        ])->textInput([
                            'type' => 'number', 
                            'step' => '0.01', 
                            'placeholder' => '0.00',
                            'class' => 'form-control',
                            'autofocus' => true,
                            'required' => true
                        ])->label('Monto Inicial de Apertura') ?>
                    </div>

                    <div class="d-grid gap-2">
                        <?= Html::submitButton('<i class="fas fa-play-circle me-2"></i> ABRIR CAJA Y EMPEZAR', [
                            'class' => 'btn btn-primary btn-lg py-3 rounded-3 fw-bold'
                        ]) ?>
                    </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>
