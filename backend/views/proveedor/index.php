<?php

use yii\helpers\Html;
use yii\grid\GridView;

$this->registerJsFile('@web/js/sweetalert2.all.min.js', ['position' => \yii\web\View::POS_HEAD]);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Proveedores';
?>
<style>
    .proveedor-index {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 20px;
        user-select: none;
    }
    .proveedor-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.25rem;
    }
    .proveedor-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0;
        letter-spacing: -0.01em;
    }
</style>

<div class="proveedor-index">

    <div class="proveedor-header">
        <h1 class="font-editorial">Proveedores</h1>
        <?= Html::a('<i class="fas fa-plus me-1"></i> Nuevo proveedor', ['create'], ['class' => 'btn btn-sm btn-editorial-primary px-3 py-2']) ?>
    </div>

    <div class="editorial-card overflow-hidden">
        <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'summary' => false,
                'tableOptions' => ['class' => 'table editorial-table align-middle mb-0'],
                'columns' => [
                    [
                        'attribute' => 'rfc',
                        'label' => 'RFC / Identificación',
                        'enableSorting' => false,
                        'format' => 'raw',
                        'headerOptions' => ['class' => 'text-start', 'style' => 'width: 210px;'],
                        'contentOptions' => ['class' => 'text-start'],
                        'value' => function($model) {
                            if ($model->rfc === 'XAXX010101000') {
                                return '<span class="font-tabular" style="color: var(--pos-text-muted);">XAXX010101000</span> <span class="editorial-pill editorial-pill-neutral ms-1">Genérico</span>';
                            }
                            return '<span class="font-tabular">' . Html::encode($model->rfc) . '</span>';
                        },
                    ],
                    [
                        'attribute' => 'nombre_comercial',
                        'label' => 'Nombre comercial',
                        'enableSorting' => false,
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start fw-medium'],
                    ],
                    [
                        'attribute' => 'nombre_contacto',
                        'label' => 'Persona de contacto',
                        'enableSorting' => false,
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start'],
                    ],
                    [
                        'attribute' => 'telefono',
                        'label' => 'Teléfono',
                        'enableSorting' => false,
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start font-tabular'],
                    ],
                    [
                        'attribute' => 'activo',
                        'label' => 'Estado',
                        'enableSorting' => false,
                        'format' => 'raw',
                        'headerOptions' => ['class' => 'text-center', 'style' => 'width: 110px;'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function($model) {
                            return $model->activo == 1
                                ? '<span class="editorial-pill editorial-pill-success">Activo</span>'
                                : '<span class="editorial-pill editorial-pill-neutral">Inactivo</span>';
                        }
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'template' => '{update} {delete}',
                        'header' => 'Acciones',
                        'headerOptions' => ['class' => 'text-end', 'style' => 'width: 150px;'],
                        'contentOptions' => ['class' => 'text-end text-nowrap'],
                        'buttons' => [
                            'update' => function($url) {
                                return Html::a('<i class="fas fa-edit me-1"></i> Editar', $url, [
                                    'class' => 'btn btn-sm btn-editorial-neutral',
                                    'title' => 'Editar proveedor'
                                ]);
                            },
                            'delete' => function($url, $model) {
                                $isActive = $model->activo == 1;
                                $icon = $isActive ? 'fas fa-toggle-on' : 'fas fa-toggle-off';
                                $class = $isActive ? 'btn-editorial-danger' : 'btn-editorial-success';
                                $title = $isActive ? 'Desactivar proveedor' : 'Activar proveedor';

                                return Html::a('<i class="' . $icon . '"></i>', $url, [
                                    'class' => 'btn btn-sm ' . $class . ' ms-1 btn-status-confirm',
                                    'title' => $title,
                                    'data-nombre' => $model->nombre_comercial,
                                    'data-action-text' => $isActive ? 'desactivar' : 'activar',
                                    'data-confirm-text' => $isActive ? 'Confirmar y desactivar' : 'Confirmar y activar',
                                ]);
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
function escapeHtmlProv(str) {
    return String(str ?? '').replace(/[&<>"']/g, function(ch) {
        return ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'})[ch];
    });
}

$('.btn-status-confirm').on('click', function(e) {
    e.preventDefault();
    const url = $(this).attr('href');
    const nombre = escapeHtmlProv($(this).data('nombre'));
    const actionText = escapeHtmlProv($(this).data('action-text'));
    const confirmBtnText = $(this).data('confirm-text');
    const isDeactivate = $(this).data('action-text') === 'desactivar';

    Swal.fire({
        title: 'Seguridad de datos',
        html: `
            <div class="text-start mb-2" style="user-select: none;">
                <p class="small mb-3" style="color: var(--pos-text-muted);">Se va a <b>\${actionText}</b> al proveedor <b>\${nombre}</b>.</p>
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
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Fallo de seguridad',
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
