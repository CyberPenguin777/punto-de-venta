<?php

namespace common\services;

use Yii;
use common\models\Producto;
use common\models\LoteProducto;
use common\models\MovimientoInventario;
use yii\db\Exception;

/**
 * Servicio para la gestión de inventarios y trazabilidad de lotes.
 */
class InventarioService
{
    /**
     * Registra el ingreso de mercancía a un lote específico.
     * 
     * @param int $productoId
     * @param float $cantidad
     * @param array $loteData ['codigo_lote' => string, 'fecha_vencimiento' => string (YYYY-MM-DD), 'precio_compra' => float]
     * @param int $usuarioId
     * @param array $referenciaData ['tipo_documento' => string, 'referencia_id' => int, 'motivo' => string]
     * @return array Respuesta estándar
     */
    public static function registrarIngreso($productoId, $cantidad, $loteData, $usuarioId, $referenciaData = [])
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $producto = Producto::findOne($productoId);
            if (!$producto) {
                throw new \Exception("Producto no encontrado.");
            }

            // 1. Gestionar el Lote (Selección con Bloqueo si ya existe)
            $loteQuery = LoteProducto::find()
                ->where(['producto_id' => $productoId, 'codigo_lote' => $loteData['codigo_lote']])
                ->limit(1);
            
            $sql = $loteQuery->createCommand()->getRawSql();
            $suffix = (Yii::$app->db->driverName === 'sqlite') ? '' : ' FOR UPDATE';
            $lote = LoteProducto::findBySql($sql . $suffix)->one();

            if (!$lote) {
                $lote = new LoteProducto();
                $lote->producto_id = $productoId;
                $lote->codigo_lote = $loteData['codigo_lote'];
                $lote->fecha_vencimiento = $loteData['fecha_vencimiento'];
                $lote->precio_compra = $loteData['precio_compra'] ?? 0;
                $lote->stock_actual = 0;
                $lote->estado = 'ACTIVO';
            }

            $stockAnterior = $lote->stock_actual;
            $lote->stock_actual += $cantidad;

            if (!$lote->save()) {
                throw new \Exception("Error al actualizar el lote: " . implode(', ', $lote->getErrorSummary(true)));
            }

            // 2. Actualizar Stock Total del Producto
            $producto->stock_total += $cantidad;
            if (!$producto->save()) {
                throw new \Exception("Error al actualizar stock total del producto.");
            }

            // 3. Registrar en Kardex (MovimientoInventario)
            $movimiento = new MovimientoInventario();
            $movimiento->producto_id = $productoId;
            $movimiento->lote_id = $lote->id;
            $movimiento->usuario_id = $usuarioId;
            $movimiento->tipo = 'ENTRADA';
            $movimiento->motivo = $referenciaData['motivo'] ?? 'COMPRA';
            $movimiento->cantidad = $cantidad;
            $movimiento->stock_anterior = $stockAnterior;
            $movimiento->stock_nuevo = $lote->stock_actual;
            $movimiento->fecha = date('Y-m-d H:i:s');
            $movimiento->tipo_documento = $referenciaData['tipo_documento'] ?? null;
            $movimiento->referencia_id = $referenciaData['referencia_id'] ?? null;

            if (!$movimiento->save()) {
                throw new \Exception("Error al registrar movimiento en Kardex.");
            }

            $transaction->commit();
            return [
                'success' => true,
                'message' => 'Ingreso registrado correctamente.',
                'data' => ['lote_id' => $lote->id, 'nuevo_stock' => $lote->stock_actual]
            ];

        } catch (\Exception $e) {
            $transaction->rollBack();
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }

    /**
     * Descuenta stock de uno o varios lotes siguiendo la lógica FEFO.
     * 
     * @param int $productoId
     * @param float $cantidadSolicitada
     * @param int $usuarioId
     * @param array $referenciaData ['tipo_documento' => string, 'referencia_id' => int, 'motivo' => string]
     * @return array Respuesta estándar
     */
    public static function descontarStock($productoId, $cantidadSolicitada, $usuarioId, $referenciaData = [])
    {
        if ($cantidadSolicitada <= 0) {
            return ['success' => false, 'message' => 'La cantidad debe ser mayor a cero.', 'data' => []];
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $productoQuery = Producto::find()->where(['id' => $productoId]);
            $sqlProd = $productoQuery->createCommand()->getRawSql();
            $suffix = (Yii::$app->db->driverName === 'sqlite') ? '' : ' FOR UPDATE';
            $producto = Producto::findBySql($sqlProd . $suffix)->one();
            if (!$producto) {
                throw new \Exception("Producto no encontrado.");
            }

            if ($producto->stock_total < $cantidadSolicitada) {
                throw new \Exception("Stock insuficiente para el producto: " . $producto->nombre);
            }

            // 1. Obtener lotes aptos siguiendo FEFO (Selección con Bloqueo)
            $lotesQuery = LoteProducto::find()
                ->where(['producto_id' => $productoId, 'estado' => 'ACTIVO'])
                ->andWhere(['>', 'stock_actual', 0])
                ->andWhere(['>', 'fecha_vencimiento', date('Y-m-d')])
                ->orderBy(['fecha_vencimiento' => SORT_ASC]);
            
            $sql = $lotesQuery->createCommand()->getRawSql();
            $suffix = (Yii::$app->db->driverName === 'sqlite') ? '' : ' FOR UPDATE';
            $lotes = LoteProducto::findBySql($sql . $suffix)->all();

            $pendienteDescontar = $cantidadSolicitada;
            $descuentosRealizados = [];

            foreach ($lotes as $lote) {
                if ($pendienteDescontar <= 0) break;

                $cantidadADescontar = min($lote->stock_actual, $pendienteDescontar);
                $stockAnterior = $lote->stock_actual;
                
                $lote->stock_actual -= $cantidadADescontar;
                if (!$lote->save()) {
                    throw new \Exception("Error al actualizar stock del lote.");
                }

                // 2. Registrar en Kardex por cada lote afectado
                $movimiento = new MovimientoInventario();
                $movimiento->producto_id = $productoId;
                $movimiento->lote_id = $lote->id;
                $movimiento->usuario_id = $usuarioId;
                $movimiento->tipo = 'SALIDA';
                $movimiento->motivo = $referenciaData['motivo'] ?? 'VENTA';
                $movimiento->cantidad = $cantidadADescontar;
                $movimiento->stock_anterior = $stockAnterior;
                $movimiento->stock_nuevo = $lote->stock_actual;
                $movimiento->fecha = date('Y-m-d H:i:s');
                $movimiento->tipo_documento = $referenciaData['tipo_documento'] ?? null;
                $movimiento->referencia_id = $referenciaData['referencia_id'] ?? null;

                if (!$movimiento->save()) {
                    throw new \Exception("Error al registrar movimiento de salida.");
                }

                $descuentosRealizados[] = [
                    'lote_id' => $lote->id, 
                    'codigo_lote' => $lote->codigo_lote, 
                    'cantidad_descontada' => $cantidadADescontar
                ];
                $pendienteDescontar -= $cantidadADescontar;
            }

            if ($pendienteDescontar > 0) {
                throw new \Exception("No se pudo completar el descuento (Lotes vencidos o bloqueados).");
            }

            // 3. Actualizar Stock Total del Producto
            $producto->stock_total -= $cantidadSolicitada;
            if (!$producto->save()) {
                throw new \Exception("Error al sincronizar stock total del producto.");
            }

            $transaction->commit();
            return [
                'success' => true,
                'message' => 'Stock descontado correctamente.',
                'data' => [
                    'lotes_afectados' => $descuentosRealizados, 
                    'stock_total_restante' => $producto->stock_total
                ]
            ];

        } catch (\Exception $e) {
            $transaction->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => []
            ];
        }
    }
}
