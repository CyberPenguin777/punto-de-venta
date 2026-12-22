<?php
use yii\helpers\Html;
?>
<div class="table-responsive" style="max-height: 450px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 0 0 15px 15px;">
    <table class="table table-hover align-middle mb-0 bg-white">
        <thead class="bg-primary text-white sticky-top" style="z-index: 10;">
            <tr>
                <th class="ps-4 py-2 border-0" style="width: 70%; font-size: 13px;">Producto</th>
                <th class="text-center py-2 border-0" style="font-size: 13px;">Stock</th>
                <th class="text-center py-2 border-0" style="font-size: 13px;">Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): ?>
                <?php $isAdded = in_array($producto->id, $tomaIds); ?>
                <tr id="search-row-<?= $producto->id ?>" 
                    class="<?= $isAdded ? 'table-light' : '' ?>" 
                    style="transition: background 0.2s; cursor: default;">
                    <td class="ps-4 py-2">
                        <div class="fw-bold text-dark" style="font-size: 14px;"><?= Html::encode($producto->nombre) ?></div>
                    </td>
                    <td class="text-center py-2">
                        <span class="badge bg-light text-muted border fw-normal" style="font-size: 12px;">
                            <?= number_format($producto->stock_total, 0) ?>
                        </span>
                    </td>
                    <td class="text-center py-2">
                        <?php if ($isAdded): ?>
                            <span class="text-success shadow-sm d-inline-block rounded-circle bg-success bg-opacity-10" style="width: 32px; height: 32px; line-height: 32px;" title="Ya en lista">
                                <i class="fas fa-check"></i>
                            </span>
                        <?php else: ?>
                            <button class="btn btn-primary d-flex align-items-center justify-content-center mx-auto shadow-sm" 
                                    style="width: 32px; height: 32px; border-radius: 8px;"
                                    onclick="agregarALista(<?= $producto->id ?>)">
                                <i class="fas fa-plus"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($productos)): ?>
                <tr>
                    <td colspan="3" class="text-center py-4 text-muted">
                        <i class="fas fa-search me-2"></i> No hay coincidencias
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
    /* Estilo para que el scroll sea más visible y moderno */
    .table-responsive::-webkit-scrollbar {
        width: 8px;
    }
    .table-responsive::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 0 0 15px 0;
    }
    .table-responsive::-webkit-scrollbar-thumb {
        background: #0d6efd;
        border-radius: 10px;
    }
    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: #0a58ca;
    }
    .table-hover tbody tr:hover {
        background-color: #f8f9ff !important;
    }
</style>
