<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \frontend\models\PasswordResetRequestForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Recuperar contraseña';
?>

<div id="login-screen">
    <div class="editorial-card login-container">
        <div class="login-header">
            <!-- Logo personalizado: descomenta la siguiente línea y coloca tu archivo en backend/web/img/logos/logo.svg -->
            <!-- <img src="<?= Yii::getAlias('@web') ?>/img/logos/logo.svg" alt="Logo del negocio" style="max-width: 160px; width: 100%; height: auto; margin-bottom: 10px;"> -->
            <div style="font-size: 36px; color: var(--pos-primary); margin-bottom: 8px;"><i class="fas fa-store"></i></div>
            <h1 class="font-editorial mb-2" style="color: var(--pos-text); font-size: 1.35rem;">Recuperar contraseña</h1>
            <p class="small mb-4" style="color: var(--pos-text-muted); line-height: 1.4; text-wrap: balance;">Ingresar el correo electrónico registrado para recibir las instrucciones.</p>
        </div>

        <?php $form = ActiveForm::begin(['id' => 'request-password-reset-form']); ?>

            <div class="form-group mb-3">
                <label class="login-label">Correo electrónico</label>
                <?= $form->field($model, 'email', [
                    'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"17\" height=\"17\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z\"></path><polyline points=\"22,6 12,13 2,6\"></polyline></svg></span>\n</div>\n{error}"
                ])->textInput(['placeholder' => 'correo@ejemplo.com', 'class' => 'form-control editorial-input'])->label(false) ?>
            </div>

            <div class="form-group mb-2">
                <?= Html::submitButton('Enviar instrucciones', ['class' => 'btn btn-editorial-primary w-100 py-2']) ?>
            </div>

            <div class="text-center mt-3">
                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Volver al inicio de sesión', ['login'], ['class' => 'text-decoration-none small', 'style' => 'color: var(--pos-text-muted);']) ?>
            </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

<style>
body { margin: 0; padding: 0; box-sizing: border-box; overflow: hidden; }
#login-screen {
    position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; height: 100dvh;
    display: flex; justify-content: center; align-items: center;
    background: var(--pos-bg); z-index: 9999; padding: 1rem;
}
.login-container { padding: 2rem; width: 100%; max-width: 380px; }
.login-header { text-align: center; }
.login-label { display: block; margin-bottom: 0.3rem; font-size: 0.82rem; font-weight: 500; color: var(--pos-text); }
.input-with-icon { position: relative; }
.input-icon-left { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); z-index: 10; pointer-events: none; display: flex; align-items: center; justify-content: center; color: var(--pos-text-muted); }
.editorial-input {
    width: 100%; padding: 9px 14px 9px 40px !important; border: 1px solid var(--pos-border-strong);
    border-radius: var(--pos-radius-md); background: var(--pos-surface); color: var(--pos-text); font-size: 0.925rem;
}
.editorial-input:focus { outline: none; border-color: var(--pos-primary); box-shadow: 0 0 0 3px var(--pos-primary-soft); }
</style>
