<?php
use yii\helpers\Html;

/** @var common\models\SesionCaja $model */
/** @var common\models\Venta[] $ventas */
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #2c3e50; }
        .header { text-align: center; border-bottom: 2px solid #3498db; padding-bottom: 10px; margin-bottom: 20px; }
        .logo { font-size: 22px; font-weight: bold; color: #3498db; }
        .title { font-size: 18px; margin-top: 5px; text-transform: uppercase; }
        
        .grid-info { width: 100%; margin-bottom: 20px; }
        .grid-info td { padding: 5px; font-size: 12px; }
        .label { font-weight: bold; color: #7f8c8d; width: 150px; }
        
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background-color: #f8f9fa; color: #64748b; text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0; font-size: 10px; text-transform: uppercase; }
        table.items td { padding: 8px; border-bottom: 1px solid #f1f5f9; font-size: 11px; }
        
        .summary-box { margin-top: 20px; border-top: 2px solid #eee; padding-top: 10px; }
        .stat-row { display: flex; justify-content: flex-end; margin-bottom: 5px; font-size: 12px; }
        .stat-label { font-weight: bold; width: 200px; text-align: right; display: inline-block; }
        .stat-value { width: 100px; text-align: right; display: inline-block; font-weight: bold; }
        
        @page {
            footer: html_turnoFooter;
        }
    </style>
</head>
<body>
    <div class="header">
        <div style="font-size: 20px; font-weight: bold; color: #1E1B2E; margin-bottom: 4px;">Punto de venta</div>
        <div class="title">Reporte de cierre de turno</div>
    </div>

    <table class="grid-info">
        <tr>
            <td class="label">Cajero:</td>
            <td><?= \yii\helpers\Html::encode($model->usuario->nombre_completo) ?></td>
            <td class="label">Estado sesión:</td>
            <td style="font-weight: bold; color: <?= $model->estado === 'ABIERTA' ? 'green' : 'red' ?>"><?= \yii\helpers\Html::encode($model->estado) ?></td>
        </tr>
        <tr>
            <td class="label">Apertura:</td>
            <td><?= date('d/m/Y H:i', strtotime($model->fecha_apertura)) ?></td>
            <td class="label">Monto inicial:</td>
            <td>$<?= number_format($model->monto_apertura, 2) ?></td>
        </tr>
        <tr>
            <td class="label">Cierre:</td>
            <td><?= $model->fecha_cierre ? date('d/m/Y H:i', strtotime($model->fecha_cierre)) : 'En curso...' ?></td>
            <td class="label">Efectivo final:</td>
            <td>$<?= number_format($model->monto_real_efectivo, 2) ?></td>
        </tr>
    </table>

    <h4 style="border-bottom: 1px solid #eee; padding-bottom: 5px; color: #3498db;">Detalle de ventas del turno</h4>
    <table class="items">
        <thead>
            <tr>
                <th style="text-align: center;">Ticket</th>
                <th style="text-align: center;">Fecha y hora</th>
                <th style="text-align: center;">Método</th>
                <th style="text-align: center;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $subtotalVentas = 0;
            foreach ($ventas as $v): 
                $subtotalVentas += $v->total;
            ?>
                <tr>
                    <td style="text-align: center;">#<?= \yii\helpers\Html::encode($v->numero_ticket) ?></td>
                    <td style="text-align: center;"><?= date('d/m/Y H:i', strtotime($v->fecha)) ?></td>
                    <td style="text-align: center;"><?= \yii\helpers\Html::encode($v->metodo_pago) ?></td>
                    <td style="text-align: center; font-weight: bold;">$<?= number_format($v->total, 2) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($ventas)): ?>
                <tr><td colspan="4" style="text-align: center; color: #999;">No hay ventas registradas en este turno.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h4 style="border-bottom: 1px solid #eee; padding-bottom: 5px; color: #f39c12; margin-top: 30px;">Otros movimientos (egresos y retiros)</h4>
    <table class="items">
        <thead>
            <tr>
                <th style="text-align: center;">Tipo</th>
                <th style="text-align: center;">Fecha y hora</th>
                <th style="text-align: center;">Concepto o motivo</th>
                <th style="text-align: center;">Monto</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $totalEgresosPdf = 0;
            foreach ($movimientos as $m): 
                if ($m->tipo === \common\models\CajaMovimiento::TIPO_EGRESO) $totalEgresosPdf += $m->monto;
            ?>
                <tr>
                    <td style="text-align: center; font-weight: bold; color: <?= $m->tipo === \common\models\CajaMovimiento::TIPO_EGRESO ? '#e74c3c' : '#27ae60' ?>"><?= \yii\helpers\Html::encode($m->tipo) ?></td>
                    <td style="text-align: center;"><?= date('d/m/Y H:i', strtotime($m->fecha)) ?></td>
                    <td style="text-align: center; max-width: 250px; font-size: 9px;"><?= Html::encode($m->motivo) ?></td>
                    <td style="text-align: center; color: #e74c3c;">-$<?= number_format($m->monto, 2) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($movimientos)): ?>
                <tr><td colspan="4" style="text-align: center; color: #999;">No hay movimientos registrados.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="summary-box">
        <div class="stat-row">
            <span class="stat-label">Total ventas:</span>
            <span class="stat-value">$<?= number_format($subtotalVentas, 2) ?></span>
        </div>
        <div class="stat-row">
            <span class="stat-label">Saldo inicial:</span>
            <span class="stat-value">$<?= number_format($model->monto_apertura, 2) ?></span>
        </div>
        <div class="stat-row" style="border-top: 1px solid #eee; padding-top: 5px;">
            <span class="stat-label">Efectivo esperado:</span>
            <span class="stat-value">$<?= number_format($model->monto_esperado_efectivo, 2) ?></span>
        </div>
        <?php if ($model->estado === 'CERRADA'): ?>
        <div class="stat-row">
            <span class="stat-label">Efectivo entregado (real):</span>
            <span class="stat-value">$<?= number_format($model->monto_real_efectivo, 2) ?></span>
        </div>
        <div class="stat-row" style="color: <?= $model->diferencia < 0 ? 'red' : 'green' ?>">
            <span class="stat-label">Diferencia (sobrante/faltante):</span>
            <span class="stat-value">$<?= number_format($model->diferencia, 2) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <div style="margin-top: 50px; border-top: 1px solid #ccc; padding-top: 10px; width: 300px;">
        <p style="font-size: 11px; margin: 0;"><strong>Revisado y generado por:</strong></p>
        <p style="font-size: 14px; margin: 5px 0; color: #2c3e50;"><?= Html::encode(Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos) ?></p>
        <p style="font-size: 10px; color: #94a3b8; margin: 0;">Firma del responsable</p>
    </div>

    <htmlpagefooter name="turnoFooter">
        <div style="border-top: 1px solid #e2e8f0; padding-top: 6px;">
            <table width="100%" style="border: none; border-collapse: collapse; font-family: 'Helvetica', sans-serif; font-size: 8px; color: #64748b;">
                <tr>
                    <td width="45%" style="border: none; text-align: left; padding: 0; color: #64748b;">
                        Arqueo generado por: <span style="color: #2c3e50; font-weight: bold;"><?= Html::encode($model->usuario->nombre_completo) ?></span>
                    </td>
                    <td width="20%" style="border: none; text-align: center; padding: 0; color: #64748b;">
                        Turno: <span style="color: #2c3e50; font-weight: bold;">#<?= $model->id ?></span>
                    </td>
                    <td width="35%" style="border: none; text-align: right; padding: 0; color: #64748b;">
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
