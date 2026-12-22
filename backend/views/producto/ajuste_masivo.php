<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use yii\bootstrap5\BootstrapPluginAsset;
use backend\components\AppBackButton;

BootstrapPluginAsset::register($this);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $procesados */
/** @var array $conteos */

$this->title = 'Inventario';
?>
<style>
    body { user-select: none; }
    .ajuste-masivo-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 40px;
    }
    .ajuste-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.25rem;
    }
    .ajuste-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0;
        letter-spacing: -0.01em;
    }
    .actions-panel {
        padding: 18px 20px;
        margin-top: 1.25rem;
    }
    .row-processed {
        background-color: var(--pos-surface-low) !important;
        opacity: 0.85;
    }
    .row-changed {
        background-color: var(--pos-warning-soft) !important;
    }
    .empty-state {
        padding: 3rem 1.5rem;
        text-align: center;
        background: var(--pos-surface);
        border: 1px dashed var(--pos-border-strong);
        border-radius: var(--pos-radius-lg);
        color: var(--pos-text-muted);
    }
    .extra-small { font-size: 10px; }

    input:-webkit-autofill {
        -webkit-box-shadow: 0 0 0px 1000px var(--pos-surface) inset !important;
        -webkit-text-fill-color: var(--pos-text) !important;
    }

    #search-results-container {
        position: absolute;
        width: 100%;
        max-width: 800px;
        z-index: 3000;
        border-radius: var(--pos-radius-md);
        background: var(--pos-surface);
        border: 1px solid var(--pos-border);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
    }
    #modalConfirmacion .modal-content {
        background: var(--pos-surface);
        border: 1px solid var(--pos-border);
        border-radius: var(--pos-radius-lg);
        color: var(--pos-text);
    }
</style>

<div class="ajuste-masivo-container">
    <?php
        $tomaSession = Yii::$app->session->get('toma_fisica', []);
        $totalItems = $dataProvider->getCount();
        $totalProcesados = count($procesados);
        $sessionFinalizado = isset($tomaSession['finalizado']) && $tomaSession['finalizado'];
        $todoListo = $sessionFinalizado;
    ?>

    <div class="ajuste-header">
        <div class="d-flex align-items-center gap-3">
            <?php if ($mostrarBotonVolver): ?>
                <?= AppBackButton::widget(['url' => ['index']]) ?>
            <?php endif; ?>
            <h1 class="font-editorial">Conteo físico</h1>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="editorial-pill editorial-pill-neutral font-tabular">Fecha: <?= date('d/m/Y') ?></span>
            <?php if (!$todoListo): ?>
                <button class="btn btn-sm btn-editorial-neutral px-3 py-2" onclick="abrirModalReiniciar()">
                    <i class="fas fa-undo-alt me-1"></i> Reiniciar lista
                </button>
            <?php endif; ?>
            <a href="<?= Url::to(['reporte/inventario']) ?>" class="btn btn-sm btn-editorial-neutral px-3 py-2">
                <i class="fas fa-history me-1"></i> Conteos anteriores
            </a>
        </div>
    </div>

    <!-- BUSCADOR (Se oculta al finalizar) -->
    <?php if (!$todoListo): ?>
    <div class="editorial-card p-3 p-md-4 mb-4">
        <div class="position-relative">
            <!-- CAMPOS CEBO PARA ENGAÑAR AL AUTORRELLENO -->
            <div style="opacity: 0; position: absolute; top: -1000px; left: -1000px; height: 1px; width: 1px; overflow: hidden;">
                <input type="text" name="fake_user_pos" tabindex="-1">
                <input type="password" name="fake_pass_pos" tabindex="-1">
                <input type="text" name="username" tabindex="-1">
                <input type="password" name="password" tabindex="-1">
            </div>

            <div class="input-group">
                <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text"
                       id="main_search_scanner"
                       name="inventory_search_ignore_autofill"
                       class="form-control"
                       style="border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text);"
                       placeholder="Filtrar por nombre o código de barras..."
                       autocomplete="off"
                       onfocus="this.select()">
            </div>
            <div id="search-results-container" class="mt-2 overflow-hidden" style="display: none; max-height: 400px; overflow-y: auto;"></div>
        </div>
    </div>
    <?php else: ?>
    <!-- AVISO DE FINALIZACIÓN -->
    <div class="editorial-card p-3 mb-4 d-inline-flex align-items-center gap-2" style="background: var(--pos-success-soft); border-color: var(--pos-success); color: var(--pos-success);">
        <i class="fas fa-check-circle"></i>
        <span class="fw-semibold">Inventario consolidado</span>
    </div>
    <?php endif; ?>

    <!-- MESA DE TRABAJO -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0" style="font-size: 1rem; font-weight: 600; color: var(--pos-text);">Productos en conteo</h2>
        <span class="editorial-pill editorial-pill-neutral font-tabular"><?= $dataProvider->getCount() ?> artículos</span>
    </div>

    <?php if ($dataProvider->getCount() > 0 && !$todoListo): ?>
    <p class="small mb-3" style="color: var(--pos-text-muted);">
        Presionar <strong>Enter</strong> para guardar la cantidad. Para finalizar el inventario deben registrarse todos los productos.
    </p>
    <?php endif; ?>

    <?php if ($dataProvider->getCount() === 0): ?>
        <div class="empty-state">
            <h5 class="fw-semibold mb-1" style="color: var(--pos-text);">No hay productos en el conteo</h5>
            <p class="small mb-0">Buscar productos arriba para agregarlos a la lista.</p>
        </div>
    <?php else: ?>
        <div class="editorial-card overflow-hidden">
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'summary' => false,
                    'tableOptions' => ['class' => 'table editorial-table align-middle mb-0'],
                    'rowOptions' => function($model) use ($procesados) {
                        return ['id' => "row-{$model->id}", 'class' => isset($procesados[$model->id]) ? 'row-processed' : ''];
                    },
                    'columns' => [
                        [
                            'attribute' => 'nombre',
                            'label' => 'Producto',
                            'format' => 'raw',
                            'headerOptions' => ['class' => 'text-start'],
                            'contentOptions' => ['class' => 'text-start'],
                            'value' => function($model) {
                                $code = $model->codigo_barras ?: $model->codigo_interno ?: '';
                                $codeInfo = $code !== ''
                                    ? '<br><span class="small font-tabular" style="color: var(--pos-text-muted);">' . Html::encode($code) . '</span>'
                                    : '';
                                return Html::tag('div', Html::encode($model->nombre) . $codeInfo, ['class' => 'fw-medium']);
                            }
                        ],
                        [
                            'label' => 'En sistema',
                            'headerOptions' => ['class' => 'text-end', 'style' => 'width: 130px;'],
                            'contentOptions' => ['class' => 'text-end font-tabular', 'style' => 'color: var(--pos-text-muted);'],
                            'value' => function($model) { return number_format($model->stock_total, 0); }
                        ],
                        [
                            'label' => 'Conteo real',
                            'format' => 'raw',
                            'headerOptions' => ['class' => 'text-center', 'style' => 'width: 160px;'],
                            'contentOptions' => ['class' => 'text-center'],
                            'value' => function($model) use ($procesados, $conteos) {
                                $isProcessed = isset($procesados[$model->id]);
                                $value = (isset($conteos[$model->id]) && $conteos[$model->id] !== '') ? $conteos[$model->id] : '';

                                $input = Html::input('number', "conteo[{$model->id}]", $value, [
                                    'class' => 'form-control form-control-sm text-center font-tabular mx-auto count-input',
                                    'style' => 'width: 100px; height: 36px; border-color: var(--pos-border-strong);',
                                    'data-id' => $model->id,
                                    'data-current' => $model->stock_total,
                                    'disabled' => $isProcessed,
                                    'step' => '1',
                                    'min' => '0',
                                    'autocomplete' => 'off',
                                    'onfocus' => 'this.select()',
                                    'oninput' => "this.value = this.value.replace(/^0+(?!$)/, '')",
                                    'onkeypress' => 'return event.charCode >= 48 && event.charCode <= 57'
                                ]);
                                $lockButton = $isProcessed ? '<button type="button" class="btn btn-link btn-sm p-0 small" style="color: var(--pos-text-muted); text-decoration: none;" onclick="pedirDesbloqueo('.$model->id.')"><i class="fas fa-lock me-1"></i>Desbloquear</button>' : '';
                                $lockContainer = '<div class="lock-container mt-1" style="min-height: 18px;">' . $lockButton . '</div>';
                                return '<div class="text-center">' . $input . $lockContainer . '</div>';
                            }
                        ],
                        [
                            'label' => 'Diferencia',
                            'format' => 'raw',
                            'headerOptions' => ['class' => 'text-end', 'style' => 'width: 120px;'],
                            'contentOptions' => ['class' => 'text-end'],
                            'value' => function($model) {
                                return Html::tag('span', '0', ['id' => "diff-{$model->id}", 'class' => 'editorial-pill editorial-pill-neutral font-tabular']);
                            }
                        ]
                    ]
                ]) ?>
            </div>
        </div>
    <!-- PANEL DE ACCIÓN INTEGRADO -->
    <div class="editorial-card actions-panel" id="save-bar" style="<?= $dataProvider->getCount() > 0 ? '' : 'display: none;' ?>">
        <?php if (!$todoListo): ?>
        <div class="row align-items-center g-3">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Autorizar</span>
                    <input type="password" id="auth-pass" class="form-control" style="border-color: var(--pos-border-strong);" placeholder="Contraseña de administrador">
                </div>
            </div>

            <div class="col-md-7 text-md-end">
                <?php $canSaveAll = (count($procesados) > 0 && count($procesados) === $dataProvider->getCount()); ?>
                <button id="btn-save-all" class="btn btn-editorial-primary px-4 py-2 <?= $canSaveAll ? '' : 'opacity-50' ?>"
                        onclick="procesarCambios()"
                        <?= $canSaveAll ? '' : 'disabled' ?>>
                    <i class="fas fa-check-double me-1"></i> Finalizar inventario
                </button>
            </div>
        </div>
        <?php else: ?>
        <div class="d-flex flex-wrap justify-content-end gap-2">
            <?= Html::a('<i class="fas fa-file-pdf me-1"></i> Exportar reporte', ['exportar-inventario-pdf'], [
                'class' => 'btn btn-editorial-neutral px-4 py-2 trigger-save-picker',
                'data-mime' => 'application/pdf',
                'data-name' => 'Conteo_Fisico_' . date('Ymd') . '.pdf'
            ]) ?>
            <button class="btn btn-editorial-primary px-4 py-2" onclick="finalizarYSalir()">
                <i class="fas fa-door-open me-1"></i> Salir y finalizar
            </button>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- MODAL DE SISTEMA -->
<div class="modal fade" id="modalConfirmacion" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-4 p-md-5 text-center">
                <div class="mb-3" id="modal-icon-container"></div>
                <h4 class="font-editorial mb-2" id="modal-title"></h4>
                <p class="small mb-4" style="color: var(--pos-text-muted);" id="modal-message"></p>

                <div id="modal-input-container" class="mb-4" style="display: none;">
                    <div class="input-group">
                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);"><i class="fas fa-lock"></i></span>
                        <input type="password" id="modal-password-input" class="form-control" style="border-color: var(--pos-border-strong);" placeholder="Contraseña de administrador">
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-center">
                    <button class="btn btn-sm btn-editorial-neutral px-4 py-2" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-sm btn-editorial-primary px-4 py-2" id="modal-confirm-btn">Aceptar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$urlBusqueda = Url::to(['producto/ajax-busqueda-toma']);
$urlAgregar = Url::to(['producto/ajax-agregar-toma']);
$urlQuitar = Url::to(['producto/ajax-quitar-toma']);
$urlProcesar = Url::to(['producto/ajax-procesar-masivo']);
$urlValidar = Url::to(['producto/ajax-validar-clave']);
$urlLimpiar = Url::to(['producto/ajax-limpiar-toma']);
$urlGuardarConteo = Url::to(['producto/ajax-guardar-conteo']);
$urlIndex = Url::to(['producto/ajuste-masivo']);
$urlReporteInventario = Url::to(['reporte/inventario']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$js = <<<JS
// Debounce para no saturar el servidor al escribir
function debounce(func, wait) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    };
}

window.actualizarBotonFinalizar = function() {
    let sinProcesar = $('tr[id^="row-"]').not('.row-processed').length;
    let totalFilas = $('tr[id^="row-"]').length;
    let btn = $('#btn-save-all');
    if (sinProcesar === 0 && totalFilas > 0) {
        btn.prop('disabled', false).removeClass('opacity-50');
    } else {
        btn.prop('disabled', true).addClass('opacity-50');
    }
}

$(document).ready(function() {
    // Foco inicial en buscador
    $('#main_search_scanner').focus().val('');
    
    // Si venimos de añadir un producto, enfocamos su conteo
    const urlParams = new URLSearchParams(window.location.search);
    const focusId = urlParams.get('focus_id');
    if (focusId) {
        let input = $('#row-' + focusId).find('.count-input');
        if (input.length) {
            input.focus().select();
        }
    }

    // Calcular diferencias para valores cargados de sesión
    $('.count-input').each(function() {
        if ($(this).val() !== '') $(this).trigger('input');
    });
    
    // Ajustar estado del botón de finalizar al cargar la página
    actualizarBotonFinalizar();
});

// Forzar el foco si se hace clic en cualquier parte "muerta" de la pantalla
$(document).on('click', function(e) {
    // Si no es un elemento interactivo (link, botón, input, etc) ni está dentro de un modal activo
    if (!$(e.target).closest('a, button, input, select, textarea, .btn, [role="button"], .modal.show').length) {
        // En esta vista, preferimos el buscador principal si nada más tiene el foco sin desplazar la pantalla
        if ($('#main_search_scanner').length) {
            $('#main_search_scanner')[0].focus({ preventScroll: true });
        }
    }
});

$('#main_search_scanner').on('input', function() {
    let q = $(this).val().toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
    if (q === '') {
        $('.table-container tbody tr').show();
        return;
    }
    $('.table-container tbody tr').each(function() {
        let text = $(this).text().toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
        if (text.includes(q)) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });
});

// Soporte para Lector de Barras: Si presiona Enter en el buscador y queda una sola fila visible, enfocar su conteo
$('#main_search_scanner').on('keypress', function(e) {
    if (e.which === 13) {
        e.preventDefault();
        let visibleRows = $('.table-container tbody tr:visible');
        if (visibleRows.length === 1) {
            let countInput = visibleRows.find('.count-input');
            if (countInput.length && !countInput.prop('disabled')) {
                countInput.focus().select();
            }
        }
    }
});

window.agregarALista = function(id) {
    let data = {id: id, '$csrfParam': '$csrfToken'};
    $.post('$urlAgregar', data).done(() => {
        // Recargar con el ID para enfocar el conteo después
        window.location.href = window.location.pathname + '?r=producto/ajuste-masivo&focus_id=' + id;
    });
}

// Guardar conteo en sesión en tiempo real
const guardarConteoServidor = debounce(function(id, cant) {
    $.post('$urlGuardarConteo', {
        id: id, 
        cantidad: cant,
        '$csrfParam': '$csrfToken'
    });
}, 500);

window.confirmarQuitar = function(id) {
    pedirAutorizaciónSistema(
        "Eliminar producto", 
        "Se requiere contraseña para quitar este producto de la lista.", 
        '<i class="fas fa-trash-alt fa-4x text-danger opacity-25"></i>',
        (pass) => {
            $.post('$urlValidar', {password: pass, '$csrfParam': '$csrfToken'}).done((res) => {
                if (res.valid) {
                    let data = {id: id, '$csrfParam': '$csrfToken'};
                    $.post('$urlQuitar', data).done(() => location.reload());
                } else {
                    mostrarModalSistema("Acceso denegado", "Contraseña incorrecta.", '<i class="fas fa-times-circle fa-4x text-danger opacity-25"></i>', 'btn-danger', () => {});
                }
            });
        }
    );
}

window.abrirModalReiniciar = function() {
    mostrarModalSistema(
        "Reiniciar lista", 
        "Se vaciarán todos los ítems. ¿Continuar?", 
        '<i class="fas fa-undo-alt fa-4x text-secondary opacity-25"></i>', 
        'btn-dark', 
        () => {
            $.post('$urlLimpiar', {'$csrfParam': '$csrfToken'}).done(() => location.reload());
        },
        true
    );
}

function mostrarModalSistema(title, message, icon, btnClass, onConfirm, showCancel = false) {
    $('#modal-title').text(title);
    $('#modal-message').html(message);
    $('#modal-icon-container').html(icon);
    $('#modal-input-container').hide();
    
    if (showCancel) {
        $('#modalConfirmacion').find('[data-bs-dismiss="modal"]').show();
    } else {
        $('#modalConfirmacion').find('[data-bs-dismiss="modal"]').hide();
    }

    $('#modal-confirm-btn').removeClass().addClass('btn ' + btnClass + ' px-4 fw-bold').off('click').on('click', () => {
        $('#modalConfirmacion').modal('hide');
        onConfirm();
    });
    $('#modalConfirmacion').modal('show');
}

function pedirAutorizaciónSistema(title, message, icon, onAuthorized) {
    $('#modal-title').text(title);
    $('#modal-message').html(message);
    $('#modal-icon-container').html(icon);
    $('#modal-password-input').val('');
    $('#modal-input-container').show();
    $('#modal-confirm-btn').removeClass().addClass('btn btn-dark px-4 fw-bold').off('click').on('click', () => {
        let pass = $('#modal-password-input').val();
        if(!pass) return;
        $('#modalConfirmacion').modal('hide');
        onAuthorized(pass);
    });
    $('#modalConfirmacion').modal('show');
    setTimeout(() => $('#modal-password-input').focus(), 500);

    // Permitir presionar Enter para confirmar
    $('#modal-password-input').off('keypress').on('keypress', (e) => {
        if (e.which === 13) $('#modal-confirm-btn').click();
    });
}

// Guardar de forma silenciosa en la base de datos (AJAX sin recargar)
window.guardarItemIndividual = function(id) {
    const row = $('#row-' + id);
    const input = row.find('.count-input');
    const cant = input.val();

    // Si está vacío o no es un número válido, o ya fue procesado, no hacemos nada
    if (cant === '' || isNaN(parseFloat(cant)) || row.hasClass('row-processed')) {
        return;
    }

    const ajustes = [{ producto_id: id, cantidad_nueva: cant, motivo: 'CONTEO FÍSICO INDIVIDUAL' }];

    // Deshabilitar temporalmente para evitar doble guardado
    input.prop('disabled', true);

    // Incrementar contador de guardados pendientes
    window.pendingSavesCount = (window.pendingSavesCount || 0) + 1;

    $.post('$urlProcesar', { ajustes: ajustes, '$csrfParam': '$csrfToken' }).done((res) => {
        if (res.success) {
            // Marcar fila como procesada en el frontend
            row.addClass('row-processed').removeClass('row-changed');
            
            // Agregar botón desbloquear
            let container = input.parent();
            container.find('.lock-container').html('<button type="button" class="btn btn-link btn-xs text-secondary p-0" onclick="pedirDesbloqueo(' + id + ')"><i class="fas fa-lock text-success"></i> Desbloquear</button>');

            // Actualizar el estado del botón Finalizar
            actualizarBotonFinalizar();
        } else {
            input.prop('disabled', false);
            mostrarModalSistema("Error", res.message, '<i class="fas fa-times-circle fa-4x text-danger opacity-25"></i>', 'btn-danger', () => {});
        }
    }).fail(() => {
        input.prop('disabled', false);
    }).always(() => {
        // Decrementar contador de guardados pendientes
        window.pendingSavesCount = Math.max(0, (window.pendingSavesCount || 0) - 1);
    });
}

// Escuchar evento blur para guardar en tiempo real al salir del cuadro
$(document).on('blur', '.count-input', function() {
    let id = $(this).data('id');
    guardarItemIndividual(id);
});

// Atajo: Si presiona Enter en el campo de conteo, guardar, limpiar buscador y regresar foco al buscador
$(document).on('keypress', '.count-input', function(e) {
    if (e.which === 13) {
        let id = $(this).data('id');
        guardarItemIndividual(id);
        $(this).blur();
        $('#main_search_scanner').val('').trigger('input');
        if ($('#main_search_scanner').length) {
            $('#main_search_scanner')[0].focus({ preventScroll: true });
        }
    }
});

$(document).on('input', '.count-input', function() {
    const inp = $(this);
    const id = inp.data('id');
    const current = parseFloat(inp.data('current')) || 0;
    const nuevaValue = inp.val();
    const nueva = parseFloat(nuevaValue);
    const badge = $('#diff-' + id);
    const row = $('#row-' + id);

    // Guardar en servidor para el PDF
    guardarConteoServidor(id, nuevaValue);

    if (nuevaValue === '' || isNaN(nueva)) {
        badge.text('-').removeClass('bg-danger bg-success bg-info text-white border-0 shadow-sm').addClass('bg-light text-muted');
        row.removeClass('row-changed');
    } else {
        const diff = nueva - current;
        badge.text((diff > 0 ? '+' : '') + diff);
        row.addClass('row-changed');
        
        if (diff > 0) {
            badge.removeClass('bg-danger bg-light text-muted bg-info').addClass('bg-success text-white border-0 shadow-sm');
        } else if (diff < 0) {
            badge.removeClass('bg-success bg-light text-muted bg-info').addClass('bg-danger text-white border-0 shadow-sm');
        } else {
            badge.text('OK').removeClass('bg-danger bg-success bg-light text-muted').addClass('bg-info text-white border-0 shadow-sm');
        }
    }
    
    let changes = $('.row-changed').length;
    $('#count-changes').text(changes);
});

window.finalizarYSalir = function() {
    mostrarModalSistema(
        "¿Finalizar sesión?", 
        "Se cerrará este inventario y se limpiará la mesa de trabajo. Asegúrese de haber descargado su PDF antes de salir.", 
        '<i class="fas fa-door-open fa-4x text-dark opacity-25"></i>', 
        'btn-dark', 
        () => {
            $.post('$urlLimpiar', {'$csrfParam': '$csrfToken'}).done(() => {
                window.location.href = '$urlIndex';
            });
        },
        true
    );
}

window.pedirDesbloqueo = function(id) {
    pedirAutorizaciónSistema(
        "Autorización requerida", 
        "Ingrese contraseña para desbloquear y permitir cambios.", 
        '<i class="fas fa-unlock fa-4x text-primary opacity-25"></i>',
        (pass) => {
            $.post('$urlValidar', {password: pass, '$csrfParam': '$csrfToken'}).done((res) => {
                if (res.valid) {
                    let row = $('#row-'+id);
                    row.removeClass('row-processed').find('.count-input').prop('disabled', false).focus();
                    row.find('.lock-container').empty();
                    actualizarBotonFinalizar();
                } else { 
                    mostrarModalSistema("Acceso denegado", "Contraseña incorrecta. Validación fallida.", '<i class="fas fa-times-circle fa-4x text-danger opacity-25"></i>', 'btn-danger', () => {});
                }
            });
        }
    );
}

window.procesarCambios = function() {
    // Si hay un campo de conteo enfocado, forzar el blur para iniciar su guardado
    if (document.activeElement && $(document.activeElement).hasClass('count-input')) {
        $(document.activeElement).blur();
    }

    function verificarYFinalizar() {
        // Si hay guardados en progreso, esperar a que terminen
        if (window.pendingSavesCount > 0) {
            setTimeout(verificarYFinalizar, 100);
            return;
        }

        // Verificar si hay filas que no tienen la clase row-processed (vacías o sin registrar)
        let sinProcesar = $('tr[id^="row-"]').not('.row-processed').length;
        if (sinProcesar > 0) {
            mostrarModalSistema(
                "Elementos sin contar", 
                "Todos los productos se deben contar antes de finalizar.<br>Continúe registrando el conteo", 
                '<i class="fas fa-exclamation-triangle fa-4x text-danger opacity-25"></i>', 
                'btn-danger', 
                () => {}
            );
            return;
        }

        let pass = $('#auth-pass').val();
        if (!pass) { 
            mostrarModalSistema("Falta autorización", "Debe ingresar su contraseña de administrador para finalizar el inventario.", '<i class="fas fa-key fa-4x text-warning opacity-25"></i>', 'btn-warning', () => { $('#auth-pass').focus(); });
            return; 
        }

        mostrarModalSistema("Finalizar inventario", "¿Está seguro de finalizar el conteo?<br>Si acepta se generará el reporte.", '<i class="fas fa-check-double fa-4x text-success opacity-25"></i>', 'btn-success', () => {
            $.post('$urlProcesar', { password: pass, finalizar: 1, '$csrfParam': '$csrfToken' }).done((res) => {
                if (res.success) { 
                    mostrarModalSistema("¡Inventario finalizado!", "Puede descargar el PDF del reporte en la parte inferior.", '<i class="fas fa-check-circle fa-4x text-success opacity-25"></i>', 'btn-success', () => {
                        location.reload();
                    });
                }
                else {
                    mostrarModalSistema("Error", res.message, '<i class="fas fa-exclamation-triangle fa-4x text-danger opacity-25"></i>', 'btn-danger', () => {});
                }
            }).fail((xhr, status, error) => {
                let errorMsg = 'Error en el servidor: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : error);
                mostrarModalSistema("Error", errorMsg, '<i class="fas fa-exclamation-triangle fa-4x text-danger opacity-25"></i>', 'btn-danger', () => {});
            });
        }, true);
    }

    verificarYFinalizar();
}
JS;
$this->registerJs($js);
?>
