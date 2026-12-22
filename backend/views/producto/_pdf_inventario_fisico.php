<?php
use yii\helpers\Html;
?>
<div class="pdf-container" style="font-family: Arial, sans-serif;">
    <div style="text-align: center; margin-bottom: 10px;">
        <div style="font-size: 20px; font-weight: bold; color: #1E1B2E; margin-bottom: 4px;">Punto de venta</div>
    </div>
    <h2 style="text-align: center; color: #333; margin-top: 5px;">Hoja de conteo físico</h2>
    <p style="text-align: right; font-size: 12px;">Fecha del Reporte: <?= date('d/m/Y H:i') ?></p>
    
    <table border="1" cellspacing="0" cellpadding="8" style="width: 100%; border-collapse: collapse; margin-top: 20px;">
        <thead>
            <tr style="background-color: #f2f2f2;">
                <th style="width: 10%;">ID</th>
                <th style="width: 50%; text-align: left;">Producto / Descripción</th>
                <th style="width: 12%; text-align: center;">Stock sistema</th>
                <th style="width: 12%; text-align: center;">Conteo real</th>
                <th style="width: 16%; text-align: center;">Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): ?>
                <tr>
                    <td style="text-align: center;"><?= $producto->id ?></td>
                    <td>
                        <strong><?= Html::encode($producto->nombre) ?></strong><br>
                        <small style="color: #666;"><?= $producto->codigo_barras ?> | <?= $producto->categoria->nombre ?? '' ?></small>
                    </td>
                    <td style="text-align: center;"><?= number_format($producto->stock_total, 0) ?></td>
                    <td style="text-align: center; font-weight: bold; background-color: #fff9db;">
                        <?= isset($conteos[$producto->id]) ? number_format($conteos[$producto->id], 0) : '0' ?>
                    </td>
                    <td style="text-align: center; font-weight: bold;">
                        <?php 
                            if (!isset($conteos[$producto->id])) {
                                echo '<span style="color: #d9534f;">FALTANTE TOTAL</span>';
                            } else {
                                $diff = $conteos[$producto->id] - $producto->stock_total;
                                if ($diff == 0) echo '<span style="color: #5cb85c;">OK</span>';
                                elseif ($diff > 0) echo '<span style="color: #5bc0de;">SOBRANTE</span>';
                                else echo '<span style="color: #d9534f;">FALTANTE</span>';
                            }
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top: 60px;">
        <table style="width: 100%; font-family: Arial, sans-serif;">
            <tr>
                <td style="width: 44%; vertical-align: bottom; text-align: center;">
                    <p style="font-size: 11px; font-weight: bold; margin: 0 0 4px 0;">Responsable de conteo</p>
                    <p style="font-size: 13px; margin: 0 0 28px 0; text-transform: uppercase;"><?= Html::encode(Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos) ?></p>
                    <hr style="border: 0; border-top: 1px solid #333; margin: 0 0 4px 0;">
                    <p style="font-size: 9px; color: #555; margin: 0;">Nombre y firma</p>
                </td>
                <td style="width: 12%;"></td>
                <td style="width: 44%; vertical-align: bottom; text-align: center;">
                    <p style="font-size: 11px; font-weight: bold; margin: 0 0 4px 0;">Testigo / Validador</p>
                    <p style="font-size: 13px; color: #888; margin: 0 0 28px 0;">Nombre: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>
                    <hr style="border: 0; border-top: 1px solid #333; margin: 0 0 4px 0;">
                    <p style="font-size: 9px; color: #555; margin: 0;">Firma del testigo que presenció el conteo</p>
                </td>
            </tr>
        </table>
    </div>
</div>
