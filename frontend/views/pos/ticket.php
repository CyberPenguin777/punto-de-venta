<?php
/** @var common\models\Venta $model */
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            width: 72mm; /* Optimizado para papel de 80mm */
            margin: 0;
            padding: 2mm;
            font-size: 12px;
            line-height: 1.2;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .header { margin-bottom: 5mm; }
        .divider { border-top: 1px dashed #000; margin: 2mm 0; }
        table { width: 100%; border-collapse: collapse; }
        .footer { margin-top: 5mm; font-size: 10px; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print();">

    <div class="header text-center">
        <div class="bold" style="font-size: 16px;">Mi negocio</div>
        <div>Calle Principal #123, Ciudad</div>
        <div>Tel: (503) 2222-2222</div>
        <div>NIT: 0614-000000-101-0</div>
    </div>

    <div class="divider"></div>

    <div class="info">
        <div>TICKET: <?= $model->numero_ticket ?></div>
        <div>FECHA: <?= Yii::$app->formatter->asDatetime($model->fecha) ?></div>
        <div>CAJERO: <?= $model->usuario->username ?></div>
    </div>

    <div class="divider"></div>

    <table class="items">
        <thead>
            <tr>
                <th align="left">DESCRIPCIÓN</th>
                <th align="right">CANT</th>
                <th align="right">SUBT.</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // Agrupar detalles por producto (ya que descuenta por lotes)
            $resumen = [];
            foreach ($model->ventaDetalles as $det) {
                if (!isset($resumen[$det->producto_id])) {
                    $resumen[$det->producto_id] = [
                        'nombre' => $det->producto->nombre,
                        'cantidad' => 0,
                        'subtotal' => 0
                    ];
                }
                $resumen[$det->producto_id]['cantidad'] += $det->cantidad;
                $resumen[$det->producto_id]['subtotal'] += $det->subtotal;
            }

            foreach ($resumen as $item): ?>
                <tr>
                    <td><?= mb_strimwidth($item['nombre'], 0, 20, "..") ?></td>
                    <td align="right"><?= number_format($item['cantidad'], 0) ?></td>
                    <td align="right">$<?= number_format($item['subtotal'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="divider"></div>

    <div class="totals text-right">
        <div>SUBTOTAL: $<?= number_format($model->subtotal, 2) ?></div>
        <div>IVA: $<?= number_format($model->impuestos, 2) ?></div>
        <div class="bold" style="font-size: 14px;">TOTAL: $<?= number_format($model->total, 2) ?></div>
    </div>

    <div class="divider"></div>

    <div class="payment-info">
        <div>MÉTODO: <?= $model->metodo_pago ?></div>
        <div>RECIBIDO: $<?= number_format($model->monto_pagado, 2) ?></div>
        <div>CAMBIO: $<?= number_format($model->cambio, 2) ?></div>
    </div>

    <div class="footer text-center">
        <p>*** GRACIAS POR SU PREFERENCIA ***</p>
        <p>Conserve su ticket para cambios o reclamos.</p>
    </div>

    <div class="no-print" style="margin-top: 20px; text-align: center;">
        <button onclick="window.print()">Imprimir de nuevo</button>
        <button onclick="window.close()" id="btn-cerrar">Cerrar</button>
    </div>

</body>
</html>
