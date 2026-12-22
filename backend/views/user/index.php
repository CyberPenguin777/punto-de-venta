<?php

use yii\helpers\Html;
use yii\grid\GridView;

$this->registerJsFile('@web/js/sweetalert2.all.min.js', ['position' => \yii\web\View::POS_HEAD]);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Usuarios';
?>

<style>
    .user-index {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 20px;
        user-select: none;
    }
    .user-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.25rem;
    }
    .user-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0;
        letter-spacing: -0.01em;
    }
</style>

<div class="user-index">

    <div class="user-header">
        <h1 class="font-editorial">Usuarios</h1>
        <?= Html::a('<i class="fas fa-user-plus me-1"></i> Nuevo usuario', ['create'], ['class' => 'btn btn-sm btn-editorial-primary px-3 py-2']) ?>
    </div>

    <div class="editorial-card overflow-hidden">
        <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'summary' => false,
                'tableOptions' => ['class' => 'table editorial-table align-middle mb-0'],
                'columns' => [
                    [
                        'label' => 'Personal',
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start fw-medium'],
                        'value' => function($model) {
                            return trim($model->nombres . ' ' . $model->apellido_paterno . ' ' . $model->apellido_materno);
                        }
                    ],
                    [
                        'attribute' => 'username',
                        'label' => 'Usuario',
                        'enableSorting' => false,
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start font-tabular fw-medium'],
                    ],
                    [
                        'attribute' => 'email',
                        'label' => 'Correo electrónico',
                        'enableSorting' => false,
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start small', 'style' => 'color: var(--pos-text-muted);'],
                        'format' => 'email',
                    ],
                    [
                        'label' => 'Rol asignado',
                        'headerOptions' => ['class' => 'text-center', 'style' => 'width: 140px;'],
                        'contentOptions' => ['class' => 'text-center'],
                        'format' => 'raw',
                        'value' => function($model) {
                            $auth = Yii::$app->authManager;
                            $roles = $auth->getRolesByUser($model->id);

                            if (isset($roles['SuperAdmin']) || isset($roles['Administrador'])) {
                                return Html::tag('span', 'Administrador', ['class' => 'editorial-pill editorial-pill-danger']);
                            }

                            if (isset($roles['Cajero'])) {
                                return Html::tag('span', 'Cajero', ['class' => 'editorial-pill editorial-pill-neutral']);
                            }

                            $html = '';
                            foreach ($roles as $role) {
                                $pillClass = ($role->name === 'SuperAdmin' || $role->name === 'Administrador') ? 'editorial-pill-danger' : 'editorial-pill-neutral';
                                $html .= Html::tag('span', Html::encode($role->name === 'SuperAdmin' ? 'Administrador' : $role->name), ['class' => 'editorial-pill ' . $pillClass]);
                            }
                            return $html ?: '<span class="small" style="color: var(--pos-text-muted);">Sin rol</span>';
                        }
                    ],
                    [
                        'attribute' => 'status',
                        'label' => 'Estado',
                        'enableSorting' => false,
                        'headerOptions' => ['class' => 'text-center', 'style' => 'width: 110px;'],
                        'contentOptions' => ['class' => 'text-center'],
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->status === 10
                                ? '<span class="editorial-pill editorial-pill-success">Activo</span>'
                                : '<span class="editorial-pill editorial-pill-neutral">Inactivo</span>';
                        }
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Acciones',
                        'headerOptions' => ['class' => 'text-end', 'style' => 'min-width: 180px;'],
                        'contentOptions' => ['class' => 'text-end text-nowrap'],
                        'template' => '{update} {delete}',
                        'buttons' => [
                            'update' => function($url, $model) {
                                $auth = Yii::$app->authManager;
                                $targetRoles = $auth->getRolesByUser($model->id);
                                $isTargetAdmin = isset($targetRoles['Administrador']) || isset($targetRoles['SuperAdmin']);

                                $canEdit = false;
                                $isOwnProfile = ($model->id == Yii::$app->user->id);

                                if ($isOwnProfile) {
                                    return Html::a('<i class="fas fa-user-edit me-1"></i> Mi perfil', $url, [
                                        'class' => 'btn btn-sm btn-editorial-primary px-3',
                                    ]);
                                }

                                if (Yii::$app->user->can('SuperAdmin')) {
                                    $canEdit = true;
                                } elseif (Yii::$app->user->can('Administrador') && !$isTargetAdmin) {
                                    $canEdit = true;
                                }

                                if ($canEdit) {
                                    return Html::a('<i class="fas fa-edit me-1"></i> Editar', $url, [
                                        'class' => 'btn btn-sm btn-editorial-neutral px-3',
                                    ]);
                                }

                                return '<span class="small" style="color: var(--pos-text-muted);">Solo lectura</span>';
                            },
                            'delete' => function($url, $model) {
                                $auth = Yii::$app->authManager;
                                $targetRoles = $auth->getRolesByUser($model->id);
                                $isTargetAdmin = isset($targetRoles['Administrador']) || isset($targetRoles['SuperAdmin']);

                                if (Yii::$app->user->can('Administrador') && !Yii::$app->user->can('SuperAdmin') && $isTargetAdmin) {
                                    return '';
                                }

                                if ($model->id != Yii::$app->user->id) {
                                    $isActive = $model->status === 10;
                                    $icon = $isActive ? 'fas fa-user-slash' : 'fas fa-user-check';
                                    $class = $isActive ? 'btn-editorial-danger' : 'btn-editorial-success';
                                    $title = $isActive ? 'Desactivar usuario' : 'Activar usuario';

                                    return Html::a('<i class="' . $icon . '"></i>', $url, [
                                        'class' => 'btn btn-sm ' . $class . ' ms-1 btn-status-confirm',
                                        'title' => $title,
                                        'data-username' => $model->username,
                                        'data-action-text' => $isActive ? 'desactivar' : 'activar',
                                        'data-confirm-text' => $isActive ? 'Confirmar y desactivar' : 'Confirmar y activar',
                                    ]);
                                }
                                return '';
                            }
                        ]
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>

<?php
$js = <<<JS
function escapeHtmlUser(str) {
    return String(str ?? '').replace(/[&<>"']/g, function(ch) {
        return ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'})[ch];
    });
}

$('.btn-status-confirm').on('click', function(e) {
    e.preventDefault();
    const url = $(this).attr('href');
    const username = escapeHtmlUser($(this).data('username'));
    const actionText = escapeHtmlUser($(this).data('action-text'));
    const confirmBtnText = $(this).data('confirm-text');
    const isDeactivate = $(this).data('action-text') === 'desactivar';

    Swal.fire({
        title: 'Autorización de seguridad',
        html: `
            <div class="text-start mb-2" style="user-select: none;">
                <p class="small mb-3" style="color: var(--pos-text-muted);">Se va a <b>\${actionText}</b> al usuario <b>\${username}</b>.</p>
                <div class="p-3 rounded border" style="background: var(--pos-surface-low); border-color: var(--pos-border) !important;">
                    <p class="small mb-2 fw-medium">Confirmar la contraseña de administrador:</p>
                    <input type="password" id="swal-pass1" class="form-control mb-2" placeholder="Contraseña">
                    <input type="password" id="swal-pass2" class="form-control" placeholder="Confirmar contraseña">
                    <div id="swal-error" class="small mt-2 d-none" style="color: var(--pos-danger);">Las contraseñas no coinciden.</div>
                </div>
            </div>
        `,
        icon: isDeactivate ? 'warning' : 'info',
        showCancelButton: true,
        allowOutsideClick: false,
        confirmButtonColor: isDeactivate ? '#9F403D' : '#006C4A',
        cancelButtonColor: '#57615C',
        confirmButtonText: confirmBtnText,
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-sm ' + (isDeactivate ? 'btn-editorial-danger' : 'btn-editorial-success') + ' px-3 py-2 ms-2',
            cancelButton: 'btn btn-sm btn-editorial-neutral px-3 py-2 me-2'
        },
        buttonsStyling: false,
        preConfirm: () => {
            const p1 = document.getElementById('swal-pass1').value;
            const p2 = document.getElementById('swal-pass2').value;
            const errorDiv = document.getElementById('swal-error');

            if (!p1 || !p2) {
                Swal.showValidationMessage('Completar ambos campos');
                return false;
            }
            if (p1 !== p2) {
                errorDiv.classList.remove('d-none');
                return false;
            }
            return { password: p1 };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Procesando...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.post(url, { confirm_password: result.value.password }, function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Operación exitosa',
                        text: response.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Error de autorización',
                        text: response.message,
                        icon: 'error',
                        confirmButtonColor: '#57615C'
                    });
                }
            });
        }
    });
});
JS;
$this->registerJs($js);
?>
