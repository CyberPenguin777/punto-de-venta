<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use common\models\Producto;
use common\models\Venta;
use common\models\VentaDetalle;
use common\models\SesionCaja;
use common\services\InventarioService;
use yii\filters\AccessControl;

class PosController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['index', 'buscar-producto', 'pagar', 'imprimir'],
                        'roles' => ['realizarVentas'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Muestra la interfaz principal del POS.
     */
    public function actionIndex()
    {
        // Validar que tenga caja abierta
        $session = SesionCaja::find()
            ->where(['usuario_id' => Yii::$app->user->id, 'estado' => 'ABIERTA'])
            ->one();
        
        if (!$session) {
            Yii::$app->session->setFlash('warning', 'Debe abrir caja antes de realizar ventas.');
            return $this->redirect(['/caja/abrir']);
        }

        $this->layout = 'main';
        return $this->render('index');
    }

    /**
     * Busca productos por nombre o código de barras (AJAX).
     */
    public function actionBuscarProducto($q)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $productos = Producto::find()
            ->where(['activo' => 1])
            ->andWhere(['or', 
                ['like', 'nombre', $q],
                ['=', 'codigo_barras', $q],
                ['=', 'codigo_interno', $q]
            ])
            ->limit(10)
            ->all();

        $results = [];
        foreach ($productos as $p) {
            // Calcular stock real disponible
            $stockReal = $p->getLoteProductos()
                ->where(['estado' => 'ACTIVO'])
                ->andWhere(['>', 'fecha_vencimiento', date('Y-m-d')])
                ->sum('stock_actual') ?: 0;

            if ($stockReal > 0) {
                $results[] = [
                    'id' => $p->id,
                    'text' => $p->nombre . " ($" . number_format($p->precio_venta, 2) . ")",
                    'nombre' => $p->nombre,
                    'precio' => (float)$p->precio_venta,
                    'stock' => (float)$stockReal,
                    'unidad' => $p->unidad->abreviatura ?? 'unid',
                    'impuesto_porcentaje' => (float)($p->impuesto->porcentaje ?? 0),
                ];
            }
        }

        return $results;
    }

    /**
     * Procesa la venta final (AJAX).
     */
    public function actionPagar()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $data = Yii::$app->request->post();

        if (empty($data['items'])) {
            return ['success' => false, 'message' => 'El carrito está vacío.'];
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Validar sesión de caja en el pago
            $session = SesionCaja::find()
                ->where(['usuario_id' => Yii::$app->user->id, 'estado' => 'ABIERTA'])
                ->one();
            
            if (!$session) {
                throw new \Exception("Su sesión de caja ha expirado o no está abierta.");
            }

            // 1. Crear Venta
            $venta = new Venta();
            $venta->numero_ticket = 'TK-' . time() . rand(10, 99);
            $venta->subtotal = (float)$data['subtotal'];
            $venta->impuestos = (float)$data['impuestos'];
            $venta->total = (float)$data['total'];
            $venta->monto_pagado = (float)$data['monto_pagado'];
            $venta->cambio = (float)$data['cambio'];
            $venta->metodo_pago = $data['metodo_pago'] ?? 'EFECTIVO';
            $venta->usuario_id = Yii::$app->user->id;
            $venta->sesion_caja_id = $session->id;
            
            if (!$venta->save()) {
                throw new \Exception("Error al guardar la venta: " . implode(', ', $venta->getErrorSummary(true)));
            }

            // 2. Actualizar Saldos de Caja
            if ($venta->metodo_pago === 'EFECTIVO') {
                $session->monto_esperado_efectivo += $venta->total;
            } elseif ($venta->metodo_pago === 'TARJETA') {
                $session->monto_ventas_tarjeta += $venta->total;
            } else {
                $session->monto_ventas_transferencia += $venta->total;
            }
            $session->save(false);

            // 3. Procesar Items y Descomentar Stock
            foreach ($data['items'] as $item) {
                $cantPedida = (float)$item['cantidad'];
                
                // Descontar usando el Servicio (maneja FEFO)
                $res = InventarioService::descontarStock(
                    $item['producto_id'],
                    $cantPedida,
                    Yii::$app->user->id,
                    [
                        'motivo' => 'VENTA POS',
                        'tipo_documento' => 'TICKET',
                        'referencia_id' => $venta->numero_ticket
                    ]
                );

                if (!$res['success']) {
                    throw new \Exception("Error en producto '{$item['nombre']}': " . $res['message']);
                }

                // Registrar detalles por cada lote afectado
                foreach ($res['data']['lotes_afectados'] as $afectado) {
                    $detalle = new VentaDetalle();
                    $detalle->venta_id = $venta->id;
                    $detalle->producto_id = $item['producto_id'];
                    $detalle->lote_id = $afectado['lote_id'];
                    $detalle->cantidad = (float)$afectado['cantidad_descontada'];
                    $detalle->precio_unitario = (float)$item['precio'];
                    $detalle->impuesto_porcentaje = (float)$item['impuesto_porcentaje'];
                    $detalle->subtotal = $detalle->cantidad * $detalle->precio_unitario;
                    
                    if (!$detalle->save()) {
                        throw new \Exception("Error al registrar detalle: " . implode(', ', $detalle->getErrorSummary(true)));
                    }
                }
            }

            $transaction->commit();
            return [
                'success' => true, 
                'message' => 'Venta completada con éxito.', 
                'venta_id' => $venta->id,
                'ticket' => $venta->numero_ticket
            ];

        } catch (\Exception $e) {
            $transaction->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Renderiza el ticket para impresión.
     */
    public function actionImprimir($id)
    {
        $this->layout = false; // Sin layout de Yii
        $venta = Venta::findOne($id);
        if (!$venta) {
            throw new \yii\web\NotFoundHttpException("Venta no encontrada.");
        }

        return $this->render('ticket', [
            'model' => $venta
        ]);
    }
}
