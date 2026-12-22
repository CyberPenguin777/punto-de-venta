<?php
use yii\helpers\Html;
/** @var common\models\ConteoFisicoSesion $sesion */
/** @var common\models\ConteoFisicoDetalle[] $detalles */
$responsable = $sesion->usuario->nombre_completo;
$fecha = date('d/m/Y H:i', strtotime($sesion->fecha));

$totalFaltantes = 0;
$totalSobrantes = 0;
$totalOk = 0;
foreach ($detalles as $d) {
    if ($d->diferencia < 0) $totalFaltantes++;
    elseif ($d->diferencia > 0) $totalSobrantes++;
    else $totalOk++;
}
?>
<div style="font-family: Arial, sans-serif; color: #333;">

    <div style="text-align: center; margin-bottom: 8px;">
        <div style="font-size: 20px; font-weight: bold; color: #1E1B2E; margin-bottom: 4px;">Punto de venta</div>
    </div>
    <h2 style="text-align: center; margin: 4px 0; font-size: 18px; letter-spacing: 1px;">Hoja de conteo físico</h2>
    <p style="text-align: center; color: #666; font-size: 11px; margin: 2px 0;">Punto de venta General</p>

    <table style="width: 100%; margin-top: 12px; font-size: 11px;">
        <tr>
            <td><strong>Fecha del conteo:</strong> <?= $fecha ?></td>
            <td style="text-align: right;"><strong>Responsable:</strong> <?= Html::encode($responsable) ?></td>
        </tr>
        <tr>
            <td><strong>Total ítems contados:</strong> <?= count($detalles) ?></td>
            <td style="text-align: right;">
                <span style="color: #5cb85c; font-weight:bold;">Correcto OK: <?= $totalOk ?></span> &nbsp;
                <span style="color: #5bc0de; font-weight:bold;">↑ Sobrantes: <?= $totalSobrantes ?></span> &nbsp;
                <span style="color: #d9534f; font-weight:bold;">↓ Faltantes: <?= $totalFaltantes ?></span>
            </td>
        </tr>
    </table>

    <table border="1" cellspacing="0" cellpadding="7" style="width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 11px;">
        <thead>
            <tr style="background-color: #2c3e50; color: white;">
                <th style="text-align: left; width: 40%;">Producto</th>
                <th style="text-align: center; width: 8%;">Código</th>
                <th style="text-align: center; width: 14%;">Stock sistema</th>
                <th style="text-align: center; width: 14%;">Conteo real</th>
                <th style="text-align: center; width: 12%;">Diferencia</th>
                <th style="text-align: center; width: 12%;">Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($detalles as $d): ?>
            <?php
                $rowBg = '#fff';
                $estadoText = '<span style="color:#5cb85c;font-weight:bold;">OK</span>';
                if ($d->diferencia > 0) {
                    $rowBg = '#eaf6ff';
                    $estadoText = '<span style="color:#1a73e8;font-weight:bold;">SOBRANTE</span>';
                } elseif ($d->diferencia < 0) {
                    $rowBg = '#fff5f5';
                    $estadoText = '<span style="color:#d9534f;font-weight:bold;">FALTANTE</span>';
                }
                $difText = ($d->diferencia > 0 ? '+' : '') . number_format($d->diferencia, 0);
            ?>
            <tr style="background-color: <?= $rowBg ?>;">
                <td><strong><?= Html::encode($d->nombre) ?></strong></td>
                <td style="text-align:center; font-size:9px; color:#888;"><?= Html::encode($d->codigo_barras ?? '—') ?></td>
                <td style="text-align:center;"><?= number_format($d->stock_sistema, 0) ?></td>
                <td style="text-align:center; font-weight:bold; background-color:#fff9db;"><?= number_format($d->conteo_real, 0) ?></td>
                <td style="text-align:center; font-weight:bold;"><?= $difText ?></td>
                <td style="text-align:center;"><?= $estadoText ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top: 60px;">
        <table style="width: 100%; font-family: Arial, sans-serif;">
            <tr>
                <!-- Columna izquierda: Responsable -->
                <td style="width: 44%; vertical-align: bottom; text-align: center;">
                    <p style="font-size: 11px; font-weight: bold; margin: 0 0 4px 0;">Responsable de conteo</p>
                    <p style="font-size: 13px; margin: 0 0 28px 0; text-transform: uppercase;"><?= Html::encode($responsable) ?></p>
                    <hr style="border: 0; border-top: 1px solid #333; margin: 0 0 4px 0;">
                    <p style="font-size: 9px; color: #555; margin: 0;">Nombre y firma</p>
                </td>
                <!-- Espaciador central -->
                <td style="width: 12%;"></td>
                <!-- Columna derecha: Testigo -->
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
