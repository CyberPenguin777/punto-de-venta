<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$this->title = 'Punto de venta (POS) - Punto de venta';
?>
<div class="pos-container py-2">
    <div class="row">
        <!-- Columna Izquierda: Buscador y Carrito -->
        <div class="col-md-8">
            <div class="card shadow-sm mb-3">
                <div class="card-body p-2">
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-barcode text-muted"></i></span>
                        <input type="text" id="pos-search" class="form-control border-start-0 ps-0" placeholder="Escanear código de barras o buscar producto..." autofocus autocomplete="off">
                    </div>
                    <div id="search-results" class="list-group shadow position-absolute w-100 d-none" style="z-index: 1000; max-height: 300px; overflow-y: auto;"></div>
                </div>
            </div>

            <div class="card shadow-sm" style="min-height: 500px;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> Carrito de Ventas</h5>
                    <button class="btn btn-outline-danger btn-sm" onclick="pos.clearCart()"><i class="fas fa-trash-alt"></i> Vaciar</button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="cart-table">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 40%">Producto</th>
                                    <th class="text-center">Precio</th>
                                    <th class="text-center" style="width: 15%">Cantidad</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-center" style="width: 5%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Items dinámicos -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div id="empty-cart-msg" class="text-center py-5">
                    <i class="fas fa-shopping-basket fa-4x text-light mb-3"></i>
                    <p class="text-muted">El carrito está vacío. Empieza a buscar productos.</p>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: Totales y Pago -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-3 text-white" style="background: var(--primary-color);">
                <div class="card-body p-4 text-center">
                    <h6 class="text-uppercase small mb-2" style="opacity: 0.8">Total a Pagar</h6>
                    <h1 class="display-4 fw-bold mb-0 text-white">$<span id="total-display">0.00</span></h1>
                </div>
            </div>

            <div class="card shadow-sm mb-3 text-dark">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal:</span>
                        <span class="fw-bold">$<span id="subtotal-display">0.00</span></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Impuestos:</span>
                        <span class="fw-bold text-info">$<span id="tax-display">0.00</span></span>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label small text-muted">Método de Pago</label>
                        <select id="payment-method" class="form-select form-select-lg">
                            <option value="EFECTIVO">EFECTIVO</option>
                            <option value="TARJETA">TARJETA BANCARIA</option>
                            <option value="TRANSFERENCIA">TRANSFERENCIA / QR</option>
                        </select>
                    </div>
                    <div class="mb-3" id="cash-received-container">
                        <label class="form-label small text-muted">Monto Recibido</label>
                        <div class="input-group input-group-lg border-warning shadow-sm">
                            <span class="input-group-text">$</span>
                            <input type="number" id="cash-received" class="form-control" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mb-3 p-2 bg-light rounded" id="change-container">
                        <span class="h5 mb-0">Cambio:</span>
                        <span class="h5 mb-0 fw-bold text-success">$<span id="change-display">0.00</span></span>
                    </div>
                    
                    <button class="btn btn-success btn-lg w-100 py-3 shadow" id="btn-pay" onclick="pos.processPayment()">
                        <i class="fas fa-check-circle me-2"></i> FINALIZAR VENTA (F2)
                    </button>
                </div>
            </div>

            <div class="alert alert-info border-0 shadow-sm small">
                <i class="fas fa-info-circle me-1"></i> Use <strong>F2</strong> para procesar el pago rápido. 
                El foco siempre vuelve al buscador después de cada acción.
            </div>
        </div>
    </div>
</div>

<!-- Iframe oculto para impresión -->
<iframe id="print-frame" style="display:none;"></iframe>

<!-- Modal Success / Ticket -->
<div class="modal fade" id="modalVentaExitosa" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm">
        <div class="modal-content text-center p-4">
            <div class="text-success mb-3">
                <i class="fas fa-check-circle fa-5x"></i>
            </div>
            <h4>Venta Realizada</h4>
            <p class="text-muted" id="ticket-number-msg"></p>
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">Siguiente Venta</button>
                <button type="button" class="btn btn-outline-secondary" onclick="pos.printTicket($('#ticket-number-msg').data('venta-id'))">Re-imprimir Ticket</button>
            </div>
        </div>
    </div>
</div>

<style>
.pos-container { min-height: calc(100vh - 120px); }
#cart-table th { font-weight: 600; font-size: 0.8rem; letter-spacing: 0.05rem; }
.card { border-radius: 12px; border: none; }
#pos-search:focus { box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.15); border-color: var(--primary-color); }
.quantity-input { width: 60px; text-align: center; border: 1px solid #dee2e6; border-radius: 4px; font-weight: 600; }
.quantity-btn { padding: 0.25rem 0.5rem; line-height: 1; border: 1px solid #dee2e6; background: #fff; font-weight: bold; border-radius: 4px; }
.quantity-btn:hover { background: #f8f9fa; }
body { background: #f1f5f9 !important; }
</style>

<?php
$urlSearch = Url::to(['pos/buscar-producto']);
$urlPay = Url::to(['pos/pagar']);
$js = <<<JS
const pos = {
    cart: [],
    isProcessing: false,
    
    init: function() {
        this.bindEvents();
        this.updateUI();
    },

    bindEvents: function() {
        const _this = this;
        $('#pos-search').on('keyup', function(e) {
            const q = $(this).val();
            if (q.length > 2) {
                _this.search(q);
            } else {
                $('#search-results').addClass('d-none');
            }
        });

        $('#cash-received').on('input', function() {
            _this.calculateChange();
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'F2') {
                e.preventDefault();
                _this.processPayment();
            }
        });

        // Evitar que el buscador robe el foco si ya estamos en un input
        $(document).on('click', function(e) {
            if (!$(e.target).closest('input, select, textarea, button, .list-group-item').length) {
                $('#pos-search').focus();
            }
        });

        // Al presionar Enter en cash-received o inputs de cantidad, no perder foco erráticamente
        $('#cash-received').on('keypress', function(e) {
            if (e.which === 13) {
                _this.processPayment();
            }
        });
    },

    search: function(q) {
        const _this = this;
        $.get('$urlSearch', { q: q }, function(data) {
            if (data.length === 1 && q.length > 8) { // Probable barcode
                 _this.addToCart(data[0]);
                 $('#pos-search').val('').focus();
                 $('#search-results').addClass('d-none');
            } else if (data.length > 0) {
                _this.renderSearchResults(data);
            }
        });
    },

    renderSearchResults: function(results) {
        const _this = this;
        let html = '';
        results.forEach(p => {
            html += `<a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" onclick="event.preventDefault(); pos.addToCart(\${JSON.stringify(p).replace(/"/g, '&quot;')})">
                <div>
                    <h6 class="mb-0">\${p.nombre}</h6>
                    <small class="text-muted">Stock: \${p.stock} \${p.unidad}</small>
                </div>
                <span class="badge bg-primary rounded-pill">$ \${p.precio.toFixed(2)}</span>
            </a>`;
        });
        $('#search-results').html(html).removeClass('d-none');
    },

    addToCart: function(product) {
        if (typeof product === 'string') product = JSON.parse(product);
        
        const existing = this.cart.find(item => item.id === product.id);
        if (existing) {
            if (existing.cantidad < product.stock) {
                existing.cantidad++;
            } else {
                alert('Stock máximo alcanzado.');
            }
        } else {
            this.cart.push({
                producto_id: product.id,
                nombre: product.nombre,
                precio: product.precio,
                cantidad: 1,
                stock_max: product.stock,
                impuesto_porcentaje: product.impuesto_porcentaje,
                subtotal: product.precio
            });
        }
        
        $('#search-results').addClass('d-none');
        $('#pos-search').val('').focus();
        this.updateUI();
    },

    updateQuantity: function(index, delta) {
        const item = this.cart[index];
        const newQty = parseInt(item.cantidad) + delta;
        if (newQty > 0 && newQty <= item.stock_max) {
            item.cantidad = newQty;
            this.updateUI();
        }
    },

    updateQuantityManual: function(index, value) {
        const item = this.cart[index];
        const newQty = parseInt(value);
        if (!isNaN(newQty) && newQty > 0) {
            if (newQty <= item.stock_max) {
                item.cantidad = newQty;
            } else {
                alert('Stock insuficiente (Máximo: ' + item.stock_max + ')');
                item.cantidad = item.stock_max;
            }
        } else {
            item.cantidad = 1;
        }
        this.updateUI();
    },

    removeItem: function(index) {
        this.cart.splice(index, 1);
        this.updateUI();
    },

    clearCart: function() {
        if (confirm('¿Vaciar el carrito?')) {
            this.cart = [];
            this.updateUI();
        }
    },

    updateUI: function() {
        const focusedIndex = $('.quantity-input:focus').data('index');
        const tableBody = $('#cart-table tbody');
        tableBody.empty();
        
        if (this.cart.length === 0) {
            $('#empty-cart-msg').removeClass('d-none');
            $('#total-display, #subtotal-display, #tax-display, #change-display').text('0.00');
            return;
        }

        $('#empty-cart-msg').addClass('d-none');
        
        let subtotal = 0;
        let taxes = 0;

        this.cart.forEach((item, index) => {
            const lineSubtotal = item.precio * item.cantidad;
            const lineTax = lineSubtotal * (item.impuesto_porcentaje / 100);
            
            subtotal += lineSubtotal;
            taxes += lineTax;

            tableBody.append(`
                <tr>
                    <td>
                        <div class="fw-bold">\${item.nombre}</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem">MAX: \${item.stock_max}</small>
                    </td>
                    <td class="text-center">$\${item.precio.toFixed(2)}</td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center align-items-center">
                            <button class="quantity-btn" onclick="pos.updateQuantity(\${index}, -1)">-</button>
                            <input type="number" class="quantity-input mx-1" value="\${item.cantidad}" 
                                data-index="\${index}"
                                onchange="pos.updateQuantityManual(\${index}, this.value)" 
                                onfocus="this.select()">
                            <button class="quantity-btn" onclick="pos.updateQuantity(\${index}, 1)">+</button>
                        </div>
                    </td>
                    <td class="text-end fw-bold">$\${lineSubtotal.toFixed(2)}</td>
                    <td class="text-center">
                        <button class="btn text-danger btn-sm" onclick="pos.removeItem(\${index})"><i class="fas fa-times"></i></button>
                    </td>
                </tr>
            `);
        });

        const total = subtotal + taxes;
        $('#subtotal-display').text(subtotal.toFixed(2));
        $('#tax-display').text(taxes.toFixed(2));
        $('#total-display').text(total.toFixed(2));
        this.calculateChange();

        // Restaurar foco si estábamos editando
        if (focusedIndex !== undefined) {
            const input = $(`.quantity-input[data-index="\${focusedIndex}"]`);
            input.focus();
            // Mover cursor al final
            const val = input.val();
            input.val('').val(val);
        }
    },

    calculateChange: function() {
        const total = parseFloat($('#total-display').text());
        const received = parseFloat($('#cash-received').val() || 0);
        const change = received - total;
        $('#change-display').text(Math.max(0, change).toFixed(2));
    },

    processPayment: function() {
        if (this.isProcessing || this.cart.length === 0) return;

        const total = parseFloat($('#total-display').text());
        const received = parseFloat($('#cash-received').val() || 0);
        const method = $('#payment-method').val();

        if (method === 'EFECTIVO' && received < total) {
            alert('El monto recibido es menor al total.');
            return;
        }

        if (!confirm('¿Confirmar venta y procesar inventario?')) return;

        this.isProcessing = true;
        $('#btn-pay').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> PROCESANDO...');

        const payload = {
            items: this.cart,
            subtotal: parseFloat($('#subtotal-display').text()),
            impuestos: parseFloat($('#tax-display').text()),
            total: total,
            monto_pagado: received,
            cambio: received - total,
            metodo_pago: method
        };

        const _this = this;
        $.post('$urlPay', payload, function(res) {
            if (res.success) {
                $('#ticket-number-msg').text('ID de Ticket: ' + res.ticket).data('venta-id', res.venta_id);
                $('#modalVentaExitosa').modal('show');
                // Disparar impresión automática
                _this.printTicket(res.venta_id);
            } else {
                alert('ERROR: ' + res.message);
                _this.isProcessing = false;
                $('#btn-pay').prop('disabled', false).html('<i class="fas fa-check-circle me-2"></i> FINALIZAR VENTA (F2)');
            }
        }).fail(function() {
            alert('Error de red al procesar la venta.');
            _this.isProcessing = false;
            $('#btn-pay').prop('disabled', false).html('<i class="fas fa-check-circle me-2"></i> FINALIZAR VENTA (F2)');
        });
    },

    printTicket: function(venta_id) {
        const url = '<?= Url::to(['pos/imprimir']) ?>&id=' + venta_id;
        $('#print-frame').attr('src', url);
    }
};

$(document).ready(function() {
    pos.init();
});
JS;
$this->registerJs($js);
?>
