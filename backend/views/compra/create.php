<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\ActiveForm;
use yii\helpers\ArrayHelper;
use yii\bootstrap5\BootstrapPluginAsset;

/** @var yii\web\View $this */
/** @var common\models\Compra $model */
/** @var common\models\Proveedor[] $proveedores */

BootstrapPluginAsset::register($this);
$this->title = 'Compras';
?>

<div class="compra-create" style="max-width: 1200px; margin: 0 auto; padding: 4px 4px 28px;">

    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <?= \backend\components\AppBackButton::widget(['confirm' => true]) ?>
        <h1 class="font-editorial mb-0" style="font-size: 1.65rem; color: var(--pos-text);">Registrar compra</h1>
    </div>

    <?php $form = ActiveForm::begin(['id' => 'compra-form']); ?>

    <div class="row g-3">
        <!-- CABECERA DE LA COMPRA -->
        <div class="col-12">
            <div class="editorial-card p-3 p-md-4">
                <h2 class="mb-3" style="font-size: 0.95rem; font-weight: 600; color: var(--pos-text); padding-bottom: 8px; border-bottom: 1px solid var(--pos-border);">Datos de factura</h2>

                <div class="row g-3">
                    <!-- Proveedor -->
                    <div class="col-md-3">
                        <label class="form-label small fw-medium mb-1">Proveedor</label>
                        <?= $form->field($model, 'proveedor_id', [
                            'options' => ['class' => 'mb-1'],
                            'template' => '{input}'
                        ])->dropDownList(
                            ArrayHelper::map($proveedores, 'id', 'nombre_comercial'),
                            ['prompt' => 'Seleccionar...', 'class' => 'form-select form-select-sm', 'style' => 'border-color: var(--pos-border-strong);']
                        )->label(false) ?>
                        <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 small" style="color: var(--pos-primary);" id="open-modal-proveedor" title="Nuevo proveedor">
                            <i class="fas fa-plus me-1"></i>Nuevo proveedor
                        </button>
                    </div>

                    <!-- Tipo de documento -->
                    <div class="col-md-3">
                        <label class="form-label small fw-medium mb-1">Tipo de documento</label>
                        <?= $form->field($model, 'tipo_documento', [
                            'options' => ['class' => 'mb-0'],
                            'template' => '{input}'
                        ])->dropDownList([
                            'FACTURA' => 'Factura (CFDI)',
                            'REMISION' => 'Nota de remisión',
                            'TICKET' => 'Ticket de venta',
                            'GUIA' => 'Guía de embarque',
                            'OTRO' => 'Otro'
                        ], ['class' => 'form-select form-select-sm', 'style' => 'border-color: var(--pos-border-strong);'])->label(false) ?>
                    </div>

                    <!-- N.º de documento -->
                    <div class="col-md-3">
                        <label class="form-label small fw-medium mb-1">N.º de documento</label>
                        <div class="input-group input-group-sm">
                            <?= $form->field($model, 'numero_documento', [
                                'options' => ['class' => 'flex-grow-1 mb-0'],
                                'template' => '{input}'
                            ])->textInput(['placeholder' => 'Ej: F001-123', 'class' => 'form-control font-tabular', 'id' => 'numero-documento-input', 'style' => 'border-color: var(--pos-border-strong); border-top-right-radius: 0; border-bottom-right-radius: 0;'])->label(false) ?>
                            <button type="button" class="btn btn-editorial-neutral" id="btn-generar-folio" title="Generar folio interno">
                                <i class="fas fa-magic"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Fecha de emisión -->
                    <div class="col-md-3">
                        <label class="form-label small fw-medium mb-1">Fecha de emisión</label>
                        <div class="d-flex align-items-center gap-2">
                            <div id="fecha-display" class="fw-semibold font-tabular" style="font-size: 1rem; color: var(--pos-text);">
                                <?= date('d/m/Y') ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-editorial-neutral" onclick="document.getElementById('fecha-emision-input').showPicker()" title="Cambiar fecha">
                                <i class="fas fa-calendar-alt"></i>
                            </button>
                        </div>
                        <div style="height: 0; width: 0; overflow: hidden; opacity: 0;">
                            <?= $form->field($model, 'fecha_emision')->input('date', [
                                'value' => date('Y-m-d'),
                                'max' => date('Y-m-d'),
                                'id' => 'fecha-emision-input',
                                'onchange' => 'actualizarFechaDisplay(this.value)'
                            ])->label(false) ?>
                        </div>
                    </div>
                </div>

                <p class="small mb-0 mt-3 pt-2" style="color: var(--pos-text-muted); border-top: 1px solid var(--pos-border);">
                    Si no se cuenta con número de documento, usar el botón de folio interno junto al campo N.º de documento.
                </p>
            </div>
        </div>

        <!-- BUSCADOR Y DETALLE -->
        <div class="col-12">
            <div class="editorial-card p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="mb-0" style="font-size: 0.95rem; font-weight: 600; color: var(--pos-text);">Detalle de productos y lotes</h2>
                    <button type="button" class="btn btn-sm btn-editorial-neutral px-3" id="open-modal-producto">
                        <i class="fas fa-plus me-1"></i> Nuevo producto
                    </button>
                </div>

                <div class="mb-3 position-relative">
                    <div class="input-group" style="max-width: 680px;">
                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);"><i class="fas fa-search"></i></span>
                        <input type="text" id="busqueda-producto" class="form-control" style="border-color: var(--pos-border-strong);" placeholder="Escanear o buscar productos para añadir..." autocomplete="off">
                    </div>

                    <div id="resultados-busqueda" class="list-group position-absolute overflow-hidden"
                         style="z-index: 1000; display: none; border-radius: var(--pos-radius-md); width: 100%; max-width: 680px; top: 44px; left: 0; border: 1px solid var(--pos-border); box-shadow: 0 8px 24px rgba(0,0,0,0.08); max-height: 300px; overflow-y: auto;">
                    </div>
                </div>

                <div class="table-responsive" style="min-height: 200px;">
                    <table class="table editorial-table align-middle mb-0" id="tabla-compras">
                        <thead>
                            <tr>
                                <th class="text-start">Producto</th>
                                <th class="text-center" style="width: 100px;">Cant.</th>
                                <th class="text-end" style="width: 140px;">Costo u.</th>
                                <th class="text-start" style="width: 200px;">Lote</th>
                                <th class="text-start" style="width: 165px;">Vencimiento</th>
                                <th class="text-end" style="width: 130px;">Total</th>
                                <th class="text-center" style="width: 50px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Items dinámicos -->
                        </tbody>
                    </table>

                    <div id="empty-state" class="text-center py-5" style="color: var(--pos-text-muted);">
                        <div class="fw-medium mb-1">No hay productos agregados</div>
                        <div class="small">Usar el buscador superior para añadir artículos a esta compra.</div>
                    </div>
                </div>

                <!-- PIE DE DETALLE -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 pt-3" style="border-top: 1px solid var(--pos-border);">
                    <div>
                        <span class="small d-block" style="color: var(--pos-text-muted);">Total de la compra</span>
                        <div class="font-tabular fw-semibold" style="font-size: 1.85rem; color: var(--pos-text); line-height: 1.15;" id="display-total">$0.00</div>
                    </div>
                    <div>
                        <input type="hidden" name="total_final" id="input-total-final" value="0">
                        <input type="hidden" name="items_json" id="input-items-json" value="[]">
                        <?= Html::submitButton('Procesar ingreso de compra', [
                            'class' => 'btn btn-editorial-primary px-4 py-2'
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<!-- MODALES PARA ALTAS RÁPIDAS -->
<!-- Modal Proveedor -->
<div class="modal fade" id="modal-proveedor" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close btn-confirm-close" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 pt-0" id="body-modal-proveedor">
                <div class="text-center py-5">
                    <div class="spinner-border" style="color: var(--pos-primary);" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Producto -->
<div class="modal fade" id="modal-producto" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close btn-confirm-close" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 pt-0" id="body-modal-producto">
                <div class="text-center py-5">
                    <div class="spinner-border text-success" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$urlBuscar = Url::to(['compra/buscar-producto']);
$urlSaveProv = Url::to(['proveedor/create-ajax']);
$urlSaveProd = Url::to(['producto/create-ajax']);
$urlGetFormProv = Url::to(['proveedor/get-form']);
$urlGetFormProd = Url::to(['producto/get-form']);

$js = <<<JS
    if (typeof itemsCompra === 'undefined') { var itemsCompra = []; }

    // --- Lógica de Borrador (LocalStorage) ---
    function loadDraft() {
        const items = localStorage.getItem('draft_compra_items');
        if (items) {
            try {
                itemsCompra = JSON.parse(items);
                renderTabla();
            } catch(e) { console.error(e); }
        }
        
        const prov = localStorage.getItem('draft_compra_prov');
        if (prov) $('#compra-proveedor_id').val(prov);
        
        const tipo = localStorage.getItem('draft_compra_tipo');
        if (tipo) $('#compra-tipo_documento').val(tipo);
        
        const num = localStorage.getItem('draft_compra_num');
        if (num) $('#numero-documento-input').val(num);

        const emision = localStorage.getItem('draft_compra_emision');
        if (emision) {
            $('#fecha-emision-input').val(emision);
            if (typeof actualizarFechaDisplay === 'function') actualizarFechaDisplay(emision);
        }

        // Reabrir modal si estaba abierto antes del reload
        const openModal = localStorage.getItem('draft_open_modal');
        if (openModal === 'proveedor') $('#open-modal-proveedor').trigger('click');
        if (openModal === 'producto') $('#open-modal-producto').trigger('click');
    }

    function saveDraftFields() {
        localStorage.setItem('draft_compra_prov', $('#compra-proveedor_id').val());
        localStorage.setItem('draft_compra_tipo', $('#compra-tipo_documento').val());
        localStorage.setItem('draft_compra_num', $('#numero-documento-input').val());
        localStorage.setItem('draft_compra_emision', $('#fecha-emision-input').val());
    }

    function clearDraft() {
        localStorage.removeItem('draft_compra_items');
        localStorage.removeItem('draft_compra_prov');
        localStorage.removeItem('draft_compra_tipo');
        localStorage.removeItem('draft_compra_num');
        localStorage.removeItem('draft_compra_emision');
        localStorage.removeItem('draft_open_modal');
    }

    // Eliminamos la limpieza automática al enviar para evitar pérdida por errores de servidor

    // --- CIERRE CONFIRMADO DE MODALES ---
    var closeModalWithConfirm = function(modalType) {
        Swal.fire({
            title: '¿Cerrar formulario?',
            html: "Se perderán los datos ingresados en este formulario. <br> (No se guardarán los cambios)",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, cerrar',
            cancelButtonText: 'No, continuar',
            allowOutsideClick: false,
            allowEscapeKey: false,
            customClass: {
                container: 'no-select'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                localStorage.removeItem('draft_modal_data_' + modalType);
                localStorage.removeItem('draft_open_modal');
                if (modalType === 'proveedor' && modalProv) modalProv.hide();
                if (modalType === 'producto' && modalProd) modalProd.hide();
            }
        });
    };

    $(document).on('click', '.btn-confirm-close', function(e) {
        var modalId = $(this).closest('.modal').attr('id');
        var modalType = modalId.split('-')[1]; // proveedor o producto
        closeModalWithConfirm(modalType);
    });

    $(document).on('click', '.modal-body a, .modal-body button', function(e) {
        var text = $(this).text().toLowerCase();
        if ($(this).find('.fa-arrow-left').length > 0 || text.includes('volver') || text.includes('cancelar')) {
            if ($(this).attr('type') !== 'submit') {
                e.preventDefault();
                var modalId = $(this).closest('.modal').attr('id');
                var modalType = modalId.split('-')[1];
                closeModalWithConfirm(modalType);
            }
        }
    });

    // Detectar cierre de modales para limpiar el estado persistente tras reload (pero no el borrador si fue reload)
    // El borrador se limpia arriba si el usuario confirma. 
    // Si fue hide() por submit exitoso, se limpia en el callback de success.
    $(document).on('hidden.bs.modal', '#modal-proveedor, #modal-producto', function() {
        localStorage.removeItem('draft_open_modal');
    });

    // Sobrescribir comportamiento de botón Volver global para la Compra (limpiar borrador si confirma)
    $(document).off('click', '.btn-back-confirm').on('click', '.btn-back-confirm', function(e) {
        e.preventDefault();
        var url = $(this).attr('href');
        Swal.fire({
            title: '¿Desea abandonar la compra?',
            html: "Se perderá el borrador actual <br> (items y datos de factura).",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, abandonar',
            cancelButtonText: 'No, continuar',
            allowOutsideClick: false,
            allowEscapeKey: false,
            customClass: {
                container: 'no-select'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                clearDraft();
                window.location.href = url;
            }
        });
    });

    // MODALES: Carga Dinámica (Bootstrap 5 nativo)
    let modalProv = null;
    let modalProd = null;

    $('#open-modal-proveedor').on('click', function() {
        if (!modalProv) modalProv = new bootstrap.Modal(document.getElementById('modal-proveedor'));
        let url = '$urlGetFormProv'.replace(/ /g, '%20');
        
        $('#body-modal-proveedor').html('<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-3x text-primary"></i></div>');
        $.get(url, function(data) {
            $('#body-modal-proveedor').html(data);
        });
        modalProv.show();
        localStorage.setItem('draft_open_modal', 'proveedor');
    });

    $('#open-modal-producto').on('click', function() {
        if (!modalProd) modalProd = new bootstrap.Modal(document.getElementById('modal-producto'));
        let url = '$urlGetFormProd'.replace(/ /g, '%20');
        
        $('#body-modal-producto').html('<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-3x text-success"></i></div>');
        $.get(url, function(data) {
            $('#body-modal-producto').html(data);
        });
        modalProd.show();
        localStorage.setItem('draft_open_modal', 'producto');
    });

    // Guardado AJAX Proveedor
    $(document).on('submit', '#proveedor-ajax-form', function(e) {
        e.preventDefault();
        let form = $(this);
        $.post('$urlSaveProv'.replace(/ /g, '%20'), form.serialize(), function(data) {
            if (data.success) {
                localStorage.removeItem('draft_modal_data_proveedor');
                let newOption = new Option(data.nombre, data.id, true, true);
                $('#compra-proveedor_id').append(newOption).trigger('change');
                if (modalProv) modalProv.hide();
                Swal.fire('¡Éxito!', 'Proveedor registrado correctamente.', 'success');
            } else {
                Swal.fire('Error', data.errors.join('<br>'), 'error');
            }
        });
        return false;
    });

    // Guardado AJAX Producto
    $(document).on('submit', '#producto-form', function(e) {
        e.preventDefault();
        let formData = new FormData(this);
        $.ajax({
            url: '$urlSaveProd'.replace(/ /g, '%20'),
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(data) {
                if (data.success) {
                    localStorage.removeItem('draft_modal_data_producto');
                    if (modalProd) modalProd.hide();
                    Swal.fire('¡Éxito!', 'Producto registrado y agregado a la compra correctamente.', 'success');
                    addItem({
                        id: data.id,
                        nombre: data.nombre,
                        marca: data.marca_nombre || '',
                        costo: data.costo || 0
                    });
                } else {
                    Swal.fire('Error', data.errors.join('<br>'), 'error');
                }
            }
        });
        return false;
    });

    // Búsqueda de productos (Optimizado para Escáner y Enter)
    $('#busqueda-producto').on('keydown', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            let query = $(this).val().trim();
            if (query.length >= 1) {
                $.get('$urlBuscar', {q: query}, function(data) {
                    if (data.length === 0) {
                        // Solo preguntar si el código es numérico (Código de barras)
                        if (/^\d+$/.test(query)) {
                            promptNuevoProducto(query);
                        } else {
                            $('#resultados-busqueda').hide();
                        }
                    } else {
                        // Intentar encontrar coincidencia EXACTA de código primero (para escáner)
                        let exactMatch = data.find(p => p.codigo_barras === query || p.codigo_interno === query);
                        
                        if (exactMatch) {
                            addItem({
                                id: exactMatch.id, 
                                nombre: exactMatch.nombre, 
                                marca: exactMatch.marca_nombre, 
                                costo: exactMatch.costo
                            });
                            $('#busqueda-producto').val('').focus();
                            $('#resultados-busqueda').hide();
                        } else if (data.length === 1) {
                            // Si no hay coincidencia exacta de código pero solo hay 1 resultado total
                            let p = data[0];
                            addItem({
                                id: p.id, 
                                nombre: p.nombre, 
                                marca: p.marca_nombre, 
                                costo: p.costo
                            });
                            $('#busqueda-producto').val('').focus();
                            $('#resultados-busqueda').hide();
                        } else {
                            // Si hay varios y ninguno coincide exactamente el código, mostrar lista
                            $('#resultados-busqueda').show();
                        }
                    }
                });
            }
            return false;
        }
    });

    $('#busqueda-producto').on('input', function() {
        let query = $(this).val();
        if (query.length < 1) { $('#resultados-busqueda').hide(); return; }

        $.get('$urlBuscar', {q: query}, function(data) {
            let html = '';
            data.forEach(p => {
                let displayMarca = p.marca_nombre ? ` - <span class="text-muted small">\${p.marca_nombre}</span>` : '';
                html += `<button type="button" class="list-group-item list-group-item-action item-res py-3 border-bottom px-4" 
                            data-id="\${p.id}" 
                            data-nombre="\${p.nombre}" 
                            data-marca="\${p.marca_nombre || ''}"
                            data-costo="\${p.costo}">
                            <span class="fw-bold text-dark">\${p.nombre}</span> \${displayMarca}
                         </button>`;
            });
            if (data.length > 0) {
                $('#resultados-busqueda').html(html).show();
            } else {
                $('#resultados-busqueda').hide();
            }
        });
    });

    function promptNuevoProducto(barcode) {
        Swal.fire({
            title: 'Producto no encontrado',
            text: "¿Desea registrar el producto con el código: " + barcode + "?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, registrar ahora',
            cancelButtonText: 'Cancelar',
            allowOutsideClick: false, // Bloquear clic fuera
            allowEscapeKey: false,   // Bloquear tecla Esc
        }).then((result) => {
            if (result.isConfirmed) {
                // Abrir el modal de nuevo producto (ya existe el código de apertura en el botón arriba)
                $('#open-modal-producto').trigger('click');
                
                // Esperar a que el modal cargue el contenido AJAX para inyectar el código
                let checkExist = setInterval(() => {
                    let inputBarcode = $('#producto-codigo_barras');
                    if (inputBarcode.length) {
                        inputBarcode.val(barcode).trigger('change');
                        $('#producto-nombre').focus();
                        clearInterval(checkExist);
                    }
                }, 100);
                
                // Limpiar el buscador principal
                $('#busqueda-producto').val('');
                $('#resultados-busqueda').hide();
            }
        });
    }

    // Seleccionar producto
    $(document).on('click', '.item-res', function() {
        let p = $(this).data();
        addItem(p);
        $('#resultados-busqueda').hide();
        $('#busqueda-producto').val('');
        $('#busqueda-producto').focus();
    });

    function addItem(p) {
        let item = {
            producto_id: p.id,
            nombre: p.nombre,
            marca: p.marca,
            cantidad: 1,
            costo: p.costo,
            lote_codigo: '',
            fecha_vencimiento: '',
            uid: Date.now()
        };
        itemsCompra.push(item);
        renderTabla();
    }

    function renderTabla() {
        let html = '';
        if (itemsCompra.length > 0) $('#empty-state').hide();
        else $('#empty-state').show();

        itemsCompra.forEach((it, idx) => {
            let linea = (parseFloat(it.cantidad) || 0) * (parseFloat(it.costo) || 0);
            let displayMarca = it.marca ? `<div class="text-muted small">\${it.marca}</div>` : '';
            html += `<tr data-idx="\${idx}" class="align-middle">
                        <td class="text-center ps-3 align-middle">
                            <div class="fw-bold text-dark mb-0 text-center">\${it.nombre}</div>
                            \${displayMarca}
                        </td>
                        <td class="align-middle px-2"><input type="number" class="form-control form-control-sm change-val text-center fw-bold" data-idx="\${idx}" data-field="cantidad" value="\${it.cantidad}" min="1" style="height: 38px;"></td>
                        <td class="align-middle px-2"><input type="number" class="form-control form-control-sm change-val text-center" data-idx="\${idx}" data-field="costo" value="\${it.costo}" step="0.01" style="height: 38px;"></td>
                        <td class="align-middle px-2">
                            <div class="input-group input-group-sm" style="height: 38px;">
                                <input type="text" class="form-control change-val text-center bg-light" data-idx="\${idx}" data-field="lote_codigo" value="\${it.lote_codigo || ''}" placeholder="Ej: L123" style="height: 38px;">
                                <button type="button" class="btn btn-outline-secondary gen-lote-item d-flex align-items-center" data-idx="\${idx}" title="Generar lote" style="height: 38px;">
                                    <i class="fas fa-magic small"></i>
                                </button>
                            </div>
                        </td>
                        <td class="align-middle px-2"><input type="date" class="form-control form-control-sm change-val text-center bg-light" data-idx="\${idx}" data-field="fecha_vencimiento" value="\${it.fecha_vencimiento}" style="height: 38px;"></td>
                        <td class="text-end fw-bold row-total fs-6 text-primary pe-3 align-middle">$\${linea.toFixed(2)}</td>
                        <td class="text-center align-middle"><button type="button" class="btn btn-sm text-danger remove-item" data-idx="\${idx}"><i class="fas fa-trash-alt"></i></button></td>
                    </tr>`;
        });

        $('#tabla-compras tbody').html(html);
        if (itemsCompra.length > 0) {
            $('#tabla-compras tbody').append(`
                <tr>
                    <td colspan="7" class="text-center py-2 bg-light-subtle">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i> Si no cuenta con el número de lote, puede generarlo dando clic en el icono <i class="fas fa-magic"></i> de cada fila.
                        </small>
                    </td>
                </tr>
            `);
        }
        calculateTotals();
    }

    $(document).on('click', '.gen-lote-item', function() {
        let idx = $(this).data('idx');
        let code = 'L' + Date.now().toString().slice(-6);
        itemsCompra[idx].lote_codigo = code;
        renderTabla();
    });

    function calculateTotals() {
        let total = 0;
        itemsCompra.forEach((it, idx) => {
            let linea = (parseFloat(it.cantidad) || 0) * (parseFloat(it.costo) || 0);
            total += linea;
            $(`#tabla-compras tr[data-idx="\${idx}"] .row-total`).text('$' + linea.toLocaleString('en-US', {minimumFractionDigits: 2}));
        });

        $('#display-total').text('$' + total.toLocaleString('en-US', {minimumFractionDigits: 2}));
        $('#input-total-final').val(total);
        $('#input-items-json').val(JSON.stringify(itemsCompra));

        // Guardar items en borrador
        localStorage.setItem('draft_compra_items', JSON.stringify(itemsCompra));
    }

    $(document).on('input change', '.change-val', function() {
        let idx = $(this).data('idx');
        let field = $(this).data('field');
        itemsCompra[idx][field] = $(this).val();
        calculateTotals();
    });

    $(document).on('click', '.remove-item', function() {
        let idx = $(this).data('idx');
        itemsCompra.splice(idx, 1);
        renderTabla();
    });
    // Generar Folio Interno
    $('#btn-generar-folio').on('click', function() {
        let now = new Date();
        let datePart = now.getFullYear() + String(now.getMonth() + 1).padStart(2, '0') + String(now.getDate()).padStart(2, '0');
        let timePart = String(now.getHours()).padStart(2, '0') + String(now.getMinutes()).padStart(2, '0');
        let folio = 'SN-' + datePart + '-' + timePart;
        $('#numero-documento-input').val(folio);
        Swal.fire({
            icon: 'info',
            title: 'Folio generado',
            text: 'Se ha asignado el folio: ' + folio,
            timer: 2000,
            showConfirmButton: false
        });
    });
    // Sincronizar visor de fecha
    window.actualizarFechaDisplay = function(fechaStr) {
        if(!fechaStr) return;
        let partes = fechaStr.split('-');
        let fechaFormateada = partes[2] + '/' + partes[1] + '/' + partes[0];
        $('#fecha-display').text(fechaFormateada);
        
        // Efecto visual de actualización
        $('#fecha-display').fadeOut(100).fadeIn(100);
    };

    // Foco persistente: Regresar siempre al buscador ante clics fuera de inputs/botones
    $(document).on('click', (e) => {
        if(!$(e.target).closest('input, button, select, .modal').length) {
            $('#busqueda-producto').focus();
        }
    });

    // Foco inicial
    setTimeout(() => $('#busqueda-producto').focus(), 500);

    // --- Inicialización Final del Borrador ---
    loadDraft();
    $(document).on('change input', '#compra-proveedor_id, #compra-tipo_documento, #numero-documento-input, #fecha-emision-input', saveDraftFields);

    // Validar antes de enviar la compra
    $('#compra-form').on('submit', function(e) {
        if (itemsCompra.length === 0) {
            e.preventDefault();
            Swal.fire('Error', 'Debe agregar al menos un producto a la compra.', 'error');
            return false;
        }

        let faltaLote = [];
        let faltaVencimiento = [];
        itemsCompra.forEach(it => {
            if (!it.lote_codigo || !it.lote_codigo.trim()) {
                faltaLote.push(it.nombre);
            }
            if (!it.fecha_vencimiento || !it.fecha_vencimiento.trim()) {
                faltaVencimiento.push(it.nombre);
            }
        });

        if (faltaLote.length > 0 || faltaVencimiento.length > 0) {
            e.preventDefault();
            let msg = '';
            if (faltaLote.length > 0) {
                msg += '<div class="text-center mb-3"><strong><i class="fas fa-boxes text-danger me-1"></i> Número de lote faltante en:</strong><br><span class="text-muted small">' + faltaLote.join('<br>') + '</span></div>';
            }
            if (faltaVencimiento.length > 0) {
                msg += '<div class="text-center"><strong><i class="far fa-calendar-times text-danger me-1"></i> Fecha de vencimiento faltante en:</strong><br><span class="text-muted small">' + faltaVencimiento.join('<br>') + '</span></div>';
            }
            Swal.fire({
                title: 'Faltan datos requeridos',
                html: msg,
                icon: 'error',
                confirmButtonColor: '#3b82f6',
                allowOutsideClick: false,
                allowEscapeKey: false
            });
            return false;
        }

        // Limpiar el borrador de LocalStorage al enviar con éxito
        clearDraft();
    });
JS;
$this->registerJs($js);
?>

<style>
    .focus-none:focus { border: none !important; box-shadow: none !important; }
    #resultados-busqueda button:last-child { border-bottom: none !important; }
    .table thead th { font-size: 0.75rem; letter-spacing: 0.05em; color: #64748b; }
    .form-control-lg, .form-select-lg { font-size: 1rem; border-radius: 12px; }
    .modal-xl { max-width: 90%; }
    
    /* Desactivar vibración de modal estático */
    .modal-static .modal-dialog {
        transform: none !important;
    }

    /* Ocultar solo migas de pan redundantes en modales */
    .modal-body .breadcrumb { 
        display: none !important; 
    }

    /* Expandir formularios en modales - Simplificado */
    .modal-body .row {
        margin-right: 0 !important;
        margin-left: 0 !important;
    }
    
    /* Eliminar tarjetas y rellenos duplicados en modales */
    .modal-body .card {
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
    }
    .modal-body {
        padding: 1.5rem !important;
    }
    /* El modal de proveedor usa el formulario completo, sin card wrapper extra */
    #modal-proveedor .modal-body {
        padding: 0.5rem 1rem !important;
    }
    #modal-proveedor .proveedor-form {
        padding: 0 !important;
    }

</style>
<?php

?>
