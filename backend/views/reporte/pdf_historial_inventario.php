<?php
use yii\helpers\Html;
?>
<div style="font-family: 'Helvetica', sans-serif; color: #333;">
    <!-- CABECERA -->
    <table width="100%" style="border-bottom: 2px solid #3498db; padding-bottom: 10px; margin-bottom: 20px;">
        <tr>
            <td width="30%">
                <div style="font-size: 20px; font-weight: bold; color: #1E1B2E; margin-bottom: 4px;">Punto de venta</div>
            </td>
            <td width="40%" align="center">
                <h1 style="color: #2c3e50; margin: 0; font-size: 20px;">Mi negocio</h1>
                <p style="margin: 5px 0; color: #7f8c8d; font-size: 13px;">Historial de Auditoría</p>
            </td>
            <td width="30%" align="right" style="color: #2c3e50; font-size: 12px;">
                <strong>Fecha auditoría:</strong> <?= date('d/m/Y', strtotime($fecha)) ?><br>
                <strong>Motivo:</strong> <?= Html::encode($motivo) ?>
            </td>
        </tr>
    </table>

    <!-- INFO RESUMEN -->
    <div style="background-color: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #e5e7eb;">
        <table width="100%">
            <tr>
                <td>
                    <span style="font-size: 11px; color: #666; text-transform: uppercase;">Estado del Reporte</span><br>
                    <strong style="color: #27ae60;">VALIDADO Y ARCHIVADO</strong>
                </td>
                <td align="right" style="text-align: right;">
                    <span style="font-size: 11px; color: #666; text-transform: uppercase;">Total de ajustes realizados</span><br>
                    <strong style="font-size: 18px; color: #2c3e50;"><?= count($movimientos) ?> Productos</strong>
                </td>
            </tr>
        </table>
    </div>

    <!-- TABLA DE MOVIMIENTOS -->
    <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; font-size: 11px;">
        <thead>
            <tr style="background-color: #2c3e50; color: #ffffff;">
                <th align="left" style="border: 1px solid #ddd;">PRODUCTO</th>
                <th align="center" style="border: 1px solid #ddd;">TIPO</th>
                <th align="center" style="border: 1px solid #ddd;">CANT. AJUSTE</th>
                <th align="center" style="border: 1px solid #ddd;">STOCK ANTERIOR</th>
                <th align="center" style="border: 1px solid #ddd;">STOCK FINAL</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($movimientos as $m): ?>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 8px;">
                        <strong><?= Html::encode($m->producto->nombre) ?></strong><br>
                        <span style="color: #7f8c8d; font-size: 9px;"><?= $m->producto->codigo_barras ?></span>
                    </td>
                    <td align="center" style="border: 1px solid #ddd;">
                        <span style="background-color: <?= $m->tipo === 'ENTRADA' ? '#e8f5e9' : '#ffebee' ?>; color: <?= $m->tipo === 'ENTRADA' ? '#2e7d32' : '#c62828' ?>; padding: 3px 6px; border-radius: 4px; font-weight: bold;">
                            <?= \yii\helpers\Html::encode($m->tipo) ?>
                        </span>
                    </td>
                    <td align="center" style="border: 1px solid #ddd; font-weight: bold;"><?= number_format($m->cantidad, 0) ?></td>
                    <td align="center" style="border: 1px solid #ddd; color: #7f8c8d;"><?= number_format($m->stock_anterior, 0) ?></td>
                    <td align="center" style="border: 1px solid #ddd; font-weight: bold; background-color: #fcfcfc;"><?= number_format($m->stock_nuevo, 0) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- PIE DE PAGINA -->
    <div style="margin-top: 50px; border-top: 1px solid #eee; padding-top: 20px;">
        <table width="100%">
            <tr>
                <td width="33%" align="center">
                    <div style="border-top: 1px solid #333; width: 150px; margin: 0 auto; padding-top: 5px;">
                        <strong>Firma auditor</strong><br>
                        <span style="font-size: 10px; text-transform: uppercase;"><?= Html::encode(Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos) ?></span>
                    </div>
                </td>
                <td width="33%" align="center">
                    <div style="border-top: 1px solid #333; width: 150px; margin: 0 auto; padding-top: 5px;">Sello sucursal</div>
                </td>
                <td width="33%" align="center">
                    <div style="border-top: 1px solid #333; width: 150px; margin: 0 auto; padding-top: 5px;">Recepción Gerencia</div>
                </td>
            </tr>
        </table>
        <p style="text-align: center; font-size: 9px; color: #999; margin-top: 30px;">
            Este documento es una copia fiel de los registros digitales de auditoría de Punto de venta - Generado el <?= date('d/m/Y H:i') ?>
        </p>
    </div>
</div>
