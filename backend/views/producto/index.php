<?php

use common\models\Producto;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\Pjax;

\yii\bootstrap5\BootstrapPluginAsset::register($this);

/** @var yii\web\View $this */
/** @var backend\models\ProductoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Inventario';
?>
<style>
    body { user-select: none; }
    .producto-index {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 20px;
    }
    .producto-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.25rem;
    }
    .producto-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0;
        letter-spacing: -0.01em;
    }
    .producto-toolbar {
        padding: 14px 18px;
        margin-bottom: 1.25rem;
    }
    .editorial-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 500;
        line-height: 1.4;
        white-space: nowrap;
    }
    .editorial-pill-success {
        background: var(--pos-success-soft);
        color: var(--pos-success);
    }
    .editorial-pill-danger {
        background: var(--pos-danger-soft);
        color: var(--pos-danger);
    }
    .editorial-pill-neutral {
        background: var(--pos-surface-med);
        color: var(--pos-text-muted);
    }
    .editorial-thumb {
        width: 40px;
        height: 40px;
        border-radius: var(--pos-radius-sm);
        object-fit: cover;
        border: 1px solid var(--pos-border);
    }
    .editorial-thumb-placeholder {
        width: 40px;
        height: 40px;
        border-radius: var(--pos-radius-sm);
        background: var(--pos-surface-low);
        border: 1px solid var(--pos-border);
        color: var(--pos-text-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
    }
    #modalAjuste .modal-content {
        background: var(--pos-surface);
        border: 1px solid var(--pos-border);
        border-radius: var(--pos-radius-lg);
        color: var(--pos-text);
    }
    #modalAjuste .modal-header {
        background: var(--pos-surface);
        border-bottom: 1px solid var(--pos-border);
        padding: 16px 20px;
    }
    #modalAjuste .modal-footer {
        background: var(--pos-surface-low);
        border-top: 1px solid var(--pos-border);
        padding: 12px 20px;
    }
    #modalAjuste .ajuste-auth-box {
        background: var(--pos-danger-soft);
        border: 1px solid var(--pos-danger);
        border-radius: var(--pos-radius-md);
        padding: 12px 14px;
    }
    #modalAjuste .ajuste-lote-box {
        background: var(--pos-surface-low);
        border: 1px solid var(--pos-border);
        border-radius: var(--pos-radius-md);
        padding: 14px;
    }
</style>
<div class="producto-index">
    <?php \yii\widgets\PjaxAsset::register($this); ?>

    <div class="producto-header">
        <h1 class="font-editorial">Catálogo de productos</h1>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a('<i class="fas fa-file-excel me-1"></i> Exportar', ['reporte/generar-excel'], ['class' => 'btn btn-sm btn-editorial-success px-3 py-2']) ?>
            <?= Html::a('<i class="fas fa-plus me-1"></i> Nuevo producto', ['create'], ['class' => 'btn btn-sm btn-editorial-primary px-3 py-2']) ?>
        </div>
    </div>

    <div class="editorial-card producto-toolbar">
        <?php echo $this->render('_search', ['model' => $searchModel]); ?>
    </div>

    <!-- GRID VIEW -->
    <?php Pjax::begin(['id' => 'producto-pjax', 'timeout' => 5000, 'enablePushState' => true, 'linkSelector' => '#producto-pjax a']); ?>
    <div class="editorial-card overflow-hidden">
        <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'summary' => false,
                'tableOptions' => ['class' => 'table editorial-table align-middle mb-0'],
                'columns' => [
                    [
                        'label' => 'Foto',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->imagen_url) {
                                return Html::img($model->imagen_url, ['class' => 'editorial-thumb', 'alt' => $model->nombre]);
                            }
                            return Html::tag('div', '<i class="fas fa-image"></i>', [
                                'class' => 'editorial-thumb-placeholder'
                            ]);
                        },
                        'headerOptions' => ['style' => 'width: 68px', 'class' => 'text-center'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                    [
                        'attribute' => 'nombre',
                        'label' => 'Producto',
                        'format' => 'raw',
                        'value' => function($model) {
                            $nombre = Html::encode($model->nombre);
                            $receta = $model->requiere_receta
                                ? ' <i class="fas fa-prescription ms-1" style="color: var(--pos-danger);" title="Requiere receta"></i>'
                                : '';
                            $main = Html::tag('div', Html::tag('strong', $nombre) . $receta);

                            $meta = [];
                            if ($model->marca) {
                                $meta[] = Html::tag('span', Html::encode($model->marca->nombre), [
                                    'class' => 'editorial-pill editorial-pill-neutral'
                                ]);
                            }
                            if ($model->nombre_generico) {
                                $meta[] = Html::tag('small', Html::encode($model->nombre_generico), [
                                    'style' => 'color: var(--pos-text-muted);'
                                ]);
                            }

                            return $main . ($meta ? '<div class="d-flex flex-wrap align-items-center gap-2 mt-1">' . implode('', $meta) . '</div>' : '');
                        },
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start'],
                    ],
                    [
                        'attribute' => 'activo',
                        'label' => 'Estado',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->activo
                                ? '<span class="editorial-pill editorial-pill-success">Activo</span>'
                                : '<span class="editorial-pill editorial-pill-neutral">Inactivo</span>';
                        },
                        'headerOptions' => ['style' => 'width: 100px', 'class' => 'text-center'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                    [
                        'attribute' => 'categoria_id',
                        'label' => 'Categoría',
                        'value' => function($model) {
                            return $model->categoria->nombre ?? 'Sin categoría';
                        },
                        'headerOptions' => ['class' => 'text-start'],
                        'contentOptions' => ['class' => 'text-start'],
                    ],
                    [
                        'attribute' => 'precio_venta',
                        'label' => 'Precio venta',
                        'value' => function($model) {
                            return '$' . number_format($model->precio_venta, 2);
                        },
                        'headerOptions' => ['class' => 'text-end'],
                        'contentOptions' => ['class' => 'text-end font-tabular fw-semibold'],
                    ],
                    [
                        'attribute' => 'stock_total',
                        'label' => 'Stock total',
                        'format' => 'raw',
                        'value' => function($model) {
                            $pillClass = $model->stock_total <= $model->stock_minimo ? 'editorial-pill-danger' : 'editorial-pill-success';
                            return Html::tag('span', number_format($model->stock_total, 0) . ' pzas', [
                                'class' => 'editorial-pill font-tabular ' . $pillClass
                            ]);
                        },
                        'headerOptions' => ['class' => 'text-end'],
                        'contentOptions' => ['class' => 'text-end'],
                    ],
                    [
                        'class' => ActionColumn::className(),
                        'template' => '{view} {update} {ajuste}',
                        'header' => 'Acciones',
                        'headerOptions' => ['class' => 'text-end', 'style' => 'min-width: 240px;'],
                        'contentOptions' => ['class' => 'text-end text-nowrap'],
                        'buttons' => [
                            'view' => function($url, $model) {
                                return Html::a('<i class="fas fa-eye me-1"></i> Ver', $url, [
                                    'class' => 'btn btn-sm btn-editorial-neutral me-1',
                                    'title' => 'Ver detalles'
                                ]);
                            },
                            'update' => function($url, $model) {
                                return Html::a('<i class="fas fa-edit me-1"></i> Editar', $url, [
                                    'class' => 'btn btn-sm btn-editorial-neutral me-1',
                                    'title' => 'Editar producto'
                                ]);
                            },
                            'ajuste' => function($url, $model) {
                                return Html::a('<i class="fas fa-sliders-h me-1"></i> Ajuste', '#', [
                                    'class' => 'btn btn-sm btn-editorial-warning btn-ajuste-rapido',
                                    'title' => 'Ajuste rápido de stock',
                                    'data-id' => $model->id,
                                    'data-nombre' => $model->nombre,
                                    'data-bs-toggle' => 'modal',
                                    'data-bs-target' => '#modalAjuste'
                                ]);
                            },
                        ],
                        'urlCreator' => function ($action, Producto $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>
    <?php Pjax::end(); ?>
</div>

<!-- Modal Ajuste Manual (Refactorizado para Index) -->
<div class="modal fade" id="modalAjuste" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial mb-0">Ajuste de stock: <span id="lbl-ajuste-nombre"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formAjuste" onsubmit="event.preventDefault(); procesarAjuste(this);">
                <div class="modal-body p-4">
                    <div id="error-ajuste" class="alert alert-danger d-none small"></div>
                    <input type="hidden" name="producto_id" id="ajuste-producto-id">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="select-tipo-ajuste">Tipo de ajuste</label>
                        <select name="tipo_ajuste" class="form-select" id="select-tipo-ajuste" onchange="toggleLoteFields(this.value)">
                            <option value="SALIDA">Salida (merma, pruebas, error)</option>
                            <option value="ENTRADA">Entrada (ajuste positivo o regalo)</option>
                        </select>
                    </div>

                    <div id="lote-extra-fields" class="d-none ajuste-lote-box mb-3">
                        <h6 class="fw-semibold small mb-3" style="color: var(--pos-text);">Datos del nuevo lote</h6>
                        <div class="mb-2">
                            <label class="form-label small">Código de lote</label>
                            <input type="text" name="codigo_lote" class="form-control form-control-sm">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small">Fecha de vencimiento</label>
                                <input type="date" name="fecha_vencimiento" class="form-control form-control-sm">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label small">Precio de compra</label>
                                <input type="number" step="1" name="precio_compra" class="form-control form-control-sm font-tabular" value="0">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Cantidad (unidades enteras)</label>
                        <input type="number" step="1" name="cantidad" class="form-control font-tabular" required min="1" placeholder="Ej: 5">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Descripción o motivo</label>
                        <textarea name="motivo" class="form-control" rows="2" placeholder="Explicar brevemente el motivo del ajuste..."></textarea>
                    </div>

                    <div class="ajuste-auth-box mb-0">
                        <label class="form-label fw-semibold small mb-2" style="color: var(--pos-danger);">Contraseña de autorización</label>
                        <input type="password" name="password" class="form-control" style="border-color: var(--pos-danger);" required placeholder="Confirmar contraseña">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-editorial-neutral px-3 py-2" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-editorial-primary px-4 py-2" id="btn-submit-ajuste">Procesar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$urlAjuste = Url::to(['producto/ajax-ajuste']);
// CONSOLIDACIÓN DE TODO EL JAVASCRIPT DEL MÓDULO PARA EVITAR ERRORES DE CARGA
$jsTotal = <<<JS
// 1. FUNCIONES DEL MODAL DE AJUSTE (Globales)
window.abrirAjusteRapido = function(id, nombre) {
    $('#ajuste-producto-id').val(id);
    $('#lbl-ajuste-nombre').text(nombre);
    $('#error-ajuste').addClass('d-none');
    $('#formAjuste')[0].reset();
    $('#lote-extra-fields').addClass('d-none');
};

$(document).on('click', '.btn-ajuste-rapido', function(e) {
    e.preventDefault();
    abrirAjusteRapido($(this).data('id'), $(this).data('nombre'));
});

window.toggleLoteFields = function(val) {
    if (val === 'ENTRADA') $('#lote-extra-fields').removeClass('d-none');
    else $('#lote-extra-fields').addClass('d-none');
};

window.procesarAjuste = function(form) {
    var btn = $('#btn-submit-ajuste');
    var errorDiv = $('#error-ajuste');
    if (!confirm('¿Confirmar ajuste? Esta operación modificará el stock real.')) return;
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Guardando...');
    errorDiv.addClass('d-none');
    $.post('$urlAjuste', $(form).serialize())
        .done(function(res) {
            if (res.success) {
                $('#modalAjuste').modal('hide');
                $.pjax.reload({container: '#producto-pjax', timeout: 5000});
            } else {
                errorDiv.text(res.message).removeClass('d-none');
            }
        })
        .fail(function() { errorDiv.text('Error de conexión').removeClass('d-none'); })
        .always(function() {
            btn.prop('disabled', false).text('Procesar cambios');
            $('input[name="password"]').val('');
        });
};

// 2. BÚSQUEDA EN VIVO (PJAX)
var searchTimeout;
$(document).off('keyup input', '#global-search-input').on('keyup input', '#global-search-input', function(e) {
    // Ignorar teclas de control
    if ([9, 13, 16, 17, 18, 27, 37, 38, 39, 40].indexOf(e.keyCode) > -1) return;

    var form = $(this).closest('form');
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
        $.pjax.reload({
            container: '#producto-pjax',
            url: form.attr('action'),
            data: form.serialize(),
            push: true,
            replace: false,
            timeout: 5000,
            scrollTo: false
        });
    }, 450);
});

// Mantener el foco en el input al cargar y después de PJAX
$(document).ready(function() {
    $('#global-search-input').focus().select();
});

$(document).on('pjax:end', function() {
    $('#global-search-input').focus();
});

// Forzar el foco si se hace clic en cualquier parte "muerta" de la pantalla
$(document).on('click', function(e) {
    // Si no es un elemento interactivo (link, botón, input, etc) ni está dentro de un modal activo
    if (!$(e.target).closest('a, button, input, select, textarea, .btn, [role="button"], .modal.show').length) {
        $('#global-search-input').focus();
    }
});

// Asegurar el foco después de cerrar el modal de ajuste
$(document).on('hidden.bs.modal', '#modalAjuste', function () {
    $('#global-search-input').focus();
});

// Evitar envío tradicional del formulario
$(document).on('submit', '.producto-search form', function(e) {
    e.preventDefault();
    $.pjax.reload({
        container: '#producto-pjax',
        data: $(this).serialize(),
        timeout: 5000
    });
});
JS;
$this->registerJs($jsTotal);
?>
