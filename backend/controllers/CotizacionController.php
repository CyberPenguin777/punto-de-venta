<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\AccessControl;
use common\models\Producto;
use yii\helpers\Url;

/**
 * CotizacionController para la generación de cotizaciones administrativas (PDF).
 */
class CotizacionController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $u = \common\models\Usuario::findOne(['username' => Yii::$app->user->identity->username]);
                            return $u && $u->rol && strtolower($u->rol->nombre) === 'administrador';
                        }
                    ],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        return $this->render('index');
    }

    public function actionGenerarPdf()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $data = Yii::$app->request->post();

        if (empty($data['items'])) {
            return ['success' => false, 'message' => 'No hay productos para cotizar.'];
        }

        $items = $data['items'];
        $globalDesc = (float)($data['globalDesc'] ?? 0);
        $globalType = (int)($data['globalDescType'] ?? 0);
        
        $userModel = Yii::$app->user->identity;
        $usuario = ($userModel) ? $userModel->nombres . ' ' . $userModel->apellidos : 'Administrador';
        $fecha = date('d/m/Y H:i');

        $logoUrl = Yii::getAlias('@webroot/img/logos/logo_transparent.png');
        $html = "
        <style>
            body { font-family: 'Helvetica', sans-serif; color: #333; line-height: 1.5; }
            .header { text-align: center; margin-bottom: 25px; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; }
            .info { margin-bottom: 20px; font-size: 13px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background: #f8f9fa; padding: 10px; border: 1px solid #dee2e6; font-size: 11px; text-transform: uppercase; }
            td { padding: 8px; border: 1px solid #eee; font-size: 11px; }
            .total-area { margin-top: 25px; background: #f9f9f9; padding: 15px; border-radius: 8px; border: 1px solid #eee; }
            .footer { margin-top: 40px; font-size: 10px; color: #777; text-align: center; border-top: 1px solid #eee; padding-top: 15px; }
            .text-blue { color: #0d6efd; }
        </style>
        <div class='header'>
            <img src='$logoUrl' style='height: 80px; width: auto; margin-bottom: 5px;'>
            <p style='margin: 0; font-weight: bold; color: #666;'>COTIZACIÓN INFORMATIVA</p>
        </div>
        <div class='info'>
            <table style='border:none; width:100%;'>
                <tr>
                    <td style='border:none;'><strong>Fecha:</strong> $fecha</td>
                    <td style='border:none; text-align: right;'><strong>Atendido por:</strong> $usuario</td>
                </tr>
            </table>
        </div>
        <table>
            <thead>
                <tr>
                    <th style='width: 40%;'>Producto</th>
                    <th style='text-align: center;'>Precio Unit.</th>
                    <th style='text-align: center;'>Cant.</th>
                    <th style='text-align: center;'>Descuento</th>
                    <th style='text-align: right;'>Subtotal</th>
                </tr>
            </thead>
            <tbody>";
            
        $subtotalGeneral = 0;
        foreach($items as $i) {
            $nombre = $i['nombre'] ?? 'Producto';
            $precio = (float)($i['precio'] ?? 0);
            $qty = (int)($i['qty'] ?? 1);
            $disc = (float)($i['desc'] ?? 0);
            $type = (int)($i['descType'] ?? 0);

            $lineSub = $precio * $qty;
            $lineFinal = $lineSub;
            $descText = '-';

            if ($disc > 0) {
                if ($type === 0) { // %
                    $lineFinal = $lineSub * (1 - ($disc / 100));
                    $descText = number_format($disc, 0) . "%";
                } else if ($type === 1) { // Total $
                    $lineFinal = $lineSub - $disc;
                    $descText = "-$" . number_format($disc, 2);
                } else { // Unit $
                    $lineFinal = ($precio - $disc) * $qty;
                    $descText = "-$" . number_format($disc, 2) . "/u";
                }
            }
            
            $lineFinal = max(0, $lineFinal);
            $subtotalGeneral += $lineFinal;

            $html .= "<tr>
                <td><strong>$nombre</strong></td>
                <td style='text-align: center;'>$".number_format($precio, 2)."</td>
                <td style='text-align: center;'>$qty</td>
                <td style='text-align: center;'>$descText</td>
                <td style='text-align: right; font-weight: bold;'>$".number_format($lineFinal, 2)."</td>
            </tr>";
        }

        $html .= "</tbody></table>";

        // Cálculos Globales
        $montoGlobal = 0;
        if ($globalDesc > 0) {
            $montoGlobal = ($globalType === 0) ? ($subtotalGeneral * ($globalDesc/100)) : $globalDesc;
        }
        $totalFinal = max(0, $subtotalGeneral - $montoGlobal);

        $html .= "
        <div class='total-area'>
            <table style='width: 100%; border: none;'>
                <tr>
                    <td style='border: none; text-align: right; padding: 2px;'>Subtotal partidas:</td>
                    <td style='border: none; text-align: right; padding: 2px; width: 100px;'>$".number_format($subtotalGeneral, 2)."</td>
                </tr>";
        
        if ($montoGlobal > 0) {
            $labelG = ($globalType === 0) ? "Desc. Global ({$globalDesc}%):" : "Desc. Global:";
            $html .= "<tr>
                        <td style='border: none; text-align: right; padding: 2px; color: #d9534f;'>$labelG</td>
                        <td style='border: none; text-align: right; padding: 2px; color: #d9534f;'>-$".number_format($montoGlobal, 2)."</td>
                      </tr>";
        }

        $html .= "
                <tr>
                    <td style='border: none; text-align: right; font-size: 18px; font-weight: bold; padding-top: 10px;'>TOTAL FINAL:</td>
                    <td style='border: none; text-align: right; font-size: 18px; font-weight: bold; padding-top: 10px; color: #0d6efd;'>$".number_format($totalFinal, 2)."</td>
                </tr>
            </table>
        </div>
        <div class='footer'>
            <p>Vigencia de cotización: 15 días. Precios sujetos a cambios sin previo aviso.</p>
            <p><strong>Punto de venta General</strong></p>
        </div>";

        try {
            // Asegurar directorio
            $dir = Yii::getAlias('@webroot/uploads/cotizaciones/');
            if (!is_dir($dir)) {
                \yii\helpers\FileHelper::createDirectory($dir);
            }

            $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => 'Letter']);
            $mpdf->SetTitle('Cotización - Punto de venta');
            $mpdf->SetFooter('Cotizado por: ' . \yii\helpers\Html::encode($usuario) . ' | Fecha: {DATE j/m/Y H:i} | Página {PAGENO}');
            $mpdf->WriteHTML($html);
            
            $name = 'cotiz_' . time() . '.pdf';
            $path = $dir . $name;
            $mpdf->Output($path, 'F');

            return [
                'success' => true,
                'pdf_url' => Url::to(['cotizacion/descargar', 'name' => $name])
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function actionDescargar($name)
    {
        $path = Yii::getAlias('@webroot/uploads/cotizaciones/') . $name;
        if (file_exists($path)) {
            return Yii::$app->response->sendFile($path, 'Cotizacion_POS_'.date('dmY').'.pdf', [
                'inline' => false
            ]);
        }
        throw new \yii\web\NotFoundHttpException("Archivo no encontrado.");
    }
}
