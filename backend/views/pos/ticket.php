<?php
use yii\helpers\Html;
use common\models\Configuracion;

$config = Configuracion::getEmpresaConfig();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Ticket #<?= $model->numero_ticket ?></title>
    <style>
        * { box-sizing: border-box; }
        body { 
            font-family: 'Courier New', Courier, monospace; 
            font-size: 11px; 
            line-height: 1.2;
            width: 100%; 
            max-width: 80mm; 
            margin: 0 auto; 
            padding: 5px; 
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .divider { border-top: 1px dashed #000; margin: 4px 0; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { vertical-align: top; padding: 1px 0; }
        .table th:nth-child(2), .table td:nth-child(2) { padding-left: 5px; padding-right: 5px; }
        .header { margin-bottom: 5px; }
        .footer { margin-top: 10px; font-size: 9px; }
        .footer p { margin: 0; } /* Elimina el margen por defecto del párrafo */
        @media print {
            body { 
                width: 100%; 
                max-width: 100%; 
                margin: 0; 
                padding: 0px 6px; 
            }
            @page { 
                margin: 0; 
                size: auto; 
            }
        }
    </style>
</head>
<body>
    <div class="header text-center">
        <!-- Logo personalizado: <img src="<?= Yii::$app->request->baseUrl ?>/img/logos/logo.png" alt="Logo del negocio" style="max-width: 100px; width: 100%; height: auto; margin-bottom: 4px; filter: grayscale(1);"> -->
        <div style="font-size: 16px; font-weight: bold; margin-bottom: 4px;">Punto de venta</div>
        <div class="bold" style="font-size: 16px;"><?= Html::encode($config['nombre']) ?></div>
        <?php if ($config['mostrar_direccion']): ?>
            <div><?= Html::encode($config['direccion']) ?></div>
        <?php endif; ?>
        <?php if ($config['mostrar_telefono']): ?>
            <div>TEL: <?= Html::encode($config['telefono']) ?></div>
        <?php endif; ?>
        <?php if ($config['mostrar_rfc']): ?>
            <div>RFC: <?= Html::encode($config['rfc']) ?></div>
        <?php endif; ?>
    </div>

    <div class="divider"></div>
    <div>TICKET: <?= $model->numero_ticket ?></div>
    <div>FECHA: <?= date('d/m/Y H:i', strtotime($model->fecha)) ?></div>
    <div>CAJERO: <?= Html::encode($model->usuario->nombre_completo ?? 'SISTEMA') ?></div>
    <div class="divider"></div>

    <table class="table">
        <thead>
            <tr>
                <th class="text-left">CANT</th>
                <th class="text-left">PROD</th>
                <th class="text-right">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($model->ventaDetalles as $det): ?>
            <tr>
                <td><?= number_format($det->cantidad, 0) ?></td>
                <td>
                    <?= Html::encode($det->producto->nombre) ?>
                    <?php if ($det->descuento > 0): ?>
                        <br><span style="font-size: 10px; color: #555;">(Desc: -$<?= number_format($det->descuento, 2) ?>)</span>
                    <?php endif; ?>
                </td>
                <td class="text-right"><?= number_format($det->subtotal, 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="divider"></div>
    <div class="text-right">SUBTOTAL (sin IVA): $<?= number_format($model->subtotal, 2) ?></div>
    <div class="text-right">IVA: $<?= number_format($model->impuestos, 2) ?></div>
    <?php if ($model->descuento > 0): ?>
        <div class="text-right">DESCUENTO GLOBAL: -$<?= number_format($model->descuento, 2) ?></div>
    <?php endif; ?>
    <div class="text-right bold" style="font-size: 14px;">TOTAL: $<?= number_format($model->total, 2) ?></div>
    <div class="divider"></div>

    <div class="bold">DESGLOSE DE PAGO:</div>
    <?php if ($model->metodo_pago === 'MIXTO' || !empty($model->ventaPagos)): ?>
        <?php foreach ($model->ventaPagos as $pago): ?>
            <div class="text-right">
                <?= $pago->metodo ?>: $<?= number_format($pago->monto, 2) ?>
                <?php if (!empty($pago->referencia)): ?>
                    <br><span style="font-size: 10px;">Ref: <?= Html::encode($pago->referencia) ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="text-right"><?= $model->metodo_pago ?>: $<?= number_format($model->monto_pagado, 2) ?></div>
    <?php endif; ?>

    <div class="text-right">CAMBIO: $<?= number_format($model->cambio, 2) ?></div>

    <div class="divider"></div>
    <div class="footer text-center">
        <p>¡Gracias por su compra!<br>Conserve su comprobante para cualquier reclamo.</p>
    </div>

    <script>
        window.addEventListener('load', function() {
            window.print();
        });
    </script>
</body>
</html>
