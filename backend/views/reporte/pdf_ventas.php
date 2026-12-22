<?php
use yii\helpers\Html;

/** @var array $ventas */
/** @var string $fecha */
/** @var string $subtitulo */
/** @var string $titulo */
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #2c3e50; }
        .header { text-align: center; border-bottom: 2px solid #2ecc71; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { font-size: 24px; font-weight: bold; color: #2ecc71; }
        .title { font-size: 20px; margin-top: 10px; text-transform: uppercase; }
        .info { margin-bottom: 20px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background-color: #f8f9fa; color: #64748b; text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0; font-size: 11px; text-transform: uppercase; }
        td { padding: 10px; border-bottom: 1px solid #f1f5f9; font-size: 12px; }
        .total-box { margin-top: 30px; text-align: right; padding: 15px; background: #f8f9fa; border-radius: 10px; }
        @page {
            footer: html_ventasFooter;
        }
    </style>
</head>
<body>
    <div class="header">
        <!-- Logo personalizado: <img src="<?= Yii::getAlias('@webroot/img/logos/logo.svg') ?>" alt="Logo del negocio" style="max-height: 80px; width: auto; display: block; margin: 0 auto; border: none;"> -->
        <div style="font-size: 20px; font-weight: bold; color: #1E1B2E; text-align: center;">Punto de venta</div>
        <div class="title"><?= Html::encode($titulo ?? 'Reporte Detallado de Ventas') ?></div>
        <div class="info">Emitido el: <?= date('d/m/Y H:i') ?> | <?= $subtitulo ?></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Ticket</th>
                <th>Fecha y hora</th>
                <th>Cliente</th>
                <th>Método</th>
                <th style="text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $granTotal = 0;
            foreach ($ventas as $v): 
                $granTotal += $v->total;
            ?>
                <tr>
                    <td>#<?= \yii\helpers\Html::encode($v->numero_ticket) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($v->fecha)) ?></td>
                    <td>Venta mostrador</td>
                    <td><?= \yii\helpers\Html::encode($v->metodo_pago) ?></td>
                    <td style="text-align: right; font-weight: bold;">$<?= number_format($v->total, 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total-box">
        <span style="font-size: 14px; color: #64748b;">Total recaudado</span><br>
        <span style="font-size: 24px; font-weight: bold; color: #1e293b;">$<?= number_format($granTotal, 2) ?></span>
    </div>

    <div style="margin-top: 50px; border-top: 1px solid #ccc; padding-top: 10px; width: 300px;">
        <p style="font-size: 11px; margin: 0;"><strong>Revisado y generado por:</strong></p>
        <p style="font-size: 14px; margin: 5px 0; color: #2c3e50;"><?= Html::encode(Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos) ?></p>
        <p style="font-size: 10px; color: #94a3b8; margin: 0;">Firma del responsable</p>
    </div>

    <htmlpagefooter name="ventasFooter">
        <div style="border-top: 1px solid #e2e8f0; padding-top: 6px;">
            <table width="100%" style="border: none; border-collapse: collapse; font-family: 'Helvetica', sans-serif; font-size: 8px; color: #64748b;">
                <tr>
                    <td width="40%" style="border: none; text-align: left; padding: 0; color: #64748b;">
                        Generado por: <span style="color: #2c3e50; font-weight: bold;"><?= Html::encode(Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos) ?></span>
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
                        &copy; 2026 Punto de venta - Sistema de gestión administrativa.
                    </td>
                </tr>
            </table>
        </div>
    </htmlpagefooter>
</body>
</html>
