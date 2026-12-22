<?php
use yii\helpers\Html;
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #2c3e50; font-size: 11px; }
        .header { text-align: center; border-bottom: 2px solid #2ecc71; padding-bottom: 10px; margin-bottom: 20px; }
        .logo { font-size: 24px; font-weight: bold; color: #2ecc71; }
        .title { font-size: 16px; margin-top: 5px; color: #7f8c8d; }
        
        .info-table { width: 100%; margin-bottom: 30px; border-collapse: collapse; }
        .info-table td { padding: 5px; vertical-align: top; }
        .label { font-weight: bold; color: #34495e; width: 120px; }
        
        .items-table { width: 100%; border-collapse: collapse; }
        .items-table th { background: #f8f9fa; padding: 10px; text-align: left; border-bottom: 1px solid #dee2e6; }
        .items-table td { padding: 10px; border-bottom: 1px solid #f1f2f6; }
        
        .total-box { margin-top: 30px; text-align: right; }
        .total-label { font-size: 14px; font-weight: bold; }
        .total-value { font-size: 18px; font-weight: bold; color: #2ecc71; }
        
        @page {
            footer: html_compraFooter;
        }
    </style>
</head>
<body>
    <div class="header">
        <div style="font-size: 20px; font-weight: bold; color: #1E1B2E; margin-bottom: 4px;">Punto de venta</div>
        <div class="title">Comprobante de ingreso de mercancía</div>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">Proveedor:</td>
            <td><?= Html::encode($model->proveedor->nombre_comercial) ?></td>
            <td class="label">Fecha factura:</td>
            <td><?= date('d/m/Y', strtotime($model->fecha_emision)) ?></td>
        </tr>
        <tr>
            <td class="label">Documento:</td>
            <td><?= $model->tipo_documento ?> #<?= $model->numero_documento ?></td>
            <td class="label">Fecha recepción:</td>
            <td><?= date('d/m/Y H:i', strtotime($model->fecha_recepcion)) ?></td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Producto</th>
                <th style="text-align: center;">Cantidad</th>
                <th style="text-align: right;">Costo unit.</th>
                <th style="text-align: right;">Total línea</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($detalles as $d): ?>
            <tr>
                <td><?= Html::encode($d->producto->nombre) ?></td>
                <td style="text-align: center;"><?= number_format($d->cantidad) ?></td>
                <td style="text-align: right;">$<?= number_format($d->precio_costo, 2) ?></td>
                <td style="text-align: right;">$<?= number_format($d->total_linea, 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total-box">
        <span class="total-label">Subtotal neto: </span><span class="total-value">$<?= number_format($model->total, 2) ?></span>
    </div>

    <div style="margin-top: 50px; border-top: 1px solid #ccc; padding-top: 10px; width: 350px;">
        <p style="font-size: 11px; margin: 0;"><strong>Recepción y captura avalada por:</strong></p>
        <p style="font-size: 14px; margin: 5px 0; color: #2c3e50;"><?= Html::encode(Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos) ?></p>
        <p style="font-size: 10px; color: #94a3b8; margin: 0;">Sello y firma del almacén / responsable</p>
    </div>

    <htmlpagefooter name="compraFooter">
        <div style="border-top: 1px solid #e2e8f0; padding-top: 6px;">
            <table width="100%" style="border: none; border-collapse: collapse; font-family: 'Helvetica', sans-serif; font-size: 8px; color: #64748b;">
                <tr>
                    <td width="40%" style="border: none; text-align: left; padding: 0; color: #64748b;">
                        Factura registrada por: <span style="color: #2c3e50; font-weight: bold;"><?= Html::encode(Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos) ?></span>
                    </td>
                    <td width="30%" style="border: none; text-align: center; padding: 0; color: #64748b;">
                        Fecha: <span style="color: #2c3e50; font-weight: bold;"><?= date('d/m/Y H:i') ?></span>
                    </td>
                    <td width="30%" style="border: none; text-align: right; padding: 0; color: #64748b;">
                        Página {PAGENO} de {nbpg}
                    </td>
                </tr>
                <tr>
                    <td colspan="3" style="border: none; text-align: center; padding-top: 4px; color: #94a3b8; font-size: 7px;">
                        Este documento es un comprobante fiscal y operativo interno.
                        <br>&copy; <?= date('Y') ?> Punto de venta - Gestión de inventarios corporativos.
                    </td>
                </tr>
            </table>
        </div>
    </htmlpagefooter>
</body>
</html>
