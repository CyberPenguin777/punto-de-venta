<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\BootstrapPluginAsset;

/** @var yii\web\View $this */

BootstrapPluginAsset::register($this);
$this->registerCssFile('@web/css/currency-input.css', ['depends' => [\yii\bootstrap5\BootstrapAsset::class]]);

$this->title = 'Ventas';

// Obtener sesión actual para el redireccionamiento de cierre
$sesionActiva = \common\models\SesionCaja::find()
    ->where(['usuario_id' => \common\models\Usuario::getLoggedId(), 'estado' => 'ABIERTA'])
    ->one();
$sesionId = $sesionActiva ? $sesionActiva->id : 0;

// Obtener ID del último ticket completado en el turno actual
$ultimoTicketId = 0;
if ($sesionActiva) {
    $ultimaVenta = \common\models\Venta::find()
        ->where(['usuario_id' => \common\models\Usuario::getLoggedId(), 'estado' => 'COMPLETADA'])
        ->andWhere(['>=', 'fecha', $sesionActiva->fecha_apertura])
        ->orderBy('id DESC')
        ->one();
    if ($ultimaVenta) {
        $ultimoTicketId = $ultimaVenta->id;
    }
}
$loggedUserId = \common\models\Usuario::getLoggedId();
$this->registerJs("window.currentUserId = " . json_encode($loggedUserId) . "; window.activeSessionId = " . json_encode($sesionId) . ";", \yii\web\View::POS_HEAD);
?>

    <style>
        .input-with-icon i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); z-index: 5; color: #adb5bd; pointer-events: none; }
        #pos-search, #input-modal-search, #input-modal-consult, #m-recibido-cash, #m-pago-tarjeta, #m-pago-transfer, .edit-qty, .money-input-lg, .money-input-md { user-select: text !important; -webkit-user-select: text !important; }
        #pos-search { padding-left: 45px !important; }
        #input-modal-search, #input-modal-consult { padding-left: 45px !important; }
        .edit-qty { border-color: #dee2e6; transition: border-color 0.2s; }
        .edit-qty:focus { border-color: #0d6efd; box-shadow: none; }
        /* Desactivar vibración en modales estáticos */
        .modal.modal-static .modal-dialog { transform: scale(1) !important; }

        /* REDUCIR ESPACIO SUPERIOR GLOBAL SOLO EN POS */
        .content-body { padding-top: 10px !important; }
        .pos-container { display: flex; flex-direction: column; gap: 16px; min-height: calc(100dvh - 80px); }
        .pos-cart { display: flex; flex-direction: column; border-radius: var(--pos-radius-lg); background: var(--pos-surface); }
        .pos-cart .cart-items { flex: 1 1 auto; min-height: 80px; max-height: 36dvh; overflow-y: auto; overflow-x: hidden; }
        .pos-cart .cart-totals, .pos-cart .cart-actions { flex-shrink: 0; }
    </style>
    <div class="pos-container">
        
        <!-- SECCIÓN IZQUIERDA: BÚSQUEDA Y ESCANEO -->
        <div class="pos-main">
            <div class="pos-toolbar editorial-card p-3 mb-0 d-flex flex-column gap-2">
                <!-- Fila 1: Buscador -->
                <div class="input-with-icon w-100">
                    <i class="fas fa-barcode"></i>
                    <input type="text" id="pos-search" class="form-control border-2" placeholder="Escanee o ingrese código de barras" autofocus autocomplete="off" data-no-normalize oninput="this.value = this.value.replace(/[^0-9]/g, '');" style="height: 45px;">
                </div>

                <!-- Fila 2: Botones de Acción -->
                <div class="d-flex gap-2 flex-wrap justify-content-center">
                    <button type="button" class="btn btn-editorial-neutral px-3 flex-grow-1" id="btn-open-search">
                        <i class="fas fa-search me-2"></i> Búsqueda
                    </button>
                    <button type="button" class="btn btn-editorial-neutral px-3 flex-grow-1" id="btn-open-services">
                        <i class="fas fa-user-md me-2"></i> Servicios
                    </button>
                    <button type="button" class="btn btn-editorial-neutral px-3 flex-grow-1" id="btn-open-consult">
                        <i class="fas fa-tag me-2"></i> Cotizar
                    </button>
                    <button type="button" class="btn btn-editorial-warning px-3 flex-grow-1" id="btn-open-withdraw">
                        <i class="fas fa-hand-holding-usd me-1"></i> Retiro
                    </button>
                    <button type="button" class="btn btn-editorial-danger px-3 flex-grow-1" id="btn-open-close-cash">
                        <i class="fas fa-lock me-1"></i> Cerrar caja
                    </button>
                    <button type="button" class="btn btn-editorial-success px-3 flex-grow-1" id="btn-last-ticket" style="display:none;">
                        <i class="fas fa-receipt me-1"></i> Último ticket
                    </button>
                </div>
            </div>
            
        </div>

        <!-- SECCIÓN DERECHA: CARRITO -->
        <aside class="pos-cart editorial-card p-3">
            <div class="cart-header pb-2 mb-2" style="border-bottom: 1px solid var(--pos-border);">
                <h5 class="font-editorial mb-0" style="color: var(--pos-text); font-size: 1.15rem;">Carrito</h5>
            </div>
            
            <!-- Items del carrito con scroll interno ULTRA-compacto para maximizar visibilidad -->
            <div class="cart-items px-1" id="cart-items-container" style="min-height: 50px; max-height: 220px; overflow-y: auto; overflow-x: hidden; border-bottom: 1px solid var(--pos-border);">
                <!-- Items dinámicos -->
            </div>

            <div class="cart-totals p-2 pb-2 mt-2" style="background: var(--pos-surface-low); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-md);">
                <div class="d-flex justify-content-between mb-1 small">
                    <span style="color: var(--pos-text-muted);">Subtotal (sin IVA)</span>
                    <span id="subtotal-display" class="font-tabular">$0.00</span>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span style="color: var(--pos-text-muted);">IVA</span>
                    <span id="tax-display" class="font-tabular">$0.00</span>
                    <input type="hidden" id="tax-display-hidden" value="0.00">
                </div>
                <div class="d-flex justify-content-between mb-2 align-items-center">
                    <span style="color: var(--pos-text-muted);">Descuento global</span>
                    <div id="global-discount-container" class="d-flex align-items-center gap-1">
                    </div>
                </div>
                <div class="d-flex justify-content-between fw-bold pt-2 h5 mb-0" style="border-top: 1px solid var(--pos-border);">
                    <span>Total</span>
                    <span id="total-display" class="font-tabular" style="color: var(--pos-text);">$0.00</span>
                </div>
            </div>

            <div class="cart-actions mt-2 d-flex justify-content-between gap-2">
                <button class="btn btn-editorial-danger px-3 py-2 opacity-50" id="btn-clear-cart" title="Vaciar carrito" disabled>
                    <i class="fas fa-trash me-1"></i> Vaciar carrito
                </button>
                <button class="btn btn-editorial-primary px-4 py-2 fw-semibold opacity-50" id="btn-finalizar-venta" disabled>
                    <i class="fas fa-check-circle me-1"></i> Finalizar venta
                </button>
            </div>
        </aside>
    </div>

<!-- Modal de Pago -->
<div class="modal fade" id="modalPago" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm" style="max-width: 450px;">
        <div class="modal-content overflow-hidden" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header p-3" style="background: var(--pos-surface); border-bottom: 1px solid var(--pos-border);">
                <h5 class="modal-title font-editorial mb-0" style="color: var(--pos-text);">Proceder al cobro</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <!-- PANEL PRINCIPAL (EFECTIVO Y SELECCIÓN) -->
                <div id="pane-main">
                    <div class="text-center mb-3">
                        <p class="small mb-0" style="color: var(--pos-text-muted);">Total a recibir</p>
                        <h1 class="display-5 fw-semibold mb-0 font-tabular" style="color: var(--pos-text);" id="m-total">$0.00</h1>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium small mb-1">Efectivo recibido</label>
                        <div class="input-group mb-1">
                            <span class="input-group-text px-2" style="background: var(--pos-success-soft); border-color: var(--pos-success); color: var(--pos-success);"><i class="fas fa-money-bill-wave"></i></span>
                            <input type="text" id="m-recibido-cash" class="form-control money-input-lg font-tabular" placeholder="0.00" style="height: 64px; border-color: var(--pos-success); color: var(--pos-success);" inputmode="decimal" data-no-normalize>
                        </div>
                        <div id="wrapper-cambio-live" class="text-center" style="display:none;">
                            <span class="fw-semibold h5" style="color: var(--pos-success);">
                                Cambio: <span id="m-cambio-live" class="font-tabular">$0.00</span>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mb-3">
                        <button type="button" class="btn btn-editorial-neutral btn-sm flex-fill py-2 btn-switch-pane" data-metodo="TARJETA">
                            <i class="fas fa-credit-card d-block mb-1"></i> Tarjeta
                        </button>
                        <button type="button" class="btn btn-editorial-neutral btn-sm flex-fill py-2 btn-switch-pane" data-metodo="TRANSFERENCIA">
                            <i class="fas fa-university d-block mb-1"></i> Transf.
                        </button>
                    </div>

                    <div class="d-grid">
                        <button class="btn btn-editorial-primary py-2" id="btn-cobrar-cash">Cobrar efectivo</button>
                    </div>
                </div>

                <!-- PANEL SECUNDARIO (TARJETA / TRANSFERENCIA) -->
                <div id="pane-secondary" style="display:none;">
                    <div class="d-flex align-items-center mb-3">
                        <button class="btn btn-sm btn-link me-2 btn-back-main p-0" style="color: var(--pos-text-muted);"><i class="fas fa-arrow-left fa-lg"></i></button>
                        <h5 class="mb-0 font-editorial" style="color: var(--pos-text);" id="lbl-secondary-title">Cobro con tarjeta</h5>
                    </div>

                    <div class="mb-3 text-center">
                        <p class="small mb-0" style="color: var(--pos-text-muted);">Saldo pendiente</p>
                        <h3 class="fw-semibold font-tabular" style="color: var(--pos-text);" id="m-secondary-restante">$0.00</h3>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium small mb-1">Monto a cobrar</label>
                        <input type="text" id="m-recibido-secondary" class="form-control money-input-md font-tabular" style="border-color: var(--pos-border-strong);" placeholder="0.00" data-no-normalize>
                    </div>

                    <div class="mb-3" id="group-reference">
                        <label class="form-label fw-medium small mb-1" id="lbl-reference">Número de referencia o comprobante</label>
                        <input type="text" id="m-reference-secondary" class="form-control font-tabular" style="border-color: var(--pos-border-strong);" placeholder="Referencia bancaria o de transferencia" maxlength="50">
                    </div>

                    <div class="d-grid gap-2">
                        <button class="btn btn-editorial-primary py-2" id="btn-cobrar-secondary">Confirmar cobro</button>
                    </div>
                </div>

                <!-- TABLA DE PAGOS (AUDITORÍA) -->
                <div class="mt-3 overflow-hidden" style="border: 1px solid var(--pos-border); border-radius: var(--pos-radius-md);">
                    <div style="max-height: 100px; overflow-y: auto;">
                        <table class="table editorial-table table-sm mb-0" style="font-size: 0.85rem;">
                            <thead class="sticky-top">
                                <tr>
                                    <th class="ps-2 py-1">Método</th>
                                    <th class="text-end pe-2 py-1">Monto</th>
                                    <th class="text-center py-1"></th>
                                </tr>
                            </thead>
                            <tbody id="lista-pagos-cuerpo">
                                <!-- Pagos agregados aquí -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-2 p-2 small" style="background: var(--pos-surface-low); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-md);">
                    <div class="d-flex justify-content-between mb-0">
                        <span style="color: var(--pos-text-muted);">Cubierto:</span>
                        <span id="m-cubierto" class="fw-semibold font-tabular" style="color: var(--pos-success);">$0.00 / <span id="m-resumen-total" class="font-tabular" style="color: var(--pos-text);">$0.00</span></span>
                    </div>
                    <div class="d-flex justify-content-between fw-semibold mt-1 pt-1 h6 mb-0" style="border-top: 1px solid var(--pos-border);">
                        <span id="lbl-restante">Diferencia:</span>
                        <span id="m-restante" class="font-tabular">$0.00</span>
                    </div>
                </div>

                <div class="mt-2 form-check form-switch d-flex justify-content-between align-items-center p-2 small" style="background: var(--pos-surface-low); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-md);">
                    <label class="form-check-label mb-0" style="color: var(--pos-text-muted);" for="chk-auto-print">
                        <i class="fas fa-print me-1"></i> Imprimir ticket automáticamente
                    </label>
                    <input class="form-check-input ms-0" type="checkbox" role="switch" id="chk-auto-print" checked>
                </div>

                <div id="cambio-box" class="mt-1 text-end fw-semibold h5 mb-0" style="display:none; color: var(--pos-success);">
                    Cambio: <span id="m-cambio" class="font-tabular">$0.00</span>
                </div>
            </div>
            <div class="modal-footer p-2 border-0 justify-content-center">
                <button class="btn btn-link btn-sm text-decoration-none" style="color: var(--pos-text-muted);" data-bs-dismiss="modal">Cancelar operación</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Búsqueda de Productos -->
<div class="modal fade" id="modalSearchProducts" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content overflow-hidden" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header p-3" style="background: var(--pos-surface); border-bottom: 1px solid var(--pos-border);">
                <h5 class="modal-title font-editorial mb-0" style="color: var(--pos-text);">Buscar productos por nombre</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="input-group mb-3">
                    <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);"><i class="fas fa-search"></i></span>
                    <input type="text" id="input-modal-search" class="form-control" style="border-color: var(--pos-border-strong);" placeholder="Escribir el nombre del producto..." data-no-normalize>
                </div>

                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table editorial-table align-middle mb-0">
                        <thead class="sticky-top">
                            <tr>
                                <th class="text-start">Producto</th>
                                <th class="text-end">Precio</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="modal-search-results">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Servicios -->
<div class="modal fade" id="modalServices" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content overflow-hidden" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header p-3" style="background: var(--pos-surface); border-bottom: 1px solid var(--pos-border);">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="modal-title font-editorial mb-0" style="color: var(--pos-text);">Servicios disponibles</h5>
                    <span class="editorial-pill editorial-pill-neutral font-tabular" id="srv-count"><?= count($servicios) ?></span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="input-group mb-3">
                    <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);"><i class="fas fa-search"></i></span>
                    <input type="text" id="input-srv-filter" class="form-control" style="border-color: var(--pos-border-strong);" placeholder="Filtrar servicio..." autocomplete="off" data-no-normalize>
                </div>

                <div id="services-grid" class="row g-3" style="max-height: 420px; overflow-y: auto;">
                    <?php foreach ($servicios as $srv): ?>
                    <?php $srvJson = Html::encode(json_encode([
                        'id'                 => $srv->id,
                        'nombre'             => $srv->nombre,
                        'precio'             => (float)$srv->precio_venta,
                        'es_servicio'        => 1,
                        'impuesto_porcentaje'=> (float)($srv->impuesto->porcentaje ?? 0),
                        'stock'              => 9999,
                        'marca_nombre'       => ''
                    ])); ?>
                    <div class="col-md-6 srv-card-wrapper" data-nombre="<?= strtolower(Html::encode($srv->nombre)) ?>">
                        <div class="editorial-card h-100">
                            <div class="card-body p-3 d-flex flex-column gap-2">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div>
                                        <div class="fw-semibold" style="font-size: 0.92rem; color: var(--pos-text);"><?= Html::encode($srv->nombre) ?></div>
                                        <?php if ($srv->descripcion): ?>
                                        <div class="small mt-1" style="font-size: 0.78rem; color: var(--pos-text-muted);"><?= Html::encode($srv->descripcion) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <span class="editorial-pill editorial-pill-neutral text-nowrap">Servicio</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 mt-auto">
                                    <div class="input-group input-group-sm" style="max-width: 130px;">
                                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong);">$</span>
                                        <input type="number" class="form-control font-tabular srv-price-override"
                                               style="border-color: var(--pos-border-strong); color: var(--pos-success);"
                                               value="<?= number_format((float)$srv->precio_venta, 2, '.', '') ?>"
                                               min="0" step="0.01"
                                               data-original="<?= (float)$srv->precio_venta ?>"
                                               placeholder="0.00">
                                    </div>
                                    <button class="btn btn-editorial-primary btn-sm flex-grow-1 btn-add-service"
                                            data-json='<?= $srvJson ?>'>
                                        <i class="fas fa-plus me-1"></i> Agregar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div id="srv-empty" class="text-center py-4 small" style="display:none; color: var(--pos-text-muted);">
                    No hay servicios que coincidan.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Éxito -->
<div class="modal fade" id="modalExito" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center p-4" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="mb-2" style="color: var(--pos-success);"><i class="fas fa-check-circle fa-3x"></i></div>
            <h3 class="font-editorial mb-1" style="color: var(--pos-text);">Venta registrada</h3>
            <p id="msg-exito" class="small" style="color: var(--pos-text-muted);"></p>
            <button class="btn btn-editorial-primary w-100 mt-2 py-2" onclick="location.reload()" id="btn-next-sale">Siguiente venta</button>
        </div>
    </div>
</div>

<!-- Modal Confirmar Vaciar -->
<div class="modal fade" id="modalConfirmVaciar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm" style="max-width: 360px;">
        <div class="modal-content text-center overflow-hidden" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-body p-4">
                <h4 class="font-editorial mb-2" style="color: var(--pos-text);">¿Vaciar carrito?</h4>
                <p class="small mb-4" style="color: var(--pos-text-muted);">Se eliminarán todos los productos cargados en la venta actual.</p>
                <div class="d-grid gap-2">
                    <button class="btn btn-editorial-danger py-2" id="btn-confirm-vaciar">Sí, vaciar todo</button>
                    <button class="btn btn-editorial-neutral btn-sm py-2" data-bs-dismiss="modal">Cancelar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Consultar Precio (Cotizar) -->
<div class="modal fade" id="modalConsultPrice" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header px-4 py-3" style="border-bottom: 1px solid var(--pos-border);">
                <h5 class="modal-title font-editorial mb-0" style="color: var(--pos-text);">Consulta de precios y stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="input-with-icon mb-3">
                    <i class="fas fa-search"></i>
                    <input type="text" id="input-modal-consult" class="form-control" style="border-color: var(--pos-border-strong);" placeholder="Ingresar nombre o código de barras..." data-no-normalize>
                </div>
                <div class="table-responsive" style="border: 1px solid var(--pos-border); border-radius: var(--pos-radius-md);">
                    <table class="table editorial-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="text-start">Producto</th>
                                <th class="text-start">Código</th>
                                <th class="text-end">Precio unitario</th>
                                <th class="text-center" style="width: 100px;">Cantidad</th>
                                <th class="text-end">Total cotizado</th>
                                <th class="text-center">Existencia</th>
                            </tr>
                        </thead>
                        <tbody id="modal-consult-results">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Confirmar Eliminar Item -->
<div class="modal fade" id="modalConfirmRemove" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm" style="max-width: 360px;">
        <div class="modal-content text-center overflow-hidden" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-body p-4">
                <h4 class="font-editorial mb-2" style="color: var(--pos-text);">¿Quitar producto?</h4>
                <p class="small mb-4" style="color: var(--pos-text-muted);">¿Eliminar <span id="remove-item-name" class="fw-semibold" style="color: var(--pos-text);"></span> del carrito?</p>
                <div class="d-grid gap-2">
                    <button class="btn btn-editorial-danger py-2" id="btn-confirm-remove">Sí, eliminar</button>
                    <button class="btn btn-editorial-neutral btn-sm py-2" data-bs-dismiss="modal">Cancelar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Error Producto Inexistente -->
<div class="modal fade" id="modalErrorBarcode" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content overflow-hidden" style="background: var(--pos-danger-soft); border: 1px solid var(--pos-danger); border-radius: var(--pos-radius-lg); color: var(--pos-danger);">
            <div class="modal-body p-4 text-center">
                <h4 class="font-editorial mb-1">Producto inexistente</h4>
                <p class="mb-0 small">El código no coincide con ningún producto registrado.</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Retiro de Caja -->
<div class="modal fade" id="modalWithdraw" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header p-3" style="background: var(--pos-surface); border-bottom: 1px solid var(--pos-border);">
                <h6 class="modal-title font-editorial mb-0" style="color: var(--pos-text);">Nuevo retiro de efectivo</h6>
                <button type="button" class="btn-close btn-close-withdraw" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <p class="small mb-3 p-2 rounded" style="background: var(--pos-warning-soft); color: var(--pos-warning);">Requiere autorización del administrador.</p>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label fw-medium small mb-1">Monto a retirar</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong);">$</span>
                            <input type="text" id="w-monto" class="form-control font-tabular money-input-md" style="border-color: var(--pos-border-strong); color: var(--pos-danger);" placeholder="0.00">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium small mb-1">Motivo</label>
                        <select id="w-motivo-select" class="form-select form-select-sm" style="border-color: var(--pos-border-strong);">
                            <option value="SEGURIDAD (EXCESO EFECTIVO)">Seguridad</option>
                            <option value="COMPRA DE INSUMOS">Compra de insumos</option>
                            <option value="PAGO DE SERVICIOS">Pago de servicios</option>
                            <option value="OTRO">Otro...</option>
                        </select>
                    </div>
                    <div class="col-12" id="w-motivo-custom-wrapper" style="display:none;">
                        <label class="form-label fw-medium small mb-1">Especificar motivo</label>
                        <input type="text" id="w-motivo-otro" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" placeholder="Describir el motivo">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-medium small mb-1">Observaciones adicionales (opcional)</label>
                        <textarea id="w-observaciones" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" rows="1" placeholder="Notas internas..."></textarea>
                    </div>

                    <div class="col-12 pt-2">
                        <div class="small fw-semibold mb-2 pt-2" style="color: var(--pos-text-muted); border-top: 1px solid var(--pos-border);">Credenciales de autorización</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small mb-1">Usuario administrador</label>
                        <input type="text" id="w-admin-user" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" placeholder="Usuario" autocomplete="new-password" data-no-normalize>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Contraseña</label>
                        <input type="password" id="w-admin-pass" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" placeholder="Contraseña" autocomplete="new-password" data-no-normalize>
                    </div>
                </div>
            </div>
            <div class="modal-footer p-3 justify-content-end gap-2" style="background: var(--pos-surface-low); border-top: 1px solid var(--pos-border);">
                <button type="button" class="btn btn-sm btn-editorial-neutral px-3 btn-close-withdraw">Cancelar</button>
                <button type="button" class="btn btn-sm btn-editorial-warning px-3" id="btn-confirm-withdraw">Autorizar y retirar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Descuento Autorizado -->
<div class="modal fade" id="modalApplyDiscount" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header p-3" style="background: var(--pos-surface); border-bottom: 1px solid var(--pos-border);">
                <h6 class="modal-title font-editorial mb-0" style="color: var(--pos-text);">Aplicar descuento autorizado</h6>
                <button type="button" class="btn-close btn-close-discount" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <p class="small mb-3 p-2 rounded" style="background: var(--pos-surface-low); color: var(--pos-text-muted);">Requiere autorización del administrador.</p>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label fw-medium small mb-1">Tipo de descuento</label>
                        <select id="d-tipo" class="form-select form-select-sm" style="border-color: var(--pos-border-strong);">
                            <option value="PORCENTAJE">Porcentaje (%)</option>
                            <option value="MONTO">Monto fijo ($)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium small mb-1">Valor del descuento</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong);" id="d-symbol">%</span>
                            <input type="text" id="d-valor" class="form-control font-tabular" style="border-color: var(--pos-border-strong); color: var(--pos-success);" placeholder="0.00" data-no-normalize>
                        </div>
                    </div>

                    <div class="col-12 pt-2">
                        <div class="small fw-semibold mb-2 pt-2" style="color: var(--pos-text-muted); border-top: 1px solid var(--pos-border);">Credenciales de autorización</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small mb-1">Usuario administrador</label>
                        <input type="text" id="d-admin-user" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" placeholder="Usuario" autocomplete="new-password" data-no-normalize>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Contraseña</label>
                        <input type="password" id="d-admin-pass" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" placeholder="Contraseña" autocomplete="new-password" data-no-normalize>
                    </div>
                </div>
            </div>
            <div class="modal-footer p-3 justify-content-end gap-2" style="background: var(--pos-surface-low); border-top: 1px solid var(--pos-border);">
                <button type="button" class="btn btn-sm btn-editorial-neutral px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-sm btn-editorial-success px-3" id="btn-confirm-discount">Autorizar y aplicar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Descuento por Línea Autorizado -->
<div class="modal fade" id="modalApplyLineDiscount" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden" style="background: var(--pos-surface); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-lg);">
            <div class="modal-header p-3" style="background: var(--pos-surface); border-bottom: 1px solid var(--pos-border);">
                <h6 class="modal-title font-editorial mb-0" style="color: var(--pos-text);">Descuento por producto</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <p class="small mb-3 p-2 rounded" style="background: var(--pos-surface-low); color: var(--pos-text-muted);">Descuento para: <strong style="color: var(--pos-text);" id="line-discount-prod-name"></strong></p>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label fw-medium small mb-1">Tipo de descuento</label>
                        <select id="ld-tipo" class="form-select form-select-sm" style="border-color: var(--pos-border-strong);">
                            <option value="PORCENTAJE">Porcentaje (%)</option>
                            <option value="MONTO">Monto fijo ($)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium small mb-1">Valor del descuento</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong);" id="ld-symbol">%</span>
                            <input type="text" id="ld-valor" class="form-control font-tabular" style="border-color: var(--pos-border-strong); color: var(--pos-success);" placeholder="0.00" data-no-normalize>
                        </div>
                    </div>

                    <div class="col-12 pt-2">
                        <div class="small fw-semibold mb-2 pt-2" style="color: var(--pos-text-muted); border-top: 1px solid var(--pos-border);">Credenciales de autorización</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small mb-1">Usuario administrador</label>
                        <input type="text" id="ld-admin-user" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" placeholder="Usuario" autocomplete="new-password" data-no-normalize>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Contraseña</label>
                        <input type="password" id="ld-admin-pass" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" placeholder="Contraseña" autocomplete="new-password" data-no-normalize>
                    </div>
                </div>
            </div>
            <div class="modal-footer p-3 justify-content-end gap-2" style="background: var(--pos-surface-low); border-top: 1px solid var(--pos-border);">
                <button type="button" class="btn btn-sm btn-editorial-neutral px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-sm btn-editorial-success px-3" id="btn-confirm-line-discount">Autorizar y aplicar</button>
            </div>
        </div>
    </div>
</div>


<iframe id="p-frame" allow="print" style="position: absolute; left: -9999px; top: -9999px; width: 1px; height: 1px; border: 0px;"></iframe>

<?php
$urlS = Url::to(['pos/buscar-producto']);
$urlP = Url::to(['pos/pagar']);
$urlI = Url::to(['pos/imprimir']);
$urlW = Url::to(['caja/retirar']);
$urlC = Url::to(['caja/cerrar', 'id' => '']); // Dejamos el ID para pegarlo en JS
$urlD = Url::to(['pos/validar-descuento']);
$js = <<<JS
const CurrencyInput = {
    lastVal: {},
    init: function(selector, options = {}) {
        const self = this;
        const isString = typeof selector === 'string';

        const bindEvent = (eventName, handler) => {
            if (isString) {
                $(document).on(eventName, selector, handler);
            } else {
                $(selector).on(eventName, handler);
            }
        };

        bindEvent('focus', function() {
            const \$input = \$(this);
            setTimeout(() => {
                try {
                    \$input[0].setSelectionRange(0, \$input.val().length);
                } catch(e) {
                    \$input[0].select();
                }
            }, 50);
        });

        bindEvent('input', function(e) {
            let val = $(this).val() || '';
            const id = this.id || selector;

            val = val.replace(/[^0-9.]/g, '');

            const parts = val.split('.');
            if (parts.length > 2) {
                val = parts[0] + '.' + parts.slice(1).join('');
            }

            if (parts.length > 1) {
                const integerPart = parts[0];
                const decimalPart = parts[1].substring(0, 2);
                val = integerPart + '.' + decimalPart;
            }

            if (val === '.') {
                val = '0.';
            }

            let maxVal = typeof options.max === 'function' ? options.max() : options.max;
            if (maxVal !== undefined) {
                let parsed = parseFloat(val) || 0;
                if (parsed > maxVal) {
                    val = maxVal.toFixed(2);
                }
            }

            $(this).val(val);

            const cacheKey = typeof id === 'string' ? id : (this.id || 'elem');
            self.lastVal[cacheKey] = val;

            if (options.onChange) {
                options.onChange(val);
            }

            $(this).trigger('change');
        });

        bindEvent('blur', function() {
            let val = $(this).val() || '';
            let parsed = parseFloat(val);

            if (isNaN(parsed) || parsed < 0) {
                parsed = 0;
            }

            let maxVal = typeof options.max === 'function' ? options.max() : options.max;
            if (maxVal !== undefined && parsed > maxVal) {
                parsed = maxVal;
            }

            const formatted = parsed.toFixed(2);
            $(this).val(formatted);

            const cacheKey = typeof (this.id || selector) === 'string' ? (this.id || selector) : (this.id || 'elem');
            self.lastVal[cacheKey] = formatted;

            if (options.onChange) {
                options.onChange(formatted);
            }
            
            $(this).trigger('change');
        });

        $(selector).each(function() {
            const id = this.id || selector;
            const cacheKey = typeof id === 'string' ? id : (this.id || 'elem');
            
            let currentVal = $(this).val() || '';
            let parsed = parseFloat(currentVal);
            
            if (isNaN(parsed)) {
                parsed = 0;
            }
            
            const formatted = parsed.toFixed(2);
            $(this).val(formatted);
            self.lastVal[cacheKey] = formatted;
        });
    }
};

const POS = {
    cart: [],
    pagos: [],
    busy: false,
    selectedMetodo: 'EFECTIVO',
    idxToRemove: -1,
    discountAmount: 0,
    discountType: 'PORCENTAJE',
    discountValue: 0,
    discountAdmin: '',

    init: function() {
        this.loadCart();
        this.events();
        setTimeout(() => $('#pos-search').focus(), 500);
        console.log("POS Traditional Flow Ready");
    },

    getCartKey: function() {
        const userId = window.currentUserId || 0;
        return 'pos_cart_' + userId;
    },

    loadCart: function() {
        if (!window.activeSessionId) {
            localStorage.removeItem(this.getCartKey());
            this.cart = [];
            return;
        }
        const saved = localStorage.getItem(this.getCartKey());
        if (saved) {
            try {
                this.cart = JSON.parse(saved);
                this.ui();
            } catch (e) {
                console.error("Error loading cart", e);
                this.cart = [];
            }
        }
    },

    saveCart: function() {
        localStorage.setItem(this.getCartKey(), JSON.stringify(this.cart));
    },

    events: function() {
        // Escaneo / Barcode Enter (Solo números, previene letras de forma estricta)
        $('#pos-search').on('input', (e) => {
            const cleaned = e.target.value.replace(/[^0-9]/g, '');
            if (e.target.value !== cleaned) {
                e.target.value = cleaned;
            }
        });

        $('#pos-search').on('keypress', (e) => {
            // Permitir solo números (48-57), Enter (13), Backspace (8), Tab (9)
            if (e.which !== 0 && e.which !== 8 && e.which !== 13 && e.which !== 9 && (e.which < 48 || e.which > 57)) {
                e.preventDefault();
            }
            
            if(e.which === 13) {
                const val = $('#pos-search').val().trim();
                if(val) this.quickAdd(val);
                $('#pos-search').val('').focus();
            }
        });

        // Modal Consultar (Cotizar)
        $('#btn-open-consult').on('click', () => {
            $('#input-modal-consult').val('');
            $('#modal-consult-results').empty();
            $('#modalConsultPrice').modal('show');
            setTimeout(() => $('#input-modal-consult').focus(), 500);
        });

        $('#input-modal-consult').on('input', (e) => {
            const q = $(e.target).val();
            if(q.length >= 1) this.search(q, true);
            else $('#modal-consult-results').empty();
        });

        $('#input-modal-consult').on('keypress', (e) => {
            if(e.which === 13) {
                const q = $(e.target).val().trim();
                if(q) this.search(q, true);
            }
        });

        $(document).on('input', '.qty-consult', (e) => {
            const qty = parseInt($(e.target).val()) || 0;
            const price = parseFloat($(e.target).data('price'));
            $(e.target).closest('tr').find('.total-consult').text('$' + (qty * price).toFixed(2));
        });

        // Modal Búsqueda
        $('#btn-open-search').on('click', () => {
            $('#input-modal-search').val('');
            $('#modal-search-results').empty();
            $('#modalSearchProducts').modal('show');
            setTimeout(() => $('#input-modal-search').focus(), 500);
        });

        $('#input-modal-search').on('input', (e) => {
            const q = $(e.target).val();
            if(q.length >= 1) this.search(q);
            else $('#modal-search-results').empty();
        });

        $(document).on('click', '.add-p', (e) => {
            const btn = $(e.currentTarget);
            const qtyInput = btn.closest('tr').find('.qty-modal');
            const qty = parseInt(qtyInput.val()) || 1;
            const p = JSON.parse(btn.attr('data-json'));
            
            this.add(p, qty);
            
            // Feedback visual
            const oldHtml = btn.html();
            btn.addClass('btn-success').removeClass('btn-primary').html('<i class="fas fa-check"></i>');
            setTimeout(() => {
                btn.addClass('btn-primary').removeClass('btn-success').html(oldHtml);
            }, 800);
        });

        $(document).on('click', '.rem-p', (e) => {
            this.idxToRemove = $(e.currentTarget).data('idx');
            $('#remove-item-name').text(this.cart[this.idxToRemove].nombre);
            $('#modalConfirmRemove').modal('show');
        });

        $('#btn-confirm-remove').on('click', () => {
            if(this.idxToRemove !== -1) {
                this.remove(this.idxToRemove);
                $('#modalConfirmRemove').modal('hide');
                this.idxToRemove = -1;
            }
        });

        // Cierre rápido de errores con teclado
        $('#modalErrorBarcode').on('shown.bs.modal', () => {
            const closeHandler = (e) => {
                $('#modalErrorBarcode').modal('hide');
                $(document).off('keydown', closeHandler);
            };
            $(document).on('keydown', closeHandler);
        });

        // Recuperar foco al cerrar cualquier modal
        $('.modal').on('hidden.bs.modal', () => {
            setTimeout(() => $('#pos-search').focus(), 100);
        });

        $('#btn-clear-cart').on('click', () => { 
            if(this.cart.length > 0) $('#modalConfirmVaciar').modal('show');
        });

        $('#btn-confirm-vaciar').on('click', () => {
            this.cart = [];
            this.saveCart();
            this.ui();
            $('#modalConfirmVaciar').modal('hide');
        });

        $('#btn-finalizar-venta').on('click', () => this.pay());

        // Enfoque forzado
        $(document).on('mousedown', (e) => {
            // Si hay un modal abierto o abriéndose, no interferimos
            if($('.modal.show').length > 0 || $('.modal-backdrop').length > 0) return;
            
            // Si no se hizo clic en un control, devolvemos el foco al buscador
            if(!$(e.target).closest('input, button, select, textarea, .rem-p, .add-p, .list-group-item').length) {
                setTimeout(() => $('#pos-search').focus(), 10);
            }
        });

        // Cambio de Paneles
        $(document).on('click', '.btn-switch-pane', (e) => {
            this.selectedMetodo = $(e.currentTarget).data('metodo');
            this.switchPane('secondary');
        });
        $(document).on('click', '.btn-back-main', () => this.switchPane('main'));
        
        // Servicios rápidos
        $(document).on('click', '.btn-quick-service', (e) => {
            const btn = $(e.currentTarget);
            const data = btn.data('json');
            this.add(data);
        });

        // Acciones de Cobro
        $('#btn-cobrar-cash').on('click', () => POS.confirmCash());
        $('#btn-cobrar-secondary').on('click', () => POS.confirmSecondary());
        


        // Cargar y guardar preferencia de impresión automática
        if (localStorage.getItem('pos_auto_print') === '0') {
            $('#chk-auto-print').prop('checked', false);
        } else {
            $('#chk-auto-print').prop('checked', true);
        }
        $(document).on('change', '#chk-auto-print', function() {
            localStorage.setItem('pos_auto_print', this.checked ? '1' : '0');
        });

        // Sanear localStorage de posibles valores corruptos de pruebas anteriores
        let savedLastVentaId = localStorage.getItem('pos_last_venta_id');
        if (savedLastVentaId && (savedLastVentaId.includes('<') || savedLastVentaId.includes('?') || savedLastVentaId.includes('{'))) {
            localStorage.removeItem('pos_last_venta_id');
            savedLastVentaId = null;
        }

        const lastVentaId = savedLastVentaId || '{$ultimoTicketId}';
        if (lastVentaId && lastVentaId !== '0') {
            // Sincronizar en localStorage para consistencia futura
            localStorage.setItem('pos_last_venta_id', lastVentaId);
            $('#btn-last-ticket').show();
        }
        $(document).on('click', '#btn-last-ticket', () => {
            let savedLast = localStorage.getItem('pos_last_venta_id');
            if (savedLast && (savedLast.includes('<') || savedLast.includes('?') || savedLast.includes('{'))) {
                localStorage.removeItem('pos_last_venta_id');
                savedLast = null;
            }
            const currentLastVentaId = savedLast || '{$ultimoTicketId}';
            if (currentLastVentaId && currentLastVentaId !== '0') {
                const printUrlSep = '$urlI'.includes('?') ? '&' : '?';
                window.open('$urlI' + printUrlSep + 'id=' + currentLastVentaId, '_blank');
            }
        });

        // Mascaras de moneda
        CurrencyInput.init('#m-recibido-cash');
        CurrencyInput.init('#m-recibido-secondary', {
            max: () => {
                const tot = parseFloat($('#total-display').text().replace('$','')) || 0;
                const cubiertoPrev = POS.pagos.reduce((a, b) => a + Number(b.monto), 0);
                return Math.max(0, tot - cubiertoPrev);
            }
        });

        // Validación en tiempo real para activar botón de cobro efectivo y mostrar cambio
        $('#m-recibido-cash').on('input', () => {
            const m = parseFloat($('#m-recibido-cash').val()) || 0;
            const tot = parseFloat($('#total-display').text().replace('$',''));
            const cubiertoPrev = this.pagos.reduce((a, b) => a + Number(b.monto), 0);
            const rest = tot - cubiertoPrev;
            const isOk = m >= (rest - 0.009);
            const cambioLive = Math.max(0, m - rest);

            $('#btn-cobrar-cash').prop('disabled', !isOk).toggleClass('opacity-50', !isOk);
            
            if (isOk && cambioLive > 0) {
                $('#m-cambio-live').text('$' + cambioLive.toFixed(2));
                $('#wrapper-cambio-live').show();
            } else {
                $('#wrapper-cambio-live').hide();
            }
        });

        $(document).on('click', '.btn-remove-pago', (e) => this.quitarPago($(e.currentTarget).data('idx')));

        // Atajos de teclado en el cobro (Enter para confirmar)
        $('#m-recibido-cash').on('keydown', (e) => {
            if(e.which === 13) {
                e.preventDefault();
                POS.confirmCash();
            }
        });

        $('#m-recibido-secondary, #m-reference-secondary').on('keydown', (e) => {
            if(e.which === 13) {
                e.preventDefault();
                POS.confirmSecondary();
            }
        });

        // Edición de cantidad en el carrito (Live Update)
        $(document).on('input', '.edit-qty', (e) => {
            const idx = $(e.target).data('idx');
            let val = parseInt($(e.target).val());
            if (isNaN(val) || val < 1) return;
            
            const item = this.cart[idx];
            if(val > item.stock_max) val = item.stock_max;

            item.cantidad = val;
            
            // Actualización rápida de montos en DOM
            this.recalcularTotales();
            
            const subtotalOriginal = item.precio * item.cantidad;
            const lineTotal = subtotalOriginal - (item.descuento_calculado || 0);
            const row = $(e.target).closest('.cart-item-row');
            row.find('.line-total-display').text('$' + lineTotal.toFixed(2));
            
            const descLabel = row.find('.text-success');
            if (item.descuento_calculado > 0) {
                if (descLabel.length) {
                    descLabel.text('-$' + item.descuento_calculado.toFixed(2));
                } else {
                    row.find('.text-end').append('<div class="text-success small fw-bold" style="font-size:0.7rem;">-$' + item.descuento_calculado.toFixed(2) + '</div>');
                }
            } else {
                descLabel.remove();
            }
        });

        $(document).on('change', '.edit-qty', () => {
            this.saveCart();
            this.ui();
        });

        // Edición de precio para servicios (Live Update)
        $(document).on('input', '.edit-price', (e) => {
            const itemIdx = $(e.target).data('idx');
            const val = parseFloat($(e.target).val()) || 0;
            const item = this.cart[itemIdx];
            item.precio = val;
            
            // Recalcular montos sin re-renderizar todo
            this.recalcularTotales();

            const subtotalOriginal = item.precio * item.cantidad;
            const lineTotal = subtotalOriginal - (item.descuento_calculado || 0);
            const row = $(e.target).closest('.cart-item-row');
            row.find('.line-total-display').text('$' + lineTotal.toFixed(2));
            
            const descLabel = row.find('.text-success');
            if (item.descuento_calculado > 0) {
                if (descLabel.length) {
                    descLabel.text('-$' + item.descuento_calculado.toFixed(2));
                } else {
                    row.find('.text-end').append('<div class="text-success small fw-bold" style="font-size:0.7rem;">-$' + item.descuento_calculado.toFixed(2) + '</div>');
                }
            } else {
                descLabel.remove();
            }
        });

        $(document).on('change', '.edit-price', () => {
            this.saveCart();
            this.ui();
        });

        // Edición de descuento por producto (Live Update)
        $(document).on('input', '.edit-desc', (e) => {
            const idx = $(e.target).data('idx');
            const val = parseFloat($(e.target).val()) || 0;
            const item = this.cart[idx];
            item.desc = val;
            
            // Recalcular montos sin re-renderizar todo
            this.recalcularTotales();

            const subtotalOriginal = item.precio * item.cantidad;
            const lineTotal = subtotalOriginal - (item.descuento_calculado || 0);
            const row = $(e.target).closest('.cart-item-row');
            row.find('.line-total-display').text('$' + lineTotal.toFixed(2));
            
            const descLabel = row.find('.text-success');
            if (item.descuento_calculado > 0) {
                if (descLabel.length) {
                    descLabel.text('-$' + item.descuento_calculado.toFixed(2));
                } else {
                    row.find('.text-end').append('<div class="text-success small fw-bold" style="font-size:0.7rem;">-$' + item.descuento_calculado.toFixed(2) + '</div>');
                }
            } else {
                descLabel.remove();
            }
        });

        $(document).on('change', '.edit-desc', () => {
            this.saveCart();
            this.ui();
        });

        // Alternar tipo de descuento por producto (Monto vs Porcentaje)
        $(document).on('click', '.btn-toggle-desc-row', (e) => {
            const idx = $(e.currentTarget).data('idx');
            const item = this.cart[idx];
            item.descType = item.descType === 0 ? 1 : 0;
            
            this.saveCart();
            this.ui();
        });
        
        // Bloquear escritura de decimales y caracteres no numéricos en cantidades
        $(document).on('keypress', '.edit-qty, .qty-consult, .qty-modal', function(e) {
            if (e.which < 48 || e.which > 57) e.preventDefault();
        });

        // Retiro de Caja
        $('#btn-open-withdraw').on('click', () => {
            $('#w-monto').val('0.00');
            $('#w-motivo-select').val('SEGURIDAD (EXCESO EFECTIVO)');
            $('#w-motivo-custom-wrapper').hide();
            $('#w-admin-user').val('');
            $('#w-admin-pass').val('');
            $('#w-observaciones').val('');
            $('#modalWithdraw').modal('show');
            $('#pos-search').val(''); // Limpiar el buscador principal explícitamente
            setTimeout(() => $('#w-monto').focus().select(), 300);
        });

        $('#w-motivo-select').on('change', function() {
            if ($(this).val() === 'OTRO') $('#w-motivo-custom-wrapper').fadeIn();
            else $('#w-motivo-custom-wrapper').hide();
        });

        $('.btn-close-withdraw').on('click', function() {
            const monto = parseFloat($('#w-monto').val()) || 0;
            const obs = $('#w-observaciones').val().trim();
            const user = $('#w-admin-user').val().trim();

            if (monto > 0 || obs !== '' || user !== '') {
                Swal.fire({
                    title: '¿Cancelar retiro?',
                    text: 'Se perderán los datos ingresados.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, cancelar',
                    cancelButtonText: 'No, continuar',
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#aaa',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#modalWithdraw').modal('hide');
                    }
                });
            } else {
                $('#modalWithdraw').modal('hide');
            }
        });

        // Cierre de caja (Redirección a ventana existente)
        $('#btn-open-close-cash').on('click', () => {
            const sid = $sesionId;
            if (sid > 0) {
                window.location.href = '$urlC' + sid + '&from=pos';
            } else {
                Swal.fire('Atención', 'No se detectó una sesión de caja abierta.', 'warning');
            }
        });

        $('#btn-confirm-withdraw').on('click', () => this.withdraw());
        
        CurrencyInput.init('#w-monto');
        CurrencyInput.init('#d-valor');

        // --- Modal de Descuentos ---
        $(document).on('click', '#btn-discount-trigger', () => {
            if (this.cart.length === 0) return;
            // Limpiar e inicializar inputs del modal
            const valFormateado = Number(this.discountValue || 0).toFixed(2);
            $('#d-valor').val(valFormateado);
            CurrencyInput.lastVal['#d-valor'] = valFormateado; // Actualizar caché de CurrencyInput
            $('#d-tipo').val(this.discountType || 'PORCENTAJE');
            $('#d-symbol').text(this.discountType === 'PORCENTAJE' ? '%' : '$');
            $('#d-admin-user').val('');
            $('#d-admin-pass').val('');
            $('#modalApplyDiscount').modal('show');
            setTimeout(() => $('#d-valor').focus(), 400);
        });

        // Cambiar símbolo del input del descuento al cambiar tipo
        $('#d-tipo').on('change', function() {
            const tipo = $(this).val();
            $('#d-symbol').text(tipo === 'PORCENTAJE' ? '%' : '$');
        });

        // Confirmar y validar descuento
        $('#btn-confirm-discount').on('click', () => this.applyDiscount());

        // Quitar descuento
        $(document).on('click', '#btn-remove-discount', () => {
            this.discountAmount = 0;
            this.discountValue = 0;
            this.discountAdmin = '';
            this.ui();
        });

        CurrencyInput.init('#ld-valor');

        // --- Descuentos de Línea Autorizados ---
        $(document).on('click', '.btn-trigger-line-discount', (e) => {
            const idx = $(e.currentTarget).data('idx');
            this.discountItemIdx = idx;
            const item = this.cart[idx];
            
            // Llenar campos
            $('#line-discount-prod-name').text(item.nombre);
            const valFormateado = Number(item.desc || 0).toFixed(2);
            $('#ld-valor').val(valFormateado);
            CurrencyInput.lastVal['#ld-valor'] = valFormateado; // Actualizar caché
            
            const tipoStr = item.descType === 1 ? 'MONTO' : 'PORCENTAJE';
            $('#ld-tipo').val(tipoStr);
            $('#ld-symbol').text(tipoStr === 'PORCENTAJE' ? '%' : '$');
            
            $('#ld-admin-user').val('');
            $('#ld-admin-pass').val('');
            
            $('#modalApplyLineDiscount').modal('show');
            setTimeout(() => $('#ld-valor').focus().select(), 400);
        });

        $('#ld-tipo').on('change', function() {
            const tipo = $(this).val();
            $('#ld-symbol').text(tipo === 'PORCENTAJE' ? '%' : '$');
        });

        $('#btn-confirm-line-discount').on('click', () => this.applyLineDiscount());

        $(document).on('click', '.btn-clear-line-discount', (e) => {
            const idx = $(e.currentTarget).data('idx');
            const item = this.cart[idx];
            item.desc = 0;
            item.descType = 0;
            
            this.saveCart();
            this.ui();
        });

        // --- Modal de Servicios ---
        $('#btn-open-services').on('click', () => {
            $('#input-srv-filter').val('');
            $('.srv-card-wrapper').show();
            $('#srv-empty').hide();
            $('#modalServices').modal('show');
            setTimeout(() => $('#input-srv-filter').focus(), 400);
        });

        // Filtro en tiempo real
        $('#input-srv-filter').on('input', function() {
            const q = $(this).val().toLowerCase().trim();
            let visible = 0;
            $('.srv-card-wrapper').each(function() {
                const match = $(this).data('nombre').includes(q);
                $(this).toggle(match);
                if (match) visible++;
            });
            $('#srv-empty').toggle(visible === 0);
        });

        // Agregar servicio al carrito con precio editable
        $(document).on('click', '.btn-add-service', (e) => {
            const btn = $(e.currentTarget);
            const p = JSON.parse(btn.attr('data-json'));
            // Leer precio del campo editable de la misma tarjeta
            const priceInput = btn.closest('.card-body').find('.srv-price-override');
            const customPrice = parseFloat(priceInput.val());
            if (!isNaN(customPrice) && customPrice >= 0) {
                p.precio = customPrice;
            }
            this.add(p);
            // Feedback visual en el botón
            const oldHtml = btn.html();
            btn.removeClass('btn-info').addClass('btn-success').html('<i class="fas fa-check me-1"></i> Agregado');
            setTimeout(() => {
                btn.removeClass('btn-success').addClass('btn-info').html(oldHtml);
            }, 1000);
        });
    },

    switchPane: function(pane) {
        if(pane === 'main') {
            $('#pane-secondary').hide();
            $('#pane-main').fadeIn(200);
            this.lastVal = '0.00';
            $('#m-recibido-cash').val('0.00').focus().select();
        } else {
            $('#lbl-secondary-title').text('Cobro con ' + this.selectedMetodo);
            const tot = parseFloat($('#total-display').text().replace('$',''));
            const cubierto = this.pagos.reduce((a, b) => a + Number(b.monto), 0);
            const rest = Math.max(0, tot - cubierto);
            
            $('#m-secondary-restante').text('$' + rest.toFixed(2));
            $('#m-recibido-secondary').val(rest.toFixed(2));
            $('#m-reference-secondary').val(''); // Limpiar referencia
            
            $('#pane-main').hide();
            $('#pane-secondary').fadeIn(200);
            
            if (this.selectedMetodo === 'TARJETA' || this.selectedMetodo === 'TRANSFERENCIA') {
                setTimeout(() => $('#m-reference-secondary').focus(), 100);
            } else {
                $('#m-recibido-secondary').focus().select();
            }
        }
    },

    // handleCurrencyInput refactorizado a archivo externo


    confirmCash: function() {
        if(POS.busy) return;
        const monto = parseFloat($('#m-recibido-cash').val()) || 0;
        const tot = parseFloat($('#total-display').text().replace('$',''));
        const cubiertoPrev = POS.pagos.reduce((a, b) => a + Number(b.monto), 0);
        const rest = tot - cubiertoPrev;

        if (monto < (rest - 0.01)) {
            alert('El efectivo debe cubrir el total restante ($' + rest.toFixed(2) + ')');
            return;
        }

        POS.pagos.push({ metodo: 'EFECTIVO', monto: monto });
        POS.uiPagos();
        POS.finishSale();
    },

    confirmSecondary: function() {
        if(POS.busy) return;
        let monto = parseFloat($('#m-recibido-secondary').val()) || 0;
        const tot = parseFloat($('#total-display').text().replace('$',''));
        const cubiertoPrev = POS.pagos.reduce((a, b) => a + Number(b.monto), 0);
        const rest = tot - cubiertoPrev;

        if (monto <= 0) return;
        
        // Auto-correct/cap the amount if it exceeds the outstanding balance
        if (monto > (rest + 0.009)) {
            monto = rest;
            $('#m-recibido-secondary').val(monto.toFixed(2));
        }

        const referencia = $('#m-reference-secondary').val().trim();

        if (!referencia) {
            Swal.fire({
                title: 'Referencia requerida',
                text: 'Por favor, ingrese el número de referencia o voucher para cobros con ' + POS.selectedMetodo.toLowerCase() + '.',
                icon: 'warning',
                confirmButtonColor: '#0891b2'
            });
            setTimeout(() => $('#m-reference-secondary').focus(), 150);
            return;
        }

        POS.pagos.push({ metodo: POS.selectedMetodo, monto: monto, referencia: referencia });
        POS.uiPagos();
        
        const cubiertoAhora = POS.pagos.reduce((a, b) => a + Number(b.monto), 0);
        if (cubiertoAhora >= (tot - 0.01)) {
            POS.finishSale();
        } else {
            POS.switchPane('main');
        }
    },

    withdraw: function() {
        const monto = parseFloat($('#w-monto').val()) || 0;
        let motivo = $('#w-motivo-select').val();
        if (motivo === 'OTRO') motivo = $('#w-motivo-otro').val().trim();
        
        const obs = $('#w-observaciones').val().trim();
        const user = $('#w-admin-user').val().trim();
        const pass = $('#w-admin-pass').val();

        if (monto <= 0) { alert('Ingrese un monto válido.'); return; }
        if (!motivo) { alert('Ingrese el motivo del retiro.'); return; }
        if (!user || !pass) { alert('Ingrese las credenciales del administrador.'); return; }

        if (this.busy) return;
        this.busy = true;
        const btn = $('#btn-confirm-withdraw');
        const oldHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Procesando...');

        $.post('$urlW', {
            monto: monto,
            motivo: motivo,
            observaciones: obs,
            username_admin: user,
            password_admin: pass
        }, (res) => {
            if (res.success) {
                alert(res.message);
                $('#modalWithdraw').modal('hide');
                location.reload();
            } else {
                alert(res.message);
                this.busy = false;
                btn.prop('disabled', false).html(oldHtml);
            }
        }).fail(() => {
            alert('Error crítico de red/servidor');
            this.busy = false;
            btn.prop('disabled', false).html(oldHtml);
        });
    },

    applyDiscount: function() {
        const valor = parseFloat($('#d-valor').val());
        const tipo = $('#d-tipo').val();
        const user = $('#d-admin-user').val().trim();
        const pass = $('#d-admin-pass').val();

        if (isNaN(valor) || valor <= 0) {
            Swal.fire({
                title: 'Atención',
                text: 'Por favor, ingrese un valor de descuento válido mayor a cero.',
                icon: 'warning',
                confirmButtonColor: '#28a745'
            });
            return;
        }

        if (tipo === 'PORCENTAJE' && valor > 100) {
            Swal.fire({
                title: 'Atención',
                text: 'El porcentaje de descuento no puede ser mayor al 100%.',
                icon: 'warning',
                confirmButtonColor: '#28a745'
            });
            return;
        }

        if (!user || !pass) {
            Swal.fire({
                title: 'Atención',
                text: 'Ingrese las credenciales del administrador.',
                icon: 'warning',
                confirmButtonColor: '#28a745'
            });
            return;
        }

        const btn = $('#btn-confirm-discount');
        const oldHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Procesando...');

        $.post('$urlD', {
            username_admin: user,
            password_admin: pass
        }, (res) => {
            if (res.success) {
                this.discountType = tipo;
                this.discountValue = valor;
                this.discountAdmin = res.admin_username;
                $('#modalApplyDiscount').modal('hide');
                Swal.fire({
                    title: '¡Autorizado!',
                    text: 'Descuento global aplicado por: ' + res.admin_username,
                    icon: 'success',
                    timer: 1800,
                    showConfirmButton: false
                });
                this.ui();
            } else {
                Swal.fire({
                    title: 'Error de autorización',
                    text: res.message || 'Credenciales incorrectas.',
                    icon: 'error',
                    confirmButtonColor: '#dc3545'
                });
                btn.prop('disabled', false).html(oldHtml);
            }
        }).fail(() => {
            Swal.fire({
                title: 'Error de conexión',
                text: 'Error crítico de red/servidor al validar descuento.',
                icon: 'error',
                confirmButtonColor: '#dc3545'
            });
            btn.prop('disabled', false).html(oldHtml);
        });
    },

    applyLineDiscount: function() {
        const idx = this.discountItemIdx;
        if (idx === undefined || idx === null || idx < 0) return;
        
        const item = this.cart[idx];
        const tipo = $('#ld-tipo').val();
        const valor = parseFloat($('#ld-valor').val()) || 0;
        const user = $('#ld-admin-user').val().trim();
        const pass = $('#ld-admin-pass').val();

        if (isNaN(valor) || valor <= 0) {
            Swal.fire({
                title: 'Atención',
                text: 'Por favor, ingrese un valor de descuento válido mayor a cero.',
                icon: 'warning',
                confirmButtonColor: '#28a745'
            });
            return;
        }

        const subtotalOriginal = item.precio * item.cantidad;
        if (tipo === 'PORCENTAJE' && valor > 100) {
            Swal.fire({
                title: 'Atención',
                text: 'El porcentaje de descuento no puede ser mayor al 100%.',
                icon: 'warning',
                confirmButtonColor: '#28a745'
            });
            return;
        }
        if (tipo === 'MONTO' && valor > subtotalOriginal) {
            Swal.fire({
                title: 'Atención',
                text: 'El descuento no puede ser mayor al subtotal del producto.',
                icon: 'warning',
                confirmButtonColor: '#28a745'
            });
            return;
        }

        if (!user || !pass) {
            Swal.fire({
                title: 'Atención',
                text: 'Ingrese las credenciales del administrador.',
                icon: 'warning',
                confirmButtonColor: '#28a745'
            });
            return;
        }

        const btn = $('#btn-confirm-line-discount');
        const oldHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Procesando...');

        $.post('$urlD', {
            username_admin: user,
            password_admin: pass
        }, (res) => {
            if (res.success) {
                item.descType = tipo === 'PORCENTAJE' ? 0 : 1;
                item.desc = valor;
                $('#modalApplyLineDiscount').modal('hide');
                Swal.fire({
                    title: '¡Autorizado!',
                    text: 'Descuento de producto autorizado por: ' + res.admin_username,
                    icon: 'success',
                    timer: 1800,
                    showConfirmButton: false
                });
                this.saveCart();
                this.ui();
            } else {
                Swal.fire({
                    title: 'Error de autorización',
                    text: res.message || 'Credenciales incorrectas.',
                    icon: 'error',
                    confirmButtonColor: '#dc3545'
                });
                btn.prop('disabled', false).html(oldHtml);
            }
        }).fail(() => {
            Swal.fire({
                title: 'Error de conexión',
                text: 'Error crítico de red/servidor al validar descuento.',
                icon: 'error',
                confirmButtonColor: '#dc3545'
            });
            btn.prop('disabled', false).html(oldHtml);
        });
    },

    finishSale: function() {
        this.busy = true;
        const tot = parseFloat($('#total-display').text().replace('$',''));
        const cubierto = this.pagos.reduce((a, b) => a + Number(b.monto), 0);
        const sub = parseFloat($('#subtotal-display').text().replace('$',''));
        const tax = parseFloat($('#tax-display-hidden').val()) || 0;
        
        let metFinal = this.pagos[0].metodo;
        if (this.pagos.length > 1) metFinal = 'MIXTO';

        const payload = { 
            items: this.cart, 
            pagos: this.pagos,
            total: tot, 
            subtotal: sub,
            impuestos: tax,
            descuento: this.discountAmount || 0,
            descuento_autorizado_por: this.discountAdmin || null,
            monto_pagado: cubierto,
            cambio: Math.max(0, cubierto - tot),
            metodo_pago: metFinal 
        };

        $.post('$urlP', payload, (res) => {
            if(res.success) {
                this.cart = [];
                this.saveCart();
                $('#modalPago').modal('hide');
                $('#msg-exito').text('Ticket #' + res.ticket);
                
                // Guardar ID del último ticket vendido
                localStorage.setItem('pos_last_venta_id', res.venta_id);
                $('#btn-last-ticket').show();
                
                // Mostrar cuenta regresiva interactiva en el botón
                let segundos = 3;
                const btnSiguiente = $('#btn-next-sale');
                btnSiguiente.html(`<i class="fas fa-arrow-right me-1"></i> Siguiente venta (\${segundos}s)`);
                
                $('#modalExito').modal('show');
                const printUrlSep = '$urlI'.includes('?') ? '&' : '?';
                
                if ($('#chk-auto-print').is(':checked')) {
                    // Si el switch está encendido, cargamos el iframe. Al cargarse, el ticket se auto-imprime.
                    $('#p-frame').attr('src', '$urlI' + printUrlSep + 'id=' + res.venta_id);
                }
                
                const intervalo = setInterval(() => {
                    segundos--;
                    if (segundos > 0) {
                        btnSiguiente.html(`<i class="fas fa-arrow-right me-1"></i> Siguiente venta (\${segundos}s)`);
                    } else {
                        clearInterval(intervalo);
                    }
                }, 1000);

                setTimeout(() => {
                    clearInterval(intervalo);
                    location.reload();
                }, 3000);
            } else {
                Swal.fire({
                    title: 'Error al procesar venta',
                    text: res.message || 'Error desconocido del sistema.',
                    icon: 'error',
                    confirmButtonColor: '#dc3545'
                });
                this.busy = false;
            }
        }).fail(() => {
            Swal.fire({
                title: 'Error de servidor',
                text: 'Falla crítica del servidor al registrar la venta.',
                icon: 'error',
                confirmButtonColor: '#dc3545'
            });
            this.busy = false;
        });
    },

    quitarPago: function(idx) {
        this.pagos.splice(idx, 1);
        this.uiPagos();
    },

    uiPagos: function() {
        const b = $('#lista-pagos-cuerpo');
        b.empty();
        let cubierto = 0;
        this.pagos.forEach((p, idx) => {
            cubierto += Number(p.monto);
            const refText = p.referencia ? ' <small class="text-muted font-monospace">(' + p.referencia + ')</small>' : '';
            b.append(`<tr>
                <td class="ps-3"><span class="badge bg-secondary">\${p.metodo}</span>\${refText}</td>
                <td class="text-end pe-3 font-monospace">$\${Number(p.monto).toFixed(2)}</td>
                <td class="text-center"><button class="btn btn-sm btn-link text-danger btn-remove-pago" data-idx="\${idx}"><i class="fas fa-times"></i></button></td>
            </tr>`);
        });

        const tot = parseFloat($('#total-display').text().replace('$',''));
        const rest = Math.max(0, tot - cubierto);
        const cambio = Math.max(0, cubierto - tot);

        $('#m-cubierto').text('$' + cubierto.toFixed(2));
        $('#m-restante').text('$' + rest.toFixed(2));
        $('#m-resumen-total').text('$' + tot.toFixed(2));

        if (rest <= 0.009) {
            $('#lbl-restante').parent().removeClass('text-danger').addClass('text-success');
            $('#cambio-box').toggle(cambio > 0.009);
            $('#m-cambio').text('$' + cambio.toFixed(2));
            $('#pane-main button').prop('disabled', true).addClass('opacity-50');
        } else {
            $('#lbl-restante').parent().removeClass('text-success').addClass('text-danger');
            $('#cambio-box').hide();
            $('#pane-main button').prop('disabled', false).removeClass('opacity-50');
            
            // Re-validar botón de efectivo al entrar al panel o quitar pagos
            const m = parseFloat($('#m-recibido-cash').val()) || 0;
            const isOk = m >= (rest - 0.009);
            $('#btn-cobrar-cash').prop('disabled', !isOk).toggleClass('opacity-50', !isOk);
        }
    },

    quickAdd: function(code) {
        $.get('$urlS', { q: code }, (res) => {
            if(res.length > 0) {
                const p = res.find(i => i.codigo_barras === code || i.codigo_interno === code) || res[0];
                this.add(p);
            } else {
                $('#modalErrorBarcode').modal('show');
                setTimeout(() => $('#modalErrorBarcode').modal('hide'), 1800);
            }
        });
    },

    search: function(q, isConsult = false) {
        $.get('$urlS', { q: q }, (res) => {
            const b = isConsult ? $('#modal-consult-results') : $('#modal-search-results');
            b.empty();
            if(res.length === 0) {
                b.append(`<tr><td colspan="\${isConsult ? 6 : 4}" class="text-center py-4">No se encontraron productos</td></tr>`);
                return;
            }
            res.forEach(p => {
                const displayMarca = p.marca_nombre ? ` <span class="text-muted small fw-normal"> - \${p.marca_nombre}</span>` : '';
                if(isConsult) {
                    b.append(`<tr>
                        <td class="py-3"><b>\${p.nombre}</b>\${displayMarca}</td>
                        <td class="text-center py-3 small text-muted">\${p.codigo_barras || p.codigo_interno || '-'}</td>
                        <td class="text-center py-3">$\${p.precio.toFixed(2)}</td>
                        <td class="text-center py-3">
                            <input type="number" class="form-control form-control-sm text-center qty-consult mx-auto" value="1" min="1" step="1" data-price="\${p.precio}" style="width: 70px;">
                        </td>
                        <td class="text-center py-3"><span class="h4 fw-bold text-success total-consult mb-0">$\${p.precio.toFixed(2)}</span></td>
                        <td class="text-center py-3">
                            \${p.es_servicio ? '<span class="badge bg-info">Servicio</span>' : `<span class="badge \${p.stock > 0 ? 'bg-success' : (p.stock_vencido > 0 ? 'bg-warning' : 'bg-danger')}">\${p.stock > 0 ? parseInt(p.stock) : (p.stock_vencido > 0 ? '0 (vencido)' : '0')}</span>`}
                        </td>
                    </tr>`);
                } else {
                    const pj = JSON.stringify(p).replace(/'/g, "&apos;");
                    // MODO NORMAL (Descomentar para agrupar / Comentar para pruebas)
                    const exist = this.cart.find(i => i.producto_id === p.id);
                    // const exist = null; // MODO PRUEBA: Forzamos que siempre muestre el botón "+"
                    const currentQty = exist ? exist.cantidad : 1;

                    b.append(`<tr>
                        <td><b>\${p.nombre}</b>\${displayMarca}</td>
                        <td class="text-center">$\${p.precio.toFixed(2)}</td>
                        <td class="text-center">
                            \${p.es_servicio ? '<span class="badge bg-info">Servicio</span>' : `
                            <span class="badge \${p.stock > 0 ? 'bg-success' : (p.stock_vencido > 0 ? 'bg-warning' : 'bg-danger')}">
                                \${p.stock > 0 ? parseInt(p.stock) : (p.stock_vencido > 0 ? '0 (vencido)' : '0')}
                            </span>`}
                        </td>
                        <td class="text-end">
                            <div class="input-group input-group-sm" style="width: 130px; margin-left: auto;">
                                <input type="number" class="form-control qty-modal border-primary" value="\${currentQty}" min="1" step="1" max="\${p.stock}" \${(!p.es_servicio && p.stock <= 0) ? 'disabled' : ''}>
                                <button class="btn \${exist ? 'btn-success':'btn-primary'} add-p" data-json='\${pj}' \${(!p.es_servicio && p.stock <= 0) ? 'disabled' : ''}>
                                    <i class="fas \${exist ? 'fa-sync-alt':'fa-plus'}"></i>
                                </button>
                            </div>
                        </td>
                    </tr>`);
                }
            });
        });
    },

    add: function(p, setQty = null) {
        const pId = p.id || p.producto_id;
        const exist = this.cart.find(i => i.producto_id === pId);
        
        if (!p.es_servicio && p.stock <= 0 && !exist) {
            const isExpired = p.stock_vencido > 0;
            Swal.fire({
                title: isExpired ? 'Producto vencido' : 'Sin existencias',
                text: isExpired 
                    ? 'El producto "' + p.nombre + '" tiene unidades en el sistema pero todas han caducado.'
                    : 'El producto "' + p.nombre + '" no cuenta con stock disponible en el inventario.',
                icon: isExpired ? 'warning' : 'error',
                confirmButtonColor: '#0d6efd',
                allowOutsideClick: false,
                allowEscapeKey: false
            });
            return;
        }
        
        // Si requiere receta y no está en el carrito, pedir confirmación
        if (p.requiere_receta && !exist) {
            Swal.fire({
                title: '¿Receta Médica?',
                html: 'El producto "' + p.nombre + '" requiere receta médica para su venta<br><b>¿El cliente la presentó?</b>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, continuar',
                cancelButtonText: 'No, cancelar',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#dc3545',
                allowOutsideClick: false,
                allowEscapeKey: false
            }).then((result) => {
                if (result.isConfirmed) {
                    this.executeAdd(p, setQty);
                }
            });
            return;
        }

        this.executeAdd(p, setQty);
    },

    executeAdd: function(p, setQty = null) {
        const pId = p.id || p.producto_id;
        // MODO NORMAL (Descomentar para agrupar / Comentar para pruebas)
        const exist = this.cart.find(i => i.producto_id === pId);
        // const exist = null; // MODO PRUEBA: Comentamos la búsqueda para crear línea nueva siempre

        if(exist) {
            if(setQty !== null) exist.cantidad = setQty;
            else exist.cantidad++;
            
            if(exist.cantidad > (p.stock || exist.stock_max)) {
                exist.cantidad = (p.stock || exist.stock_max);
                alert('Stock máximo en inventario alcanzado');
            }
            if(exist.cantidad <= 0) this.remove(this.cart.indexOf(exist));
        } else {
            this.cart.push({
                producto_id: p.id, 
                nombre: p.nombre, 
                marca_nombre: p.marca_nombre || '',
                precio: p.precio, 
                cantidad: setQty || 1, 
                stock_max: p.stock,
                impuesto_porcentaje: p.impuesto_porcentaje || 0,
                requiere_receta: p.requiere_receta || 0,
                es_servicio: p.es_servicio || 0,
                desc: 0,
                descType: 0
            });
        }
        this.saveCart();
        this.ui();
    },

    remove: function(idx) { 
        this.cart.splice(idx, 1); 
        this.saveCart();
        this.ui(); 
    },

    recalcularTotales: function() {
        let totalGeneral = 0, netoAcumulado = 0, impuestosAcumulados = 0;
        let totalLineDiscounts = 0;

        this.cart.forEach(i => {
            const subtotalOriginal = i.precio * i.cantidad;
            let descCalculado = 0;
            if (i.desc > 0) {
                if (i.descType === 0) { // %
                    descCalculado = subtotalOriginal * (i.desc / 100);
                } else { // $
                    descCalculado = i.desc;
                }
            }
            if (descCalculado > subtotalOriginal) descCalculado = subtotalOriginal;
            
            i.descuento_calculado = descCalculado;
            i.descuento = descCalculado; // Sincronizar para el payload de VentaDetalle
            totalLineDiscounts += descCalculado;

            const totalLinea = subtotalOriginal - descCalculado;
            const factorImpuesto = 1 + (i.impuesto_porcentaje / 100);
            const netoLinea = totalLinea / factorImpuesto;
            const impuestoLinea = totalLinea - netoLinea;
            
            totalGeneral += totalLinea;
            netoAcumulado += netoLinea;
            impuestosAcumulados += impuestoLinea;
        });

        // Aplicar Descuento Autorizado (Global)
        if (this.discountValue > 0) {
            if (this.discountType === 'PORCENTAJE') {
                this.discountAmount = totalGeneral * (this.discountValue / 100);
            } else {
                this.discountAmount = this.discountValue;
            }
            if (this.discountAmount > totalGeneral) {
                this.discountAmount = totalGeneral;
            }
            
            let discountedTotal = totalGeneral - this.discountAmount;
            if (discountedTotal < 0) discountedTotal = 0;

            // Recalcular subtotal e impuestos proporcionalmente
            let factorImpuesto = totalGeneral > 0 ? (netoAcumulado / totalGeneral) : 1;
            netoAcumulado = discountedTotal * factorImpuesto;
            impuestosAcumulados = discountedTotal - netoAcumulado;
            
            totalGeneral = discountedTotal;
        } else {
            this.discountAmount = 0;
        }

        // Actualizar contenedor del descuento global de forma dinámica y consistente
        const container = $('#global-discount-container');
        container.empty();

        const hasItems = this.cart.length > 0;

        if (this.discountValue > 0) {
            // Descuento global aplicado: mostrar píldora verde compacta con botón de quitar (igual que la línea)
            const valorFormateado = this.discountType === 'PORCENTAJE' ? Number(this.discountValue).toFixed(0) + '%' : '$' + Number(this.discountValue).toFixed(2);
            container.append(`
                <div class="btn-group btn-group-sm" style="height: 24px;">
                    <button type="button" class="btn btn-sm btn-success text-white py-0 px-2 fw-bold" id="btn-discount-trigger" style="font-size: 0.75rem; border-top-left-radius: 12px; border-bottom-left-radius: 12px;">
                        <i class="fas fa-percentage me-1"></i>-\${valorFormateado}
                    </button>
                    <button type="button" class="btn btn-sm btn-danger text-white py-0 px-2" id="btn-remove-discount" style="border-top-right-radius: 12px; border-bottom-right-radius: 12px;" title="Quitar descuento">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `);
        } else {
            // Sin descuento global: mostrar botón de contorno verde "Descuento" (igual que la línea)
            container.append(`
                <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 fw-bold" id="btn-discount-trigger" style="font-size: 0.75rem; border-radius: 12px; height: 24px;" \${hasItems ? '' : 'disabled'}>
                    <i class="fas fa-plus me-1"></i>Descuento
                </button>
            `);
        }

        $('#total-display').text('$' + totalGeneral.toFixed(2));
        $('#subtotal-display').text('$' + netoAcumulado.toFixed(2));
        $('#tax-display').text('$' + impuestosAcumulados.toFixed(2));
        $('#tax-display-hidden').val(impuestosAcumulados.toFixed(2));
    },

    ui: function() {
        this.recalcularTotales();

        const c = $('#cart-items-container');
        c.empty();
        
        this.cart.forEach((i, idx) => {
            const totalLinea = i.precio * i.cantidad;
            const displayMarca = i.marca_nombre ? `<div class="small text-muted" style="margin-top:-3px;">\${i.marca_nombre}</div>` : '';

            c.append(`<div class="cart-item-row p-2 border-bottom d-flex flex-column gap-1" style="min-height: 60px;">
                <div class="d-flex justify-content-between align-items-start">
                    <div style="flex: 1; min-width: 0;">
                        <div class="fw-bold small text-truncate" title="\${i.nombre}">\${i.nombre}</div>
                        \${displayMarca}
                        <div class="small text-muted" style="font-size:0.7rem;">\$\${Number(i.precio).toFixed(2)} c/u</div>
                    </div>
                    <div class="text-end" style="min-width: 90px;">
                        <div class="fw-bold text-primary small line-total-display">\$\${(i.precio * i.cantidad - (i.descuento_calculado || 0)).toFixed(2)}</div>
                        \${i.descuento_calculado > 0 ? '<div class="text-success small fw-bold" style="font-size:0.7rem;">-\$' + i.descuento_calculado.toFixed(2) + '</div>' : ''}
                    </div>
                    <button type="button" class="btn btn-sm btn-link text-danger rem-p p-0 ms-2" data-idx="\${idx}"><i class="fas fa-times-circle fa-lg"></i></button>
                </div>
                <div class="d-flex align-items-center gap-3 mt-1">
                    <div class="d-flex align-items-center gap-1">
                        <span class="text-muted" style="font-size: 0.7rem;">Cant:</span>
                        <input type="number" class="form-control form-control-sm edit-qty text-center" value="\${i.cantidad}" min="1" step="1" max="\${i.stock_max}" style="width: 48px; height: 24px; padding: 0;" data-idx="\${idx}">
                    </div>
                    \${i.es_servicio ? '<div class="d-flex align-items-center gap-1"><span class="text-muted" style="font-size: 0.7rem;">Precio:</span><div class="input-group input-group-sm" style="width: 70px; height: 24px;"><span class="input-group-text p-0 px-1 text-primary fw-bold" style="font-size: 0.7rem;">$</span><input type="text" class="form-control form-control-sm edit-price p-0 text-center fw-bold text-primary" value="' + Number(i.precio).toFixed(2) + '" style="font-size: 0.7rem;" data-idx="' + idx + '"></div></div>' : ''}
                    <div class="d-flex align-items-center gap-1">
                        <span class="text-muted" style="font-size: 0.7rem;">Descuento:</span>
                        \${i.desc > 0 ? '<div class="btn-group btn-group-sm" style="height: 24px;"><button type="button" class="btn btn-sm btn-success text-white btn-trigger-line-discount py-0 px-2 fw-bold" style="font-size: 0.7rem; border-top-left-radius: 12px; border-bottom-left-radius: 12px;" data-idx="' + idx + '"><i class="fas fa-percentage me-1"></i>-' + (i.descType === 0 ? Number(i.desc).toFixed(0) + '%' : '$' + Number(i.desc).toFixed(2)) + '</button><button type="button" class="btn btn-sm btn-danger text-white btn-clear-line-discount py-0 px-2" style="font-size: 0.7rem; border-top-right-radius: 12px; border-bottom-right-radius: 12px;" data-idx="' + idx + '" title="Quitar descuento"><i class="fas fa-times"></i></button></div>' : '<button type="button" class="btn btn-sm btn-outline-success btn-trigger-line-discount py-0 px-2" style="font-size: 0.7rem; border-radius: 12px;" data-idx="' + idx + '"><i class="fas fa-plus me-1"></i>Descuento</button>'}
                    </div>
                </div>
            </div>`);
        });
        
        // Habilitar/Deshabilitar botones
        const hasItems = this.cart.length > 0;
        $('#btn-clear-cart, #btn-finalizar-venta').prop('disabled', !hasItems).toggleClass('opacity-50', !hasItems);
        if (!hasItems) {
            this.discountAmount = 0;
            this.discountValue = 0;
            this.discountAdmin = '';
            $('#btn-remove-discount').hide();
        }

        // Auto-scroll al fondo para ver siempre el último producto añadido
        c.scrollTop(c[0].scrollHeight);
    },

    pay: function() {
        if(this.cart.length === 0) return;
        this.pagos = [];
        this.busy = false;
        this.lastVal = '0.00';
        const tot = $('#total-display').text();
        $('#m-total').text(tot);
        $('#m-resumen-total').text(tot);
        $('#m-recibido-cash').val('0.00');
        $('#m-cambio').text('$0.00');
        $('#cambio-box').hide();
        
        const modal = $('#modalPago');
        modal.modal('show');
        
        modal.one('shown.bs.modal', function() {
            $('#m-recibido-cash').focus().select();
        });

        this.switchPane('main');
        this.uiPagos();
    }
};

$(() => POS.init());
JS;
$this->registerJs($js);
?>
