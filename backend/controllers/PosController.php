<?php

namespace backend\controllers;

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
                        'actions' => ['index', 'buscar-producto', 'pagar', 'imprimir', 'validar-descuento'],
                        'roles' => ['@'],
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
        // Evitar caché del navegador para seguridad
        Yii::$app->getResponse()->getHeaders()->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        Yii::$app->getResponse()->getHeaders()->set('Pragma', 'no-cache');
        Yii::$app->getResponse()->getHeaders()->set('Expires', '0');

        // Verificar sesión de caja antes de entrar al POS
        $employeeId = \common\models\Usuario::getLoggedId();
        
        if (!$employeeId) {
            return $this->redirect(['/site/login']);
        }

        $session = SesionCaja::find()
            ->where(['usuario_id' => $employeeId, 'estado' => SesionCaja::ESTADO_ABIERTA])
            ->one();
            
        if (!$session) {
            Yii::$app->session->setFlash('warning', 'Debe abrir su sesión de caja antes de realizar ventas.');
            return $this->redirect(['/caja/abrir']);
        }

        $servicios = Producto::find()
            ->with(['impuesto'])
            ->where(['activo' => 1, 'es_servicio' => 1])
            ->all();

        $this->layout = 'main';
        return $this->render('index', [
            'servicios' => $servicios
        ]);
    }

    /**
     * Busca productos por nombre o código de barras (AJAX con Eager Loading y Caché).
     */
    public function actionBuscarProducto($q)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        // Evitar caché de la respuesta AJAX
        Yii::$app->response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        Yii::$app->response->headers->set('Pragma', 'no-cache');
        Yii::$app->response->headers->set('Expires', '0');

        $q = trim($q);
        
        // Eager Loading: Añadir 'marca' para evitar consultas extra
        $productos = Producto::find()
            ->with(['loteProductos', 'unidad', 'impuesto', 'marca'])
            ->where(['activo' => 1])
            ->andWhere(['or', 
                ['like', 'nombre', $q],
                ['like', 'codigo_barras', $q],
                ['like', 'codigo_interno', $q]
            ])
            ->limit(15)
            ->all();

        $arr = [];
        $hoy = date('Y-m-d');
        
        foreach ($productos as $p) {
            // Calcular stock real y stock vencido
            $stockReal = 0;
            $stockVencido = 0;
            foreach ($p->loteProductos as $lote) {
                if ($lote->estado === 'ACTIVO') {
                    if ($lote->fecha_vencimiento > $hoy) {
                        $stockReal += (float)$lote->stock_actual;
                    } else {
                        $stockVencido += (float)$lote->stock_actual;
                    }
                }
            }

            $stockMax = (float)min($stockReal, $p->stock_total);
            
            $arr[] = [
                'id' => $p->id,
                'text' => $p->nombre . " ($" . number_format($p->precio_venta, 2) . ")",
                'nombre' => $p->nombre,
                'marca_nombre' => $p->marca->nombre ?? '',
                'codigo_barras' => $p->codigo_barras,
                'codigo_interno' => $p->codigo_interno,
                'precio' => (float)$p->precio_venta,
                'stock' => $stockMax,
                'stock_vencido' => $stockVencido,
                'unidad' => $p->unidad->abreviatura ?? 'unid',
                'impuesto_porcentaje' => (float)($p->impuesto->porcentaje ?? 0),
                'requiere_receta' => (int)$p->requiere_receta,
                'es_servicio' => (int)$p->es_servicio,
            ];
        }

        return $arr;
    }

    /**
     * Procesa la venta final (AJAX).
     */
    public function actionPagar()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $data = Yii::$app->request->post();

        if (empty($data['items'])) {
            return ['success' => false, 'message' => 'El carrito está vacío o no se recibió la información.'];
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $authUserId = \Yii::$app->user->id;

            // Validar que tenga caja abierta (Usando el ID de empleado para el arqueo)
            $session = SesionCaja::find()
                ->where(['usuario_id' => \common\models\Usuario::getLoggedId(), 'estado' => SesionCaja::ESTADO_ABIERTA])
                ->one();
            
            if (!$session) {
                throw new \Exception("No hay una sesión de caja abierta para este usuario.");
            }

            // 1. Crear la Venta Principal
            $venta = new Venta();
            $venta->numero_ticket = 'TK-' . date('is') . rand(100, 999);
            $venta->subtotal = (float)($data['subtotal'] ?? 0);
            $venta->impuestos = (float)($data['impuestos'] ?? 0);
            $venta->descuento = (float)($data['descuento'] ?? 0);
            $venta->descuento_autorizado_por = !empty($data['descuento_autorizado_por']) ? (string)$data['descuento_autorizado_por'] : null;
            $venta->total = (float)($data['total'] ?? 0);
            $venta->monto_pagado = (float)($data['monto_pagado'] ?? 0);
            $venta->cambio = (float)($data['cambio'] ?? 0);
            $venta->metodo_pago = strtoupper($data['metodo_pago'] ?? 'EFECTIVO');
            $venta->usuario_id = $authUserId;
            $venta->sesion_caja_id = $session->id;
            $venta->estado = Venta::ESTADO_COMPLETADA;
            
            if (!$venta->save()) {
                throw new \Exception("Error al registrar venta: " . implode(', ', $venta->getErrorSummary(true)));
            }

            // 2. Procesar pagos y calcular impacto en caja (Lógica simplificada y robusta)
            $totalTarjeta = 0;
            $totalTransferencia = 0;

            if (isset($data['pagos']) && is_array($data['pagos'])) {
                foreach ($data['pagos'] as $p) {
                    $vp = new \common\models\VentaPago();
                    $vp->venta_id = $venta->id;
                    $vp->metodo = strtoupper($p['metodo'] ?? 'EFECTIVO');
                    $vp->monto = (float)($p['monto'] ?? 0);
                    $vp->referencia = isset($p['referencia']) ? trim($p['referencia']) : null;
                    
                    if (!$vp->save()) {
                        throw new \Exception("Error al registrar pago: " . implode(', ', $vp->getFirstErrors()));
                    }

                    if ($vp->metodo === 'TARJETA') {
                        $totalTarjeta += $vp->monto;
                    } elseif ($vp->metodo === 'TRANSFERENCIA') {
                        $totalTransferencia += $vp->monto;
                    }
                }
            }

            // Actualizar montos de tarjeta/transferencia en la sesión
            if ($totalTarjeta > 0 || $totalTransferencia > 0) {
                $session->refresh();
                $session->monto_ventas_tarjeta = (float)$session->monto_ventas_tarjeta + $totalTarjeta;
                $session->monto_ventas_transferencia = (float)$session->monto_ventas_transferencia + $totalTransferencia;
                $session->save(false);
            }

            // Lógica Maestra: Lo que debe entrar a caja es el TOTAL de la venta 
            // menos lo que se pagó por medios electrónicos.
            $impactoEfectivoReal = (float)$venta->total - $totalTarjeta - $totalTransferencia;
            
            if ($impactoEfectivoReal > 0) {
                $session->refresh();
                $nuevoMontoEfectivo = (float)$session->monto_esperado_efectivo + $impactoEfectivoReal;
                $session->monto_esperado_efectivo = $nuevoMontoEfectivo;
                if (!$session->save(false)) {
                    throw new \Exception("No se pudo actualizar el efectivo esperado.");
                }
            }

            // 3. Procesar productos y descuento de stock
            foreach ($data['items'] as $item) {
                $pid = $item['producto_id'] ?? $item['id'] ?? null;
                $cant = (float)($item['cantidad'] ?? 0);
                
                if (!$pid) continue;

                // Si es un servicio, NO se descuenta stock
                $descuentoTotalItem = (float)($item['descuento'] ?? 0);

                if (!empty($item['es_servicio'])) {
                    $detalle = new VentaDetalle();
                    $detalle->venta_id = $venta->id;
                    $detalle->producto_id = $pid;
                    $detalle->lote_id = 0; // O un lote genérico si se prefiere
                    $detalle->cantidad = (float)($item['cantidad'] ?? 1);
                    $detalle->precio_unitario = (float)($item['precio'] ?? 0);
                    $detalle->impuesto_porcentaje = (float)($item['impuesto_porcentaje'] ?? 0);
                    $detalle->descuento = $descuentoTotalItem;
                    $detalle->subtotal = ($detalle->cantidad * $detalle->precio_unitario) - $detalle->descuento;
                    if (!$detalle->save()) {
                        throw new \Exception("Error en detalle de servicio: " . implode(', ', $detalle->getErrorSummary(true)));
                    }
                    continue;
                }

                // Para inventario, usamos el ID de la tabla 'usuario' (empleados)
                $employeeId = \common\models\Usuario::getLoggedId();

                $res = InventarioService::descontarStock($pid, $cant, $employeeId, [
                    'motivo' => 'VENTA',
                    'tipo_documento' => 'TICKET',
                    'referencia_id' => $venta->id
                ]);

                if (!$res['success']) {
                    throw new \Exception("Producto '{$item['nombre']}': " . $res['message']);
                }

                // Registrar detalles por cada lote que el servicio descontó
                foreach ($res['data']['lotes_afectados'] as $afectado) {
                    $detalle = new VentaDetalle();
                    $detalle->venta_id = $venta->id;
                    $detalle->producto_id = $pid;
                    $detalle->lote_id = $afectado['lote_id'];
                    $detalle->cantidad = (float)$afectado['cantidad_descontada'];
                    $detalle->precio_unitario = (float)($item['precio'] ?? 0);
                    $detalle->impuesto_porcentaje = (float)($item['impuesto_porcentaje'] ?? 0);
                    
                    // Distribuir el descuento de forma proporcional si hay múltiples lotes
                    if ($cant > 0) {
                        $proporcion = (float)$afectado['cantidad_descontada'] / $cant;
                        $detalle->descuento = round($descuentoTotalItem * $proporcion, 2);
                    } else {
                        $detalle->descuento = 0;
                    }
                    
                    $detalle->subtotal = ($detalle->cantidad * $detalle->precio_unitario) - $detalle->descuento;
                    if (!$detalle->save()) {
                        throw new \Exception("Error en detalle: " . implode(', ', $detalle->getErrorSummary(true)));
                    }
                }
            }

            $transaction->commit();
            return [
                'success' => true, 
                'message' => 'Venta finalizada con éxito.', 
                'venta_id' => $venta->id,
                'ticket' => $venta->numero_ticket
            ];

        } catch (\Throwable $e) {
            if (isset($transaction) && $transaction->isActive) {
                $transaction->rollBack();
            }
            return [
                'success' => false, 
                'message' => 'ERROR SISTEMA: ' . $e->getMessage() . ' (En: ' . basename($e->getFile()) . ':' . $e->getLine() . ')'
            ];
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

    /**
     * Valida credenciales de administrador para aplicar un descuento en el POS.
     */
    public function actionValidarDescuento()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $usernameAdmin = Yii::$app->request->post('username_admin');
        $passwordAdmin = Yii::$app->request->post('password_admin');

        if (empty($usernameAdmin) || empty($passwordAdmin)) {
            return ['success' => false, 'message' => 'Por favor, ingrese usuario y contraseña del administrador.'];
        }

        // Validar credenciales de administrador
        $admin = \common\models\Usuario::find()
            ->joinWith('rol')
            ->where(['username' => $usernameAdmin])
            ->andWhere(['LOWER(rol.nombre)' => 'administrador'])
            ->one();

        if (!$admin || !Yii::$app->security->validatePassword($passwordAdmin, $admin->password_hash)) {
            return ['success' => false, 'message' => 'Credenciales de administrador inválidas.'];
        }

        return [
            'success' => true,
            'message' => 'Descuento autorizado por el administrador ' . $usernameAdmin . '.',
            'admin_username' => $admin->username
        ];
    }
}
