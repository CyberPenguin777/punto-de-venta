<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\ArrayHelper;

/** @var yii\web\View $this */
/** @var common\models\Usuario $model */
/** @var yii\bootstrap5\ActiveForm $form */

$auth = Yii::$app->authManager;
// Solo Administrador y Cajero
$availableRoles = ['Administrador', 'Cajero'];
$allRoles = ArrayHelper::map($auth->getRoles(), 'name', 'name');
// Filtrar para mostrar solo los permitidos
$allRoles = array_intersect_key($allRoles, array_flip($availableRoles));

$userRoles = ArrayHelper::getColumn($auth->getRolesByUser($model->id), 'name');

$isOwnProfile = ($model->id == Yii::$app->user->id);
$isEditingOther = (!$model->isNewRecord && !$isOwnProfile);
$isAdminUser = Yii::$app->user->can('Administrador') || Yii::$app->user->can('SuperAdmin');
$canEditRealName = $model->isNewRecord || $isAdminUser;
?>

<style>
    .user-form-container {
        max-width: 900px;
        margin: 4px auto 24px;
        overflow: hidden;
        user-select: none;
    }
    .user-form-container .form-header {
        background: var(--pos-surface);
        padding: 16px 24px;
        border-bottom: 1px solid var(--pos-border);
    }
    .user-form-container .form-body {
        padding: 24px;
    }
    .role-checklist {
        display: flex;
        flex-wrap: wrap;
        gap: 24px;
        background: var(--pos-surface-low);
        padding: 14px 18px;
        border-radius: var(--pos-radius-md);
        border: 1px solid var(--pos-border);
    }
    .user-form-container .form-check-input {
        width: 18px !important;
        height: 18px !important;
        min-width: 18px !important;
        min-height: 18px !important;
        margin: 0 !important;
        border: 1.5px solid var(--pos-border-strong);
        border-radius: 50% !important;
        cursor: pointer;
        appearance: none;
        background-color: var(--pos-surface);
        display: inline-block;
        vertical-align: middle;
        padding: 0 !important;
    }
    .user-form-container .form-check-input:checked {
        background-color: var(--pos-primary) !important;
        border-color: var(--pos-primary) !important;
        background-image: none !important;
        box-shadow: 0 0 0 3px var(--pos-primary-soft);
    }
    .pointer-none { pointer-events: none; }
    .opacity-75 { opacity: 0.75; }
    .user-form-container .form-label {
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--pos-text);
        margin-bottom: 0.35rem;
    }
    .user-form-container .form-control {
        border-color: var(--pos-border-strong);
        background: var(--pos-surface);
        color: var(--pos-text);
        border-radius: var(--pos-radius-md);
    }
</style>

<div class="editorial-card user-form-container">
    <div class="form-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <?= \backend\components\AppBackButton::widget(['url' => ['index']]) ?>
            <div>
                <h1 class="font-editorial mb-0" style="font-size: 1.45rem; color: var(--pos-text);"><?= $model->isNewRecord ? 'Crear nuevo usuario' : 'Actualizar perfil' ?></h1>
                <p class="small mb-0" style="color: var(--pos-text-muted);">Gestión de accesos y permisos</p>
            </div>
        </div>
    </div>

    <div class="form-body">
        <?php $form = ActiveForm::begin([
            'id' => 'user-form',
            'enableClientValidation' => true,
            'options' => ['autocomplete' => 'off']
        ]); ?>

        <!-- SECCIÓN DE IDENTIDAD -->
        <div class="mb-4 p-3 p-md-4 rounded" style="background: var(--pos-surface-low); border: 1px solid var(--pos-border);">
            <h2 class="mb-3" style="font-size: 0.95rem; font-weight: 600; color: var(--pos-text);">Identidad del personal</h2>

            <div class="row g-3">
                <div class="col-md-4">
                    <?= $form->field($model, 'nombres')->textInput([
                        'readonly' => !$canEditRealName,
                        'class' => 'form-control' . (!$canEditRealName ? ' border-0 pointer-none opacity-75' : ''),
                        'style' => !$canEditRealName ? 'user-select: none; background: var(--pos-surface-med);' : '',
                    ]) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'apellido_paterno')->textInput([
                        'readonly' => !$canEditRealName,
                        'class' => 'form-control' . (!$canEditRealName ? ' border-0 pointer-none opacity-75' : ''),
                        'style' => !$canEditRealName ? 'user-select: none; background: var(--pos-surface-med);' : '',
                    ]) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'apellido_materno')->textInput([
                        'readonly' => !$canEditRealName,
                        'class' => 'form-control' . (!$canEditRealName ? ' border-0 pointer-none opacity-75' : ''),
                        'style' => !$canEditRealName ? 'user-select: none; background: var(--pos-surface-med);' : '',
                    ]) ?>
                </div>
            </div>
        </div>

        <?php if (!$isEditingOther): ?>
            <?php if ($model->isNewRecord): ?>
                <div class="p-3 rounded mb-4 small" style="background: var(--pos-warning-soft); border: 1px solid var(--pos-warning); color: var(--pos-warning);">
                    <strong>Aviso de acceso:</strong> el usuario de acceso no se podrá cambiar después. El nombre real sí podrá corregirse.
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <?= $form->field($model, 'username')->textInput([
                        'maxlength' => true,
                        'readonly' => !$model->isNewRecord,
                        'class' => 'form-control font-tabular' . (!$model->isNewRecord ? ' opacity-75' : ''),
                        'style' => !$model->isNewRecord ? 'user-select: none; pointer-events: none; background: var(--pos-surface-low);' : '',
                    ]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'email')->textInput([
                        'maxlength' => true,
                        'class' => 'form-control',
                        'autocomplete' => 'new-password'
                    ]) ?>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <?= $form->field($model, 'password')->passwordInput([
                        'class' => 'form-control',
                        'placeholder' => 'Introducir contraseña',
                        'id' => 'password-field',
                        'value' => '',
                        'autocomplete' => 'new-password'
                    ])->label('Contraseña ' . ($model->isNewRecord ? '<span style="color: var(--pos-danger);">*</span>' : '<span class="small fw-normal" style="color: var(--pos-text-muted);">(opcional)</span>')) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'password_repeat')->passwordInput([
                        'class' => 'form-control',
                        'placeholder' => 'Repetir contraseña',
                        'id' => 'password-repeat-field',
                        'value' => '',
                        'autocomplete' => 'new-password'
                    ])->label('Repetir contraseña ' . ($model->isNewRecord ? '<span style="color: var(--pos-danger);">*</span>' : '')) ?>
                </div>
            </div>
        <?php else: ?>
            <div class="p-3 rounded mb-4 small" style="background: var(--pos-surface-low); border: 1px solid var(--pos-border); color: var(--pos-text-muted);">
                <strong style="color: var(--pos-text);">Privacidad de acceso activada:</strong> como administrador solo se puede gestionar el rol de este usuario, no ver ni modificar su contraseña personal.
            </div>
        <?php endif; ?>

        <?php if (!$isOwnProfile): ?>
            <div class="mb-4">
                <label class="form-label mb-2 d-block">Asignación de rol</label>
                <div class="role-checklist">
                    <?php foreach ($allRoles as $roleName): ?>
                        <div class="form-check d-flex align-items-center gap-2 m-0 p-0">
                            <input class="form-check-input" type="radio" name="Role" value="<?= Html::encode($roleName) ?>" id="role-<?= Html::encode($roleName) ?>" <?= in_array($roleName, $userRoles) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-medium" style="color: var(--pos-text); cursor: pointer;" for="role-<?= Html::encode($roleName) ?>">
                                <?= Html::encode($roleName) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="mb-4">
                <label class="form-label mb-2 d-block">Rol actual</label>
                <?php
                $roleLabel = 'Cajero';
                $pillClass = 'editorial-pill-neutral';
                if (in_array('SuperAdmin', $userRoles)) {
                    $roleLabel = 'Super administrador';
                    $pillClass = 'editorial-pill-danger';
                } elseif (in_array('Administrador', $userRoles)) {
                    $roleLabel = 'Administrador';
                    $pillClass = 'editorial-pill-danger';
                }
                ?>
                <span class="editorial-pill <?= $pillClass ?>"><?= Html::encode($roleLabel) ?></span>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-end gap-2 pt-3" style="border-top: 1px solid var(--pos-border);">
            <?= Html::a('Cancelar', ['index'], [
                'class' => 'btn btn-editorial-neutral px-4 py-2',
                'id' => 'cancel-btn'
            ]) ?>
            <?= Html::submitButton($model->isNewRecord ? 'Crear usuario' : 'Guardar cambios', [
                'class' => 'btn btn-editorial-primary px-4 py-2'
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>


<?php
$usernameSafe = Html::encode(Yii::$app->user->identity->username ?? '');
$isAdminUser = Yii::$app->user->can('Administrador') || Yii::$app->user->can('SuperAdmin');
$activeUserLabel = $isAdminUser ? 'Administrador activo' : 'Usuario activo';

$js = <<<JS
$('#user-form').on('beforeSubmit', function(e) {
    Swal.fire({
        title: 'Autorización de seguridad',
        html: `
            <div class="text-start mb-2" style="user-select: none;">
                <p class="small mb-3" style="color: var(--pos-text-muted);">Esta operación requiere validación de identidad.</p>
                <div class="p-3 rounded border mb-3" style="background: var(--pos-surface-low); border-color: var(--pos-border) !important;">
                    <span class="d-block small mb-1" style="color: var(--pos-text-muted);">$activeUserLabel</span>
                    <span class="fw-semibold font-tabular" style="color: var(--pos-text);">$usernameSafe</span>
                </div>
                <p class="small mb-2 fw-medium">Confirmar contraseña para autorizar:</p>
                <input type="password" id="admin-pass-1" class="form-control mb-2" placeholder="Contraseña actual" autofocus>
                <input type="password" id="admin-pass-2" class="form-control" placeholder="Confirmar contraseña">
                <div id="swal-error-msg" class="small mt-2 d-none" style="color: var(--pos-danger);">Las contraseñas no coinciden.</div>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        allowOutsideClick: false,
        confirmButtonColor: '#57615C',
        cancelButtonColor: '#57615C',
        confirmButtonText: 'Autorizar y guardar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-sm btn-editorial-primary px-3 py-2 ms-2',
            cancelButton: 'btn btn-sm btn-editorial-neutral px-3 py-2 me-2'
        },
        buttonsStyling: false,
        preConfirm: () => {
            const p1 = document.getElementById('admin-pass-1').value;
            const p2 = document.getElementById('admin-pass-2').value;
            const error = document.getElementById('swal-error-msg');

            if (!p1 || !p2) {
                Swal.showValidationMessage('Completar ambos campos');
                return false;
            }
            if (p1 !== p2) {
                error.classList.remove('d-none');
                return false;
            }
            return p1;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Procesando...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $('<input>').attr({
                type: 'hidden',
                name: 'admin_password_confirm',
                value: result.value
            }).appendTo('#user-form');

            $('#user-form').off('beforeSubmit').submit();
        }
    });

    return false;
});
JS;
$this->registerJs($js);
?>
