<?php

use yii\db\Migration;

/**
 * Clase para actualizar las tablas de inventario con campos de auditoría y robustez.
 */
class m260411_032600_update_inventory_tables extends Migration
{
    public function safeUp()
    {
        // 1. Actualizar tabla 'producto'
        $this->addColumn('{{%producto}}', 'stock_total', $this->decimal(10, 2)->defaultValue(0)->after('stock_minimo'));

        // 2. Actualizar tabla 'lote_producto'
        $this->addColumn('{{%lote_producto}}', 'precio_compra', $this->decimal(10, 2)->notNull()->defaultValue(0)->after('fecha_vencimiento'));
        $this->execute("ALTER TABLE `lote_producto` ADD `estado` ENUM('ACTIVO', 'VENCIDO', 'BLOQUEADO') DEFAULT 'ACTIVO' AFTER `stock_actual` ");

        // 3. Actualizar tabla 'movimiento_inventario'
        $this->addColumn('{{%movimiento_inventario}}', 'tipo_documento', $this->string(50)->after('cantidad'));
        $this->addColumn('{{%movimiento_inventario}}', 'stock_anterior', $this->decimal(10, 2)->notNull()->defaultValue(0)->after('referencia_id'));
        $this->addColumn('{{%movimiento_inventario}}', 'stock_nuevo', $this->decimal(10, 2)->notNull()->defaultValue(0)->after('stock_anterior'));

        // Índices para mejorar rendimiento de consultas FEFO y Auditoría
        $this->createIndex('idx-lote-fefo', '{{%lote_producto}}', ['estado', 'stock_actual', 'fecha_vencimiento']);
        $this->createIndex('idx-mov-ref', '{{%movimiento_inventario}}', ['tipo_documento', 'referencia_id']);
    }

    public function safeDown()
    {
        // Reversión de cambios en orden inverso
        $this->dropIndex('idx-mov-ref', '{{%movimiento_inventario}}');
        $this->dropIndex('idx-lote-fefo', '{{%lote_producto}}');

        $this->dropColumn('{{%movimiento_inventario}}', 'stock_nuevo');
        $this->dropColumn('{{%movimiento_inventario}}', 'stock_anterior');
        $this->dropColumn('{{%movimiento_inventario}}', 'tipo_documento');

        $this->dropColumn('{{%lote_producto}}', 'estado');
        $this->dropColumn('{{%lote_producto}}', 'precio_compra');

        $this->dropColumn('{{%producto}}', 'stock_total');
    }
}
