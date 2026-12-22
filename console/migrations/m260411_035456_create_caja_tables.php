<?php

use yii\db\Migration;

/**
 * Handles the creation of tables `sesion_caja` and `caja_movimiento`.
 */
class m260411_035456_create_caja_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->execute('SET FOREIGN_KEY_CHECKS = 0');
        $this->execute('DROP TABLE IF EXISTS {{%caja_movimiento}}, {{%sesion_caja}}');
        try { $this->dropColumn('{{%venta}}', 'sesion_caja_id'); } catch (\Exception $e) {}
        $this->execute('SET FOREIGN_KEY_CHECKS = 1');

        // 1. Tabla Sesión de Caja
        $this->createTable('{{%sesion_caja}}', [
            'id' => $this->primaryKey(),
            'usuario_id' => $this->integer()->notNull(),
            'fecha_apertura' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'fecha_cierre' => $this->dateTime()->null(),
            'monto_apertura' => $this->decimal(12, 2)->notNull(),
            'monto_esperado_efectivo' => $this->decimal(12, 2)->defaultValue(0),
            'monto_real_efectivo' => $this->decimal(12, 2)->null(),
            'monto_ventas_tarjeta' => $this->decimal(12, 2)->defaultValue(0),
            'monto_ventas_transferencia' => $this->decimal(12, 2)->defaultValue(0),
            'diferencia' => $this->decimal(12, 2)->null(),
            'estado' => "ENUM('ABIERTA', 'CERRADA') DEFAULT 'ABIERTA'",
            'observaciones' => $this->text(),
        ]);

        // 2. Tabla Movimientos Manuales (Gastos e Ingresos Extra)
        $this->createTable('{{%caja_movimiento}}', [
            'id' => $this->primaryKey(),
            'sesion_caja_id' => $this->integer()->notNull(),
            'tipo' => "ENUM('INGRESO', 'EGRESO') NOT NULL",
            'monto' => $this->decimal(12, 2)->notNull(),
            'motivo' => $this->string(255)->notNull(),
            'fecha' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ]);

        // 3. Vincular Ventas a Sesión de Caja
        $this->addColumn('{{%venta}}', 'sesion_caja_id', $this->integer()->null()->after('usuario_id'));

        // Foreign Keys
        $this->addForeignKey('fk-sesion_caja-user', '{{%sesion_caja}}', 'usuario_id', '{{%user}}', 'id');
        $this->addForeignKey('fk-caja_movimiento-sesion', '{{%caja_movimiento}}', 'sesion_caja_id', '{{%sesion_caja}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-venta-sesion', '{{%venta}}', 'sesion_caja_id', '{{%sesion_caja}}', 'id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-venta-sesion', '{{%venta}}');
        $this->dropColumn('{{%venta}}', 'sesion_caja_id');
        $this->dropTable('{{%caja_movimiento}}');
        $this->dropTable('{{%sesion_caja}}');
    }
}
