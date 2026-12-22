<?php

use yii\db\Migration;

/**
 * Handles the creation of table `venta` and `venta_detalle`.
 */
class m260411_034129_create_venta_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->execute('SET FOREIGN_KEY_CHECKS = 0');
        $this->execute('DROP TABLE IF EXISTS {{%venta_detalle}}, {{%venta}}');
        $this->execute('SET FOREIGN_KEY_CHECKS = 1');

        // 1. Tabla Venta
        $this->createTable('{{%venta}}', [
            'id' => $this->primaryKey(),
            'numero_ticket' => $this->string(20)->unique()->notNull(),
            'fecha' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'subtotal' => $this->decimal(12, 2)->notNull(),
            'impuestos' => $this->decimal(12, 2)->notNull(),
            'total' => $this->decimal(12, 2)->notNull(),
            'monto_pagado' => $this->decimal(12, 2)->notNull(),
            'cambio' => $this->decimal(12, 2)->defaultValue(0),
            'metodo_pago' => "ENUM('EFECTIVO', 'TARJETA', 'TRANSFERENCIA', 'OTRO') DEFAULT 'EFECTIVO'",
            'estado' => "ENUM('COMPLETADA', 'ANULADA') DEFAULT 'COMPLETADA'",
            'usuario_id' => $this->integer()->notNull(),
            'cliente_id' => $this->integer()->null(),
        ]);

        // 2. Tabla VentaDetalle
        $this->createTable('{{%venta_detalle}}', [
            'id' => $this->primaryKey(),
            'venta_id' => $this->integer()->notNull(),
            'producto_id' => $this->integer()->notNull(),
            'lote_id' => $this->integer()->notNull(), // Asignado por InventarioService
            'cantidad' => $this->decimal(12, 2)->notNull(),
            'precio_unitario' => $this->decimal(12, 2)->notNull(),
            'impuesto_porcentaje' => $this->decimal(5, 2)->notNull(),
            'subtotal' => $this->decimal(12, 2)->notNull(),
        ]);

        // Foreign Keys
        $this->addForeignKey('fk-venta-usuario', '{{%venta}}', 'usuario_id', '{{%user}}', 'id');
        $this->addForeignKey('fk-venta_detalle-venta', '{{%venta_detalle}}', 'venta_id', '{{%venta}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-venta_detalle-producto', '{{%venta_detalle}}', 'producto_id', '{{%producto}}', 'id');
        $this->addForeignKey('fk-venta_detalle-lote', '{{%venta_detalle}}', 'lote_id', '{{%lote_producto}}', 'id');
        
        // Índices
        $this->createIndex('idx-venta-fecha', '{{%venta}}', 'fecha');
        $this->createIndex('idx-venta-numero', '{{%venta}}', 'numero_ticket');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%venta_detalle}}');
        $this->dropTable('{{%venta}}');
    }
}
