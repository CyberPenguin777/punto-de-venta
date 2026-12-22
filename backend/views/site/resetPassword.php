<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \frontend\models\ResetPasswordForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Restablecer contraseña';
?>

<div id="login-screen">
    <div class="editorial-card login-container">
        <div class="login-header">
            <!-- Logo personalizado: descomenta la siguiente línea y coloca tu archivo en backend/web/img/logos/logo.svg -->
            <!-- <img src="<?= Yii::getAlias('@web') ?>/img/logos/logo.svg" alt="Logo del negocio" style="max-width: 160px; width: 100%; height: auto; margin-bottom: 10px;"> -->
            <div style="font-size: 36px; color: var(--pos-primary); margin-bottom: 8px;"><i class="fas fa-store"></i></div>
            <h1 class="font-editorial mb-2" style="color: var(--pos-text); font-size: 1.35rem;">Nueva contraseña</h1>
            <p class="small mb-3" style="color: var(--pos-text-muted); line-height: 1.4; text-wrap: balance;">Ingresar la nueva contraseña a continuación.</p>
        </div>

        <?php $form = ActiveForm::begin(['id' => 'reset-password-form']); ?>

            <div class="form-group mb-3">
                <label class="login-label">Nueva contraseña</label>
                <div class="mb-2">
                    <small style="font-size: 0.72rem; color: var(--pos-text-muted);">
                        Mínimo 8 caracteres, 1 mayúscula y 1 número.
                    </small>
                </div>
                <?= $form->field($model, 'password', [
                    'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"17\" height=\"17\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"11\" width=\"18\" height=\"11\" rx=\"2\" ry=\"2\"></rect><path d=\"M7 11V7a5 5 0 0 1 10 0v4\"></path></svg></span>\n<span class=\"toggle-password input-icon-right\"><svg class=\"eye-icon\" xmlns=\"http://www.w3.org/2000/svg\" width=\"17\" height=\"17\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z\"></path><circle cx=\"12\" cy=\"12\" r=\"3\"></circle></svg><svg class=\"eye-off-icon\" xmlns=\"http://www.w3.org/2000/svg\" width=\"17\" height=\"17\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" style=\"display: none;\"><path d=\"M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24\"></path><line x1=\"1\" y1=\"1\" x2=\"23\" y2=\"23\"></line></svg></span>\n</div>\n{error}"
                ])->passwordInput(['placeholder' => 'Contraseña', 'class' => 'form-control editorial-input', 'id' => 'reset-password-input', 'autofocus' => true])->label(false) ?>
            </div>

            <div class="form-group mb-2">
                <?= Html::submitButton('Guardar contraseña', ['class' => 'btn btn-editorial-primary w-100 py-2']) ?>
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
.login-label { display: block; margin-bottom: 0.2rem; font-size: 0.82rem; font-weight: 500; color: var(--pos-text); }
.input-with-icon { position: relative; }
.input-icon-left { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); z-index: 10; pointer-events: none; display: flex; align-items: center; justify-content: center; color: var(--pos-text-muted); }
.input-icon-right { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); z-index: 10; pointer-events: auto; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--pos-text-muted); transition: color 120ms ease-out; }
.input-icon-right:hover { color: var(--pos-text); }
.editorial-input {
    width: 100%; padding: 9px 40px 9px 40px !important; border: 1px solid var(--pos-border-strong);
    border-radius: var(--pos-radius-md); background: var(--pos-surface); color: var(--pos-text); font-size: 0.925rem;
}
.editorial-input:focus { outline: none; border-color: var(--pos-primary); box-shadow: 0 0 0 3px var(--pos-primary-soft); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var togglePassword = document.querySelector('.toggle-password');
    if (togglePassword) {
        togglePassword.addEventListener('click', function() {
            var eyeIcon = this.querySelector('.eye-icon');
            var eyeOffIcon = this.querySelector('.eye-off-icon');
            var input = document.getElementById('reset-password-input');
            if (input.getAttribute('type') === 'password') {
                input.setAttribute('type', 'text');
                if(eyeIcon) eyeIcon.style.display = 'none';
                if(eyeOffIcon) eyeOffIcon.style.display = 'block';
            } else {
                input.setAttribute('type', 'password');
                if(eyeIcon) eyeIcon.style.display = 'block';
                if(eyeOffIcon) eyeOffIcon.style.display = 'none';
            }
        });
    }
});
</script>
