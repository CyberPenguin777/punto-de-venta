<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use common\models\Producto;
use common\models\Categoria;
use common\models\Marca;
use common\models\UnidadMedida;
use common\models\Impuesto;
use common\models\Usuario;
use common\models\Rol;
use common\models\LoteProducto;
use common\models\MovimientoInventario;
use common\services\InventarioService;

class TestInventoryController extends Controller
{
    public function actionRun()
    {
        echo "=== INICIANDO PRUEBA DE INVENTARIO SERVICE ===\n";

        // 1. Preparar datos base (Usuario y Catálogos)
        $rol = Rol::findOne(['nombre' => 'Admin']) ?: new Rol(['nombre' => 'Admin']);
        $rol->save();

        $usuario = Usuario::findOne(['username' => 'testuser']) ?: new Usuario([
            'username' => 'testuser',
            'nombres'  => 'Unit Tester',
            'rol_id'   => $rol->id,
            'password_hash' => '123',
        ]);
        if (!$usuario->save()) {
             echo "Error creando usuario: " . implode(', ', $usuario->getErrorSummary(true)) . "\n";
             return;
        }

        $cat = Categoria::findOne(['nombre' => 'General']) ?: new Categoria(['nombre' => 'General']);
        $cat->save();

        $mar = Marca::findOne(['nombre' => 'Genérico']) ?: new Marca(['nombre' => 'Genérico']);
        $mar->save();

        $uni = UnidadMedida::findOne(['nombre' => 'Caja']) ?: new UnidadMedida(['nombre' => 'Caja', 'abreviatura' => 'CJ']);
        $uni->save();

        $imp = Impuesto::findOne(['nombre' => 'IVA']) ?: new Impuesto(['nombre' => 'IVA', 'porcentaje' => 16]);
        $imp->save();

        // 2. Crear Producto de prueba
        $producto = Producto::findOne(['nombre' => 'Paracetamol 500mg']) ?: new Producto();
        $producto->attributes = [
            'categoria_id' => $cat->id,
            'marca_id' => $mar->id,
            'unidad_id' => $uni->id,
            'impuesto_id' => $imp->id,
            'nombre' => 'Paracetamol 500mg',
            'precio_compra' => 10,
            'precio_venta' => 25,
            'stock_minimo' => 10,
            'stock_total' => 0
        ];
        if (!$producto->save()) {
             echo "Error creando producto: " . implode(', ', $producto->getErrorSummary(true)) . "\n";
             return;
        }

        echo "PASO 1: Producto creado/verificado: {$producto->nombre}\n";

        // 3. Probar REGISTRAR INGRESO
        echo "PASO 2: Registrando ingreso de 100 unidades...\n";
        $resultadoIngreso = InventarioService::registrarIngreso(
            $producto->id, 
            100, 
            ['codigo_lote' => 'LOT-TEST-001', 'fecha_vencimiento' => '2027-01-01', 'precio_compra' => 8.50],
            $usuario->id,
            ['motivo' => 'COMPRA', 'tipo_documento' => 'FACTURA', 'referencia_id' => 999]
        );

        if ($resultadoIngreso['success']) {
            echo "SUCCESS: " . $resultadoIngreso['message'] . "\n";
        } else {
            echo "ERROR: " . $resultadoIngreso['message'] . "\n";
            return;
        }

        // 4. Probar DESCONTAR STOCK (Simular Venta)
        echo "PASO 3: Simulando venta de 15 unidades...\n";
        $resultadoSalida = InventarioService::descontarStock(
            $producto->id,
            15,
            $usuario->id,
            ['motivo' => 'VENTA', 'tipo_documento' => 'TICKET', 'referencia_id' => 100]
        );

        if ($resultadoSalida['success']) {
            echo "SUCCESS: " . $resultadoSalida['message'] . "\n";
        } else {
            echo "ERROR: " . $resultadoSalida['message'] . "\n";
            return;
        }

        // 5. VERIFICACIÓN FINAL
        $producto->refresh();
        $lote = LoteProducto::findOne(['codigo_lote' => 'LOT-TEST-001']);
        $movimientos = MovimientoInventario::find()->where(['producto_id' => $producto->id])->all();

        echo "\n=== RESULTADOS FINALES EN DB ===\n";
        echo "Stock Final en Producto (stock_total): " . $producto->stock_total . " (Esperado: 85)\n";
        echo "Stock Final en Lote (stock_actual): " . $lote->stock_actual . " (Esperado: 85)\n";
        echo "Cantidad de movimientos en Kardex: " . count($movimientos) . " (Esperado: 2)\n";
        
        foreach ($movimientos as $m) {
            echo " - Kardex: {$m->tipo} | Cant: {$m->cantidad} | Antes: {$m->stock_anterior} | Nuevo: {$m->stock_nuevo}\n";
        }

        echo "\n=== PRUEBA COMPLETADA EXITOSAMENTE ===\n";
    }
}
