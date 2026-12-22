<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \backend\models\SetupForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Inicialización del sistema';
?>

<div id="setup-screen">
    <div class="editorial-card setup-container">
        <div class="setup-header">
            <!-- Logo personalizado: descomenta la siguiente línea y coloca tu archivo en backend/web/img/logos/logo.svg -->
            <!-- <img src="<?= Yii::getAlias('@web') ?>/img/logos/logo.svg" alt="Logo del negocio" style="max-width: 120px; width: 100%; height: auto; margin-bottom: 8px;"> -->
            <div style="font-size: 34px; color: var(--pos-primary); margin-bottom: 8px;"><i class="fas fa-store"></i></div>
            <h1 class="font-editorial">Asistente de inicialización</h1>
            <p>Crear la cuenta del administrador para activar el punto de venta.</p>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'setup-form',
            'enableClientValidation' => true,
            'validateOnType' => true,
            'validateOnChange' => true,
            'options' => ['autocomplete' => 'new-password']
        ]); ?>

            <div class="row">
                <div class="col-md-12 form-group mb-2">
                    <label class="form-label">Nombres</label>
                    <?= $form->field($model, 'nombres', [
                        'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\"></path><circle cx=\"12\" cy=\"7\" r=\"4\"></circle></svg></span>\n</div>\n{error}"
                    ])->textInput(['placeholder' => 'Ejemplo: Juan Carlos', 'autofocus' => true, 'class' => 'form-control editorial-input', 'autocomplete' => 'new-password'])->label(false) ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group mb-2">
                    <label class="form-label">Apellido paterno</label>
                    <?= $form->field($model, 'apellido_paterno', [
                        'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\"></path></svg></span>\n</div>\n{error}"
                    ])->textInput(['placeholder' => 'Paterno', 'class' => 'form-control editorial-input', 'autocomplete' => 'new-password'])->label(false) ?>
                </div>

                <div class="col-md-6 form-group mb-2">
                    <label class="form-label">Apellido materno</label>
                    <?= $form->field($model, 'apellido_materno', [
                        'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\"></path></svg></span>\n</div>\n{error}"
                    ])->textInput(['placeholder' => 'Materno', 'class' => 'form-control editorial-input', 'autocomplete' => 'new-password'])->label(false) ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group mb-2">
                    <label class="form-label">Usuario de acceso</label>
                    <?= $form->field($model, 'username', [
                        'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z\"></path><line x1=\"7\" y1=\"7\" x2=\"7.01\" y2=\"7\"></line></svg></span>\n</div>\n{error}"
                    ])->textInput(['placeholder' => 'admin', 'class' => 'form-control editorial-input', 'autocomplete' => 'new-password'])->label(false) ?>
                </div>

                <div class="col-md-6 form-group mb-2">
                    <label class="form-label">Correo electrónico</label>
                    <?= $form->field($model, 'email', [
                        'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z\"></path><polyline points=\"22,6 12,13 2,6\"></polyline></svg></span>\n</div>\n{error}"
                    ])->textInput(['placeholder' => 'admin@ejemplo.com', 'class' => 'form-control editorial-input', 'autocomplete' => 'new-password'])->label(false) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6 form-group mb-2">
                    <label class="form-label">Contraseña de acceso</label>
                    <?= $form->field($model, 'password', [
                        'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"11\" width=\"18\" height=\"11\" rx=\"2\" ry=\"2\"></rect><path d=\"M7 11V7a5 5 0 0 1 10 0v4\"></path></svg></span>\n<span class=\"toggle-password input-icon-right\"><svg class=\"eye-icon\" xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z\"></path><circle cx=\"12\" cy=\"12\" r=\"3\"></circle></svg><svg class=\"eye-off-icon\" xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" style=\"display: none;\"><path d=\"M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24\"></path><line x1=\"1\" y1=\"1\" x2=\"23\" y2=\"23\"></line></svg></span>\n</div>\n{error}"
                    ])->passwordInput(['placeholder' => 'Contraseña', 'class' => 'form-control editorial-input', 'id' => 'setup-password', 'autocomplete' => 'new-password'])->label(false) ?>
                    <div id="password-min-hint" data-min="<?= (int)(Yii::$app->params['user.passwordMinLength'] ?? 6) ?>" style="font-size: 0.72rem; color: var(--pos-text-muted); text-align: left; margin-top: 3px;">
                        Mín. <?= (int)(Yii::$app->params['user.passwordMinLength'] ?? 6) ?> caracteres.
                    </div>
                </div>
                <div class="col-md-6 form-group mb-2">
                    <label class="form-label">Repetir contraseña</label>
                    <?= $form->field($model, 'password_repeat', [
                        'template' => "<div class=\"input-with-icon\">\n{input}\n<span class=\"input-icon-left\"><svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"11\" width=\"18\" height=\"11\" rx=\"2\" ry=\"2\"></rect><path d=\"M7 11V7a5 5 0 0 1 10 0v4\"></path></svg></span>\n<span class=\"toggle-password-repeat input-icon-right\"><svg class=\"eye-icon-repeat\" xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z\"></path><circle cx=\"12\" cy=\"12\" r=\"3\"></circle></svg><svg class=\"eye-off-icon-repeat\" xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" style=\"display: none;\"><path d=\"M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24\"></path><line x1=\"1\" y1=\"1\" x2=\"23\" y2=\"23\"></line></svg></span>\n</div>\n{error}"
                    ])->passwordInput(['placeholder' => 'Contraseña', 'class' => 'form-control editorial-input', 'id' => 'setup-password-repeat', 'autocomplete' => 'new-password'])->label(false) ?>
                </div>
            </div>

            <div class="form-group mb-1">
                <?= Html::submitButton('Inicializar y entrar al sistema', ['class' => 'btn btn-editorial-primary w-100 py-2', 'name' => 'setup-button']) ?>
            </div>

        <?php ActiveForm::end(); ?>

        <div class="text-center mt-3" style="color: var(--pos-text-muted); font-size: 0.75rem;">
            <p class="mb-0">&copy; 2026 Punto de venta</p>
        </div>
    </div>
</div>

<style>
body { margin: 0; padding: 0; box-sizing: border-box; min-height: 100vh; background: var(--pos-bg); overflow-y: auto !important; }
#setup-screen {
    width: 100%; min-height: 100vh; min-height: 100dvh;
    display: flex; justify-content: center; align-items: center;
    padding: 1.5rem 1rem;
}
.setup-container {
    padding: 1.75rem 2rem; width: 100%; max-width: 520px;
}
.setup-header { text-align: center; margin-bottom: 1.25rem; }
.setup-header h1 { font-size: 1.45rem; font-weight: 600; color: var(--pos-text); margin: 0 0 4px; }
.setup-header p { font-size: 0.85rem; color: var(--pos-text-muted); margin: 0; text-wrap: balance; }
.form-label { display: block; margin-bottom: 0.25rem; font-size: 0.8rem; font-weight: 500; color: var(--pos-text); }
.input-with-icon { position: relative; }
.input-icon-left { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); z-index: 10; pointer-events: none; display: flex; align-items: center; justify-content: center; color: var(--pos-text-muted); }
.input-icon-right { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); z-index: 10; pointer-events: auto; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--pos-text-muted); transition: color 120ms ease-out; }
.input-icon-right:hover { color: var(--pos-text); }
.editorial-input {
    width: 100%; padding: 8px 36px 8px 36px !important; border: 1px solid var(--pos-border-strong);
    border-radius: var(--pos-radius-md); background: var(--pos-surface); color: var(--pos-text);
    font-size: 0.88rem; height: 38px;
}
.editorial-input:focus { outline: none; border-color: var(--pos-primary); box-shadow: 0 0 0 3px var(--pos-primary-soft); }
.editorial-input.is-invalid { border-color: var(--pos-danger) !important; }
.invalid-feedback { font-size: 0.72rem; margin-top: 2px; color: var(--pos-danger); text-align: left; display: block; }
div[id^="yii-debug-"] { display: none !important; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var passwordInput = document.getElementById('setup-password');
    var passwordMinHint = document.getElementById('password-min-hint');
    if (passwordInput && passwordMinHint) {
        var minLen = parseInt(passwordMinHint.getAttribute('data-min'), 10) || 6;
        var updateHint = function() {
            passwordMinHint.style.display = passwordInput.value.length >= minLen ? 'none' : 'block';
        };
        passwordInput.addEventListener('input', updateHint);
        updateHint();
    }

    var togglePassword = document.querySelector('.toggle-password');
    if (togglePassword) {
        togglePassword.addEventListener('click', function() {
            var eyeIcon = this.querySelector('.eye-icon');
            var eyeOffIcon = this.querySelector('.eye-off-icon');
            var input = document.getElementById('setup-password');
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

    var togglePasswordRepeat = document.querySelector('.toggle-password-repeat');
    if (togglePasswordRepeat) {
        togglePasswordRepeat.addEventListener('click', function() {
            var eyeIcon = this.querySelector('.eye-icon-repeat');
            var eyeOffIcon = this.querySelector('.eye-off-icon-repeat');
            var input = document.getElementById('setup-password-repeat');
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

    // Filtrar físicamente números en nombres y apellidos en tiempo real y aplicar Smart Title Case
    var nameInputs = document.querySelectorAll('#setupform-nombres, #setupform-apellido_paterno, #setupform-apellido_materno');
    nameInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            var start = this.selectionStart;
            var end = this.selectionEnd;
            var originalValue = this.value;
            
            // 1. Limpieza base: Quitar números inmediatamente
            var newValue = originalValue.replace(/[0-9]/g, '');
            
            // 2. Quitar caracteres extraños al inicio (excepto letras y espacios)
            newValue = newValue.replace(/^[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+/, '');
            
            // 3. Colapsar múltiples espacios
            newValue = newValue.replace(/\s+/g, ' ');

            if (newValue.length > 0) {
                // Smart Title Case para nombres en español (Extraído de main.php)
                var particles = ['de', 'del', 'la', 'las', 'lo', 'los', 'y', 'e', 'u'];
                var words = newValue.toLowerCase().split(' ');
                
                newValue = words.map(function(word, index) {
                    if (word.length === 0) return '';
                    // Si es la única palabra, capitalizar
                    if (words.length === 1) {
                        return word.charAt(0).toUpperCase() + word.slice(1);
                    }
                    // La última palabra siempre se capitaliza
                    if (index === words.length - 1 && word.length > 1) {
                        return word.charAt(0).toUpperCase() + word.slice(1);
                    }
                    // Primera palabra se capitaliza solo si NO es una partícula
                    if (index === 0) {
                        return particles.includes(word) ? word : (word.charAt(0).toUpperCase() + word.slice(1));
                    }
                    // Palabras intermedias se capitalizan solo si NO son partículas
                    return particles.includes(word) ? word : (word.charAt(0).toUpperCase() + word.slice(1));
                }).join(' ');
            }
            
            if (originalValue !== newValue) {
                this.value = newValue;
                // Mantener el cursor exactamente en su posición restando la diferencia si se filtró un número
                var diff = originalValue.length - newValue.length;
                this.setSelectionRange(start - diff, end - diff);
            }
        });
    });
});
</script>
