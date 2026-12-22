<?php
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\SesionCaja $model */

$this->title = 'Arqueo de Caja (Cierre)';
$esperado = (float)$model->monto_esperado_efectivo;
?>
<div class="row justify-content-center mt-4">
    <div class="col-md-8">
        <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
            <div class="card-header bg-dark text-white p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-0 fw-bold"><i class="fas fa-balance-scale me-2 text-warning"></i> Arqueo de Caja</h4>
                    <span class="badge bg-secondary">Cajero: <?= $model->usuario->username ?></span>
                </div>
            </div>
            <div class="card-body p-4">
                <!-- Resumen de Métodos de Pago Externos -->
                <div class="row text-center mb-4 bg-light rounded-3 py-3 mx-1">
                    <div class="col-md-4 border-end">
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Ventas con Tarjeta</small>
                        <h4 class="text-info mb-0 fw-bold">$<?= number_format($model->monto_ventas_tarjeta, 2) ?></h4>
                    </div>
                    <div class="col-md-4 border-end">
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Transferencias / QR</small>
                        <h4 class="text-info mb-0 fw-bold">$<?= number_format($model->monto_ventas_transferencia, 2) ?></h4>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Ventas Totales</small>
                        <h4 class="mb-0 fw-bold">$<?= number_format($model->monto_esperado_efectivo + $model->monto_ventas_tarjeta + $model->monto_ventas_transferencia - $model->monto_apertura, 2) ?></h4>
                    </div>
                </div>

                <!-- Monto Esperado en Efectivo -->
                <div class="p-4 rounded-4 mb-4 border border-2 text-center bg-white shadow-sm" style="border-style: dashed !important;">
                    <h5 class="text-muted mb-1 fw-bold">Efectivo Esperado en Gaveta (Apertura + Ventas)</h5>
                    <h1 class="display-4 fw-bold text-dark">$<?= number_format($esperado, 2) ?></h1>
                </div>

                <?php $form = ActiveForm::begin([
                    'id' => 'form-cerrar-caja', 
                    'onsubmit' => "return confirm('¿Confirma que el arqueo es correcto? La caja se cerrará y no podrá realizar más ventas en este turno.');"
                ]); ?>
                    
                    <div class="row justify-content-center">
                        <div class="col-md-7 mb-4">
                            <?= $form->field($model, 'monto_real_efectivo', [
                                'template' => '{label}<div class="input-group input-group-lg border-2 border-primary shadow-sm"><span class="input-group-text">$</span>{input}</div>{error}',
                                'labelOptions' => ['class' => 'form-label fw-bold h5 text-center w-100 mb-3']
                            ])->textInput([
                                'type' => 'number', 
                                'step' => '0.01', 
                                'class' => 'form-control form-control-lg text-center fw-bold',
                                'id' => 'monto-real',
                                'autofocus' => true,
                                'autocomplete' => 'off',
                                'oninput' => 'calculateDiff()'
                            ])->label('INGRESE EL EFECTIVO TOTAL CONTADO') ?>
                            
                            <div id="diff-container" class="alert mt-3 text-center d-none py-3 shadow-sm rounded-3">
                                <span class="h4 mb-0">Diferencia: <strong id="diff-val">$0.00</strong></span>
                                <div id="status-msg" class="fw-bold mt-2"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                         <?= $form->field($model, 'observaciones')->textarea(['rows' => 3, 'placeholder' => 'Ej: Faltante por entrega de cambio incorrecto, Retiros parciales, etc.']) ?>
                    </div>

                    <div class="text-center mt-4 d-grid">
                        <?= Html::submitButton('<i class="fas fa-lock me-2"></i> FINALIZAR ARQUEO Y CERRAR CAJA', [
                            'class' => 'btn btn-danger btn-lg py-3 fw-bold rounded-3 shadow'
                        ]) ?>
                    </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>

<script>
function calculateDiff() {
    const esperado = parseFloat(<?= $esperado ?>);
    const inputVal = document.getElementById('monto-real').value;
    const real = parseFloat(inputVal || 0);
    const diff = real - esperado;
    
    const container = document.getElementById('diff-container');
    const valDisplay = document.getElementById('diff-val');
    const msgDisplay = document.getElementById('status-msg');
    
    if (inputVal === '') {
        container.classList.add('d-none');
        return;
    }

    container.classList.remove('d-none', 'alert-success', 'alert-danger', 'alert-warning');
    valDisplay.innerText = '$' + diff.toFixed(2);
    
    const icon = document.createElement('i');
    msgDisplay.textContent = '';
    if (Math.abs(diff) < 0.01) {
        container.classList.add('alert-success');
        icon.className = 'fas fa-check-circle';
        msgDisplay.append(icon, ' Caja cuadrada correctamente');
    } else if (diff > 0) {
        container.classList.add('alert-warning');
        icon.className = 'fas fa-exclamation-circle';
        msgDisplay.append(icon, ' Sobrante detectado');
    } else {
        container.classList.add('alert-danger');
        icon.className = 'fas fa-exclamation-triangle';
        msgDisplay.append(icon, ' Faltante detectado');
    }
}
</script>
