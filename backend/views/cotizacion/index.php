<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\BootstrapPluginAsset;

BootstrapPluginAsset::register($this);
$this->registerJsFile('@web/js/currency-input.js?v=' . filemtime(Yii::getAlias('@webroot/js/currency-input.js')), ['depends' => [\yii\web\JqueryAsset::class]]);
$this->title = 'Cotizaciones';
?>

<style>
    body { user-select: none; }
    .quoter-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 20px;
    }
    .quoter-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-end;
        gap: 12px;
        margin-bottom: 1.25rem;
    }
    .quoter-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0 0 2px;
        letter-spacing: -0.01em;
    }
    .quoter-header p {
        color: var(--pos-text-muted);
        font-size: 0.925rem;
        margin: 0;
    }
    .input-with-icon { position: relative; }
    .input-with-icon i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--pos-text-muted);
    }
    .input-with-icon input {
        padding-left: 42px !important;
        border-radius: var(--pos-radius-md);
        border: 1px solid var(--pos-border-strong);
        background: var(--pos-surface);
        color: var(--pos-text);
    }
    .input-with-icon input:focus {
        border-color: var(--pos-primary);
        box-shadow: 0 0 0 3px var(--pos-primary-soft);
    }
    .item-row { transition: background-color 120ms ease-out; }
    .item-row:hover { background-color: var(--pos-surface-low); }
    .quoter-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        padding: 18px 20px;
        background: var(--pos-surface-low);
        border-top: 1px solid var(--pos-border);
    }
    #modal-confirm-clear .modal-content {
        background: var(--pos-surface);
        border: 1px solid var(--pos-border);
        border-radius: var(--pos-radius-lg);
        color: var(--pos-text);
    }
    #modal-confirm-clear .modal-header {
        border-bottom: 1px solid var(--pos-border);
        padding: 16px 20px;
    }
    #modal-confirm-clear .modal-footer {
        background: var(--pos-surface-low);
        border-top: 1px solid var(--pos-border);
        padding: 12px 20px;
    }
</style>

<div class="quoter-container">
    <div class="quoter-header">
        <div>
            <h1 class="font-editorial">Cotizaciones</h1>
            <p>Generar presupuestos informativos en PDF.</p>
        </div>
        <div class="small" style="color: var(--pos-text-muted);">
            Usuario: <?= Html::encode(Yii::$app->user->identity->username ?? '') ?>
        </div>
    </div>

    <div class="row g-3">
        <!-- BUSCADOR -->
        <div class="col-12">
            <div class="editorial-card p-3 p-md-4">
                <div class="input-with-icon">
                    <i class="fas fa-barcode"></i>
                    <input type="text" id="q-search" class="form-control form-control-lg" placeholder="Escanear o escribir el nombre del producto..." autofocus autocomplete="off">
                </div>
                <div id="q-results-container" class="mt-3" style="display:none;">
                    <div class="editorial-card overflow-hidden">
                        <div class="table-responsive">
                            <table class="table editorial-table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th class="text-start">Producto</th>
                                        <th class="text-center">Existencia</th>
                                        <th class="text-end">Precio</th>
                                        <th class="text-end" style="width: 150px;">Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="q-results-body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LISTA DE COTIZACIÓN -->
        <div class="col-12">
            <div class="editorial-card overflow-hidden">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3" style="border-bottom: 1px solid var(--pos-border);">
                    <h2 class="font-editorial mb-0" style="font-size: 1.15rem; font-weight: 600; color: var(--pos-text);">Detalle del presupuesto</h2>
                    <button class="btn btn-sm btn-editorial-danger opacity-50" id="btn-clear-q" disabled><i class="fas fa-trash me-1"></i>Limpiar todo</button>
                </div>
                <div class="table-responsive">
                    <table class="table editorial-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="text-start ps-4">Descripción</th>
                                <th class="text-end">Precio unit.</th>
                                <th class="text-center" style="width: 100px;">Cant.</th>
                                <th class="text-center" style="width: 170px;">Descuento</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-center" style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody id="q-cart-body">
                            <tr>
                                <td colspan="6" class="text-center py-5" style="color: var(--pos-text-muted);">
                                    No hay productos en la cotización actual.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="quoter-footer">
                    <div class="d-flex flex-wrap align-items-end gap-4">
                        <div>
                            <span class="small d-block" style="color: var(--pos-text-muted);">Subtotal de artículos</span>
                            <div class="fw-semibold font-tabular fs-5" style="color: var(--pos-text);" id="q-subtotal">$0.00</div>
                        </div>
                        <div>
                            <span class="small d-block" style="color: var(--pos-text-muted);">Descuento global</span>
                            <div class="input-group input-group-sm mt-1" style="width: 185px;">
                                <input type="text" id="q-global-desc" class="form-control text-center font-tabular" style="border-color: var(--pos-border-strong);" value="0.00" data-no-normalize>
                                <button class="btn btn-editorial-neutral px-2" id="btn-toggle-global-desc">
                                    <i class="fas fa-percent"></i> Porcentual
                                </button>
                            </div>
                        </div>
                        <div>
                            <span class="small d-block" style="color: var(--pos-text-muted);">Total con descuentos</span>
                            <div class="fw-semibold font-tabular fs-3" style="color: var(--pos-success); line-height: 1.15;" id="q-total">$0.00</div>
                        </div>
                    </div>
                    <button class="btn btn-editorial-primary px-4 py-2" id="btn-generate-pdf" disabled>
                        <i class="fas fa-file-pdf me-2"></i> Generar PDF informativo
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<iframe id="p-frame" style="display:none;"></iframe>

<!-- Modal de Confirmación para Limpiar -->
<div class="modal fade" id="modal-confirm-clear" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial mb-0">Confirmar acción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-0" style="color: var(--pos-text);">¿Eliminar todos los productos de la cotización actual? Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-editorial-neutral px-3 py-2" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-sm btn-editorial-danger px-3 py-2" id="btn-do-clear-q">Eliminar todo</button>
            </div>
        </div>
    </div>
</div>

<?php
$urlS = Url::to(['pos/buscar-producto']);
$urlG = Url::to(['cotizacion/generar-pdf']);
$js = <<<JS
const QUOTER = {
    items: [],
    globalDesc: 0,
    globalDescType: 0, // 0:%, 1:$
    
    init: function() {
        this.load();
        this.events();
        this.render();
    },

    events: function() {
        $(window).on('beforeunload', () => this.save());

        // Inicializar CurrencyInput en descuento global
        CurrencyInput.init('#q-global-desc');

        $('#q-search').on('input', (e) => {
            const q = $(e.currentTarget).val().trim();
            if(q.length >= 1) this.search(q);
            else $('#q-results-container').fadeOut(200);
        });

        $('#q-search').on('keypress', (e) => {
            if(e.which === 13) {
                const q = $(e.currentTarget).val().trim();
                if(q) this.quickAdd(q);
            }
        });

        $(document).on('click', '.q-add-btn', (e) => {
            const btn = $(e.currentTarget);
            const qtyInput = btn.closest('tr').find('.qty-q-modal');
            const qty = parseInt(qtyInput.val()) || 1;
            const p = JSON.parse(btn.attr('data-json'));
            
            this.add(p, qty);
            $('#q-search').val('').focus();
            $('#q-results-container').hide();
        });

        $(document).on('click', '.q-rem-btn', (e) => {
            const idx = $(e.currentTarget).data('idx');
            this.items.splice(idx, 1);
            this.render();
        });

        $(document).on('input', '.q-qty, .q-desc', (e) => {
            this.recalcularTotales();
        });

        // Al presionar Enter en cualquier input de la tabla, regresar al buscador
        $(document).on('keypress', '.q-qty, .q-desc, #q-global-desc', (e) => {
            if(e.which === 13) {
                $('#q-search').focus();
            }
        });

        $(document).on('click', '.btn-toggle-desc', (e) => {
            const idx = $(e.currentTarget).data('idx');
            this.items[idx].descType = (this.items[idx].descType + 1) % 3;
            this.render();
            $('#q-search').focus();
        });

        $('#q-global-desc').on('input', (e) => {
            this.recalcularTotales();
        });

        $('#btn-toggle-global-desc').on('click', () => {
            this.globalDescType = this.globalDescType === 0 ? 1 : 0;
            const btn = $('#btn-toggle-global-desc');
            const label = this.globalDescType === 0 ? '<i class="fas fa-percent"></i> Porcentual' : '<i class="fas fa-dollar-sign"></i> Monto fijo';
            btn.html(label);
            this.recalcularTotales();
        });

        $('#btn-clear-q').on('click', () => {
            const modal = new bootstrap.Modal(document.getElementById('modal-confirm-clear'));
            modal.show();
        });

        $('#btn-do-clear-q').on('click', () => {
            this.items = [];
            this.globalDesc = 0;
            $('#q-global-desc').val('0.00');
            CurrencyInput.lastVal['#q-global-desc'] = '0.00';
            this.render();
            bootstrap.Modal.getInstance(document.getElementById('modal-confirm-clear')).hide();
            $('#q-search').focus();
        });

        // Asegurar foco al cerrar el modal (por cualquier vía)
        $('#modal-confirm-clear').on('hidden.bs.modal', () => {
            $('#q-search').focus();
        });

        $('#btn-generate-pdf').on('click', () => this.generatePdf());

        // Foco persistente: Regresar siempre al buscador ante clics fuera de inputs/botones
        $(document).on('click', (e) => {
            if(!$(e.target).closest('input, button, select, .modal, .item-row').length) {
                $('#q-search').focus();
            }
        });

        // Reforzar regreso al buscador después de cualquier click en un botón de acción
        $(document).on('mouseup', 'button, .q-rem-btn', () => {
            setTimeout(() => {
                if (!$(':focus').is('input')) {
                    $('#q-search').focus();
                }
            }, 50);
        });

        // Bloquear escritura de decimales y caracteres no numéricos
        $(document).on('keypress', '.q-qty, .qty-q-modal', function(e) {
            if (e.which < 48 || e.which > 57) e.preventDefault();
        });
    },

    save: function() {
        const data = {
            items: this.items,
            globalDesc: this.globalDesc,
            globalDescType: this.globalDescType
        };
        localStorage.setItem('quoter_data', JSON.stringify(data));
    },

    load: function() {
        const raw = localStorage.getItem('quoter_data');
        if (raw) {
            try {
                const data = JSON.parse(raw);
                this.items = data.items || [];
                this.globalDesc = data.globalDesc || 0;
                this.globalDescType = data.globalDescType || 0;
                const valFormateado = Number(this.globalDesc).toFixed(2);
                $('#q-global-desc').val(valFormateado);
                CurrencyInput.lastVal['#q-global-desc'] = valFormateado;
                const label = this.globalDescType === 0 ? '<i class="fas fa-percent"></i> Porcentual' : '<i class="fas fa-dollar-sign"></i> Monto fijo';
                $('#btn-toggle-global-desc').html(label);
            } catch (e) {
                console.error("Error cargando datos de localStorage", e);
            }
        }
    },

    recalcularTotales: function() {
        let subtotal = 0;
        let total = 0;

        $('#q-cart-body tr.item-row').each((idx, tr) => {
            const \$tr = \$(tr);
            const qtyInput = \$tr.find('.q-qty');
            const descInput = \$tr.find('.q-desc');
            const idxVal = qtyInput.data('idx');
            
            if (idxVal !== undefined) {
                const item = this.items[idxVal];
                item.qty = parseInt(qtyInput.val()) || 0;
                item.desc = parseFloat(descInput.val()) || 0;

                const lineSubtotal = item.precio * item.qty;
                let lineTotal = lineSubtotal;

                if (item.descType === 0) { // %
                    lineTotal = lineSubtotal * (1 - (item.desc / 100));
                } else if (item.descType === 1) { // Fixed Total
                    lineTotal = lineSubtotal - item.desc;
                } else { // Fixed Unit
                    lineTotal = (item.precio - item.desc) * item.qty;
                }
                
                if(lineTotal < 0) lineTotal = 0;

                subtotal += lineSubtotal;
                total += lineTotal;

                \$tr.find('td.fw-bold').text('$' + lineTotal.toFixed(2));
            }
        });

        this.globalDesc = parseFloat(\$('#q-global-desc').val()) || 0;
        let totalFinal = total;
        if (this.globalDesc > 0) {
            if (this.globalDescType === 0) { // %
                totalFinal = total * (1 - (this.globalDesc / 100));
            } else { // $
                totalFinal = total - this.globalDesc;
            }
        }
        if (totalFinal < 0) totalFinal = 0;

        \$('#q-subtotal').text('$' + subtotal.toFixed(2));
        \$('#q-total').text('$' + totalFinal.toFixed(2));
        this.save();
    },

    escapeHtml: function(str) {
        return String(str ?? '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[ch]));
    },

    search: function(q) {
        $.get('$urlS', { q: q }, (res) => {
            const b = $('#q-results-body');
            b.empty();
            if(res.length > 0) {
                res.forEach(p => {
                    const pj = JSON.stringify(p).replace(/'/g, "&apos;");
                    const pillClass = p.stock > 0 ? 'editorial-pill-success' : 'editorial-pill-danger';
                    b.append(`
                        <tr class="item-row">
                            <td class="text-start"><strong>\${this.escapeHtml(p.nombre)}</strong><br><small style="color: var(--pos-text-muted);">\${this.escapeHtml(p.codigo_barras || '-')}</small></td>
                            <td class="text-center"><span class="editorial-pill font-tabular \${pillClass}">\${this.escapeHtml(p.stock)} \${this.escapeHtml(p.unidad)}</span></td>
                            <td class="text-end font-tabular fw-semibold">$\${p.precio.toFixed(2)}</td>
                            <td class="text-end">
                                <div class="input-group input-group-sm" style="width: 120px; margin-left: auto;">
                                    <input type="number" class="form-control qty-q-modal font-tabular text-center" style="border-color: var(--pos-border-strong);" value="1" min="1" step="1">
                                    <button class="btn btn-editorial-primary q-add-btn" data-json='\${pj}'><i class="fas fa-plus"></i></button>
                                </div>
                            </td>
                        </tr>
                    `);
                });
                $('#q-results-container').fadeIn(200);
            } else {
                $('#q-results-container').hide();
            }
        });
    },

    quickAdd: function(code) {
        $.get('$urlS', { q: code }, (res) => {
            if(res.length > 0) {
                const p = res.find(i => i.codigo_barras === code || i.codigo_interno === code) || res[0];
                this.add(p);
                $('#q-search').val('').focus();
                $('#q-results-container').hide();
            }
        });
    },

    add: function(p, qty = 1) {
        const exist = this.items.find(i => i.id === p.id);
        if(exist) {
            exist.qty += qty;
        } else {
            this.items.push({
                id: p.id,
                nombre: p.nombre,
                precio: p.precio,
                qty: qty,
                desc: 0,
                descType: 0 // 0:%, 1:Fixed Total, 2:Fixed Unit
            });
        }
        this.render();
    },

    render: function(isEditing = false) {
        // Capturar qué elemento tiene el foco actualmente
        const activeElementId = document.activeElement.id;
        const activeIdx = $(document.activeElement).data('idx');
        const activeClass = $(document.activeElement).hasClass('q-qty') ? 'q-qty' : ($(document.activeElement).hasClass('q-desc') ? 'q-desc' : null);

        // Capturar valores actuales antes de limpiar
        const oldValues = {};
        $('#q-cart-body tr').each(function() {
            const qtyInput = $(this).find('.q-qty');
            const idx = qtyInput.data('idx');
            if(idx !== undefined) {
                oldValues[idx] = {
                    qty: parseInt(qtyInput.val()) || 0,
                    desc: parseFloat($(this).find('.q-desc').val()) || 0
                };
            }
        });

        const b = $('#q-cart-body');
        b.empty();
        
        if(this.items.length === 0) {
            b.append('<tr><td colspan="6" class="text-center py-5" style="color: var(--pos-text-muted);">No hay productos en la cotización actual.</td></tr>');
            $('#q-subtotal, #q-total').text('$0.00');
            $('#btn-generate-pdf, #btn-clear-q').prop('disabled', true).addClass('opacity-50');
            if (!isEditing) $('#q-search').focus();
            return;
        }

        let subtotal = 0;
        let total = 0;

        this.items.forEach((item, idx) => {
            // Restaurar si existía edición previa (esto evita que el render pise lo que el usuario está escribiendo)
            if(oldValues[idx]) {
                item.qty = oldValues[idx].qty;
                item.desc = oldValues[idx].desc;
            }

            const lineSubtotal = item.precio * item.qty;
            let lineTotal = lineSubtotal;
            let descLabel = '';

            if (item.descType === 0) { // %
                lineTotal = lineSubtotal * (1 - (item.desc / 100));
                descLabel = '%';
            } else if (item.descType === 1) { // Fixed Total
                lineTotal = lineSubtotal - item.desc;
                descLabel = '$';
            } else { // Fixed Unit
                lineTotal = (item.precio - item.desc) * item.qty;
                descLabel = '$/u';
            }
            
            if(lineTotal < 0) lineTotal = 0;

            subtotal += lineSubtotal;
            total += lineTotal;

            const modeIcons = ['fa-percent', 'fa-dollar-sign', 'fa-coins'];
            const modeLabels = ['Porcentual', 'Fijo total', 'Fijo unitario'];
            const modeTitles = ['Porcentaje', 'Monto fijo total', 'Monto fijo por unidad'];

            b.append(`
                <tr class="item-row">
                    <td class="text-start ps-4"><strong>\${this.escapeHtml(item.nombre)}</strong></td>
                    <td class="text-end font-tabular">$\${item.precio.toFixed(2)}</td>
                    <td class="text-center">
                        <input type="number" class="form-control form-control-sm q-qty font-tabular text-center mx-auto" style="width: 75px; border-color: var(--pos-border-strong);" value="\${item.qty}" min="1" step="1" data-idx="\${idx}">
                    </td>
                    <td class="text-center">
                        <div class="input-group input-group-sm mx-auto" style="width: 165px;">
                            <input type="text" class="form-control q-desc font-tabular text-center" style="border-color: var(--pos-border-strong);" value="\${Number(item.desc || 0).toFixed(2)}" data-idx="\${idx}" data-no-normalize>
                            <button class="btn btn-editorial-neutral btn-toggle-desc px-2" data-idx="\${idx}" title="\${modeTitles[item.descType]}">
                                <i class="fas \${modeIcons[item.descType]} me-1"></i>\${modeLabels[item.descType]}
                            </button>
                        </div>
                    </td>
                    <td class="text-end fw-bold font-tabular">$\${lineTotal.toFixed(2)}</td>
                    <td class="text-center">
                        <button class="btn btn-link p-0 q-rem-btn" style="color: var(--pos-danger);" data-idx="\${idx}" aria-label="Quitar"><i class="fas fa-times-circle"></i></button>
                    </td>
                </tr>
            `);
        });

        let totalFinal = total;
        if (this.globalDesc > 0) {
            if (this.globalDescType === 0) { // %
                totalFinal = total * (1 - (this.globalDesc / 100));
            } else { // $
                totalFinal = total - this.globalDesc;
            }
        }
        if (totalFinal < 0) totalFinal = 0;

        $('#q-subtotal').text('$' + subtotal.toFixed(2));
        $('#q-total').text('$' + totalFinal.toFixed(2));
        $('#btn-generate-pdf, #btn-clear-q').prop('disabled', false).removeClass('opacity-50');

        // Restaurar foco si era un input de la tabla
        if (activeClass && activeIdx !== undefined) {
            const target = b.find(`.\${activeClass}[data-idx="\${activeIdx}"]`);
            if (target.length) {
                target.focus();
                // Poner cursor al final (opcional, para inputs de número suele ser automático)
            }
        } else if (!isEditing) {
            $('#q-search').focus(); // Mantener foco por defecto en el buscador
        }

        // Inicializar CurrencyInput en los descuentos de cada fila
        $('.q-desc').not('.has-currency-input').each(function() {
            $(this).addClass('has-currency-input');
            CurrencyInput.init(this);
        });

        this.save();
    },

    generatePdf: async function() {
        let fileHandle = null;
        if ('showSaveFilePicker' in window) {
            try {
                fileHandle = await window.showSaveFilePicker({
                    suggestedName: 'Cotizacion_POS_' + new Date().toISOString().slice(0,10).replace(/-/g, '') + '.pdf',
                    types: [{
                        description: 'Documento PDF',
                        accept: { 'application/pdf': ['.pdf'] }
                    }]
                });
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                console.warn('showSaveFilePicker cancelado o no disponible:', err);
            }
        }

        const btn = $('#btn-generate-pdf');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Generando...');
        
        Swal.fire({
            title: 'Generando cotización...',
            html: 'Por favor espere mientras se prepara el PDF.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        try {
            const res = await $.post('$urlG', { 
                _csrf: yii.getCsrfToken(),
                items: this.items, 
                globalDesc: this.globalDesc,
                globalDescType: this.globalDescType,
                total: $('#q-total').text() 
            });

            if (!res.success) throw new Error(res.message);

            if (fileHandle) {
                const response = await fetch(res.pdf_url);
                if (!response.ok) throw new Error('Error al descargar el PDF generado.');
                const blob = await response.blob();

                const writable = await fileHandle.createWritable();
                await writable.write(blob);
                await writable.close();

                Swal.fire({
                    icon: 'success',
                    title: '¡Guardado!',
                    text: 'La cotización se guardó correctamente.',
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                Swal.close();
                descargaTradicional(res.pdf_url, 'Cotizacion_POS.pdf');
            }
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'No se pudo generar la cotización.'
            });
        } finally {
            btn.prop('disabled', false).html('<i class="fas fa-file-pdf me-2"></i> Generar PDF informativo');
        }
    }
};

$(document).ready(() => {
    QUOTER.init();
    setTimeout(() => $('#q-search').focus(), 500);
});
JS;
$this->registerJs($js);
?>
