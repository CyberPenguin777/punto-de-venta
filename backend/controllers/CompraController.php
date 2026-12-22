<?php

namespace backend\controllers;

use common\models\Compra;
use common\models\CompraDetalle;
use common\models\Producto;
use common\models\Proveedor;
use common\models\LoteProducto;
use common\models\MovimientoInventario;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\Json;
use yii\helpers\Html;

class CompraController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                    'class' => \yii\filters\AccessControl::class,
                    'rules' => [
                        [
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                    ],
                ],
                'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $desde = Yii::$app->request->get('desde');
        $hasta = Yii::$app->request->get('hasta');

        $query = Compra::find()->orderBy(['fecha_recepcion' => SORT_DESC]);

        if ($desde || $hasta) {
            if ($desde) {
                $query->andWhere(['>=', 'fecha_recepcion', $desde . ' 00:00:00']);
            }
            if ($hasta) {
                $query->andWhere(['<=', 'fecha_recepcion', $hasta . ' 23:59:59']);
            }
        } else {
            // Default: Últimas 10 para no sobrecargar
            $query->limit(10);
        }

        $compras = $query->all();

        return $this->render('index', [
            'compras' => $compras,
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }

    public function actionCreate()
    {
        $model = new Compra();
        $proveedores = Proveedor::find()->all();

        if ($this->request->isPost) {
            $data = $this->request->post();
            $transaction = Yii::$app->db->beginTransaction();

            try {
                $model->usuario_id = Yii::$app->user->id;
                $model->proveedor_id = $data['Compra']['proveedor_id'];
                $model->tipo_documento = $data['Compra']['tipo_documento'];
                $model->numero_documento = $data['Compra']['numero_documento'];
                $model->total = $data['total_final'];
                $model->fecha_emision = $data['Compra']['fecha_emision'];
                $model->estado = 'RECIBIDO';

                if (!$model->save()) {
                    throw new \Exception("Error al guardar la factura de compra: " . implode(', ', $model->getErrorSummary(true)));
                }

                $items = Json::decode($data['items_json'] ?? '[]');
                if (empty($items)) {
                    throw new \Exception("Debe agregar al menos un producto a la compra.");
                }

                foreach ($items as $item) {
                    // 1. Guardar Detalle
                    $detalle = new CompraDetalle();
                    $detalle->compra_id = $model->id;
                    $detalle->producto_id = $item['producto_id'];
                    $detalle->cantidad = $item['cantidad'];
                    $detalle->precio_costo = $item['costo'];
                    $detalle->total_linea = $item['cantidad'] * $item['costo'];
                    if (!$detalle->save()) {
                        throw new \Exception("Error al guardar el detalle de compra: " . implode(', ', $detalle->getErrorSummary(true)));
                    }

                    // 2. Crear/Actualizar Lote (Fase 4 - Stock)
                    if (empty($item['lote_codigo']) || empty($item['fecha_vencimiento'])) {
                        throw new \Exception("Debe ingresar el código de lote y la fecha de vencimiento para todos los productos.");
                    }

                    $lote = LoteProducto::findOne([
                        'producto_id' => $item['producto_id'],
                        'codigo_lote' => $item['lote_codigo']
                    ]);

                    if (!$lote) {
                        $lote = new LoteProducto();
                        $lote->producto_id = $item['producto_id'];
                        $lote->codigo_lote = $item['lote_codigo'];
                        $lote->fecha_vencimiento = $item['fecha_vencimiento'];
                        $lote->stock_actual = 0;
                    }
                    $lote->precio_compra = $item['costo']; // Guardar el costo específico de este lote
                    $lote->stock_actual += $item['cantidad'];
                    if (!$lote->save()) {
                        throw new \Exception("Error al guardar el lote de producto: " . implode(', ', $lote->getErrorSummary(true)));
                    }

                    // 3. Actualizar Producto (Precio de compra y Stock Total)
                    $producto = Producto::findOne($item['producto_id']);
                    if (!$producto) {
                        throw new \Exception("No se encontró el producto con ID {$item['producto_id']}.");
                    }
                    $producto->precio_compra = $item['costo']; // Actualización de costo según Plan
                    if (!$producto->actualizarStockTotal()) {
                        throw new \Exception("Error al actualizar el stock total del producto {$producto->nombre}.");
                    }

                    // 4. Kardex
                    $mov = new MovimientoInventario();
                    $mov->producto_id = $producto->id;
                    $mov->lote_id = $lote->id;
                    $mov->usuario_id = Yii::$app->user->id;
                    $mov->tipo = 'ENTRADA';
                    $mov->motivo = 'COMPRA';
                    $mov->cantidad = $item['cantidad'];
                    $mov->referencia_id = $model->id;
                    if (!$mov->save()) {
                        throw new \Exception("Error al guardar el movimiento de inventario: " . implode(', ', $mov->getErrorSummary(true)));
                    }
                }

                $transaction->commit();
                Yii::$app->session->setFlash('success', 'Compra registrada y stock actualizado correctamente.');
                return $this->redirect(['index']);
            } catch (\Exception $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Error al procesar la compra: ' . $e->getMessage());
            }
        }

        return $this->render('create', [
            'model' => $model,
            'proveedores' => $proveedores,
        ]);
    }

    public function actionView($id)
    {
        $model = $this->findModel($id);
        $detalles = CompraDetalle::find()->where(['compra_id' => $id])->all();

        return $this->render('view', [
            'model' => $model,
            'detalles' => $detalles,
        ]);
    }

    public function actionGenerarPdf($id)
    {
        $model = $this->findModel($id);
        $detalles = CompraDetalle::find()->where(['compra_id' => $id])->all();

        $html = $this->renderPartial('pdf_compra', [
            'model' => $model,
            'detalles' => $detalles
        ]);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'tempDir' => Yii::getAlias('@runtime/mpdf'),
        ]);

        $mpdf->SetTitle('Factura de Compra #' . $model->numero_documento);
        
        // El pie de página ya se define y maqueta de forma responsiva y limpia en la vista HTML (pdf_compra.php)
        // $mpdf->SetFooter('Factura registrada por: ' . Html::encode($nombreGenerador) . ' | Fecha: {DATE j/m/Y H:i} | Página {PAGENO}');
        
        $mpdf->WriteHTML($html);
        
        $content = $mpdf->Output('', 'S');
        return Yii::$app->response->sendContentAsFile($content, 'Compra_' . $model->numero_documento . '.pdf', [
            'mimeType' => 'application/pdf',
            'inline' => false
        ]);
    }

    protected function findModel($id)
    {
        if (($model = Compra::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('La factura de compra no existe.');
    }

    public function actionBuscarProducto($q)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        return Producto::find()
            ->alias('p')
            ->select(['p.id', 'p.nombre', 'm.nombre as marca_nombre', 'p.precio_compra as costo', 'p.codigo_barras', 'p.codigo_interno'])
            ->leftJoin('marca m', 'p.marca_id = m.id')
            ->where(['p.activo' => 1])
            ->andWhere(['or',
                ['like', 'p.nombre', $q],
                ['like', 'p.codigo_barras', $q],
                ['like', 'p.codigo_interno', $q]
            ])
            ->limit(15)
            ->asArray()
            ->all();
    }
}
