<?php

use yii\db\Migration;

/**
 * Crea la tabla conteo_fisico_sesion (encabezado por toma) y
 * conteo_fisico_detalle (renglones: qué se contó, stock previo, diferencia).
 * SQLite no soporta addForeignKey, así que las relaciones se gestionan en la app.
 */
class m260518_063814_create_conteo_fisico_table extends Migration
{
    public function safeUp()
    {
        // Tabla de sesiones/encabezados de toma física
        $this->createTable('conteo_fisico_sesion', [
            'id'          => $this->primaryKey(),
            'fecha'       => $this->dateTime()->notNull(),
            'usuario_id'  => $this->integer()->notNull(),
            'total_items' => $this->integer()->defaultValue(0),
            'observacion' => $this->string(255)->null(),
        ]);

        // Tabla de detalles por producto de cada sesión
        $this->createTable('conteo_fisico_detalle', [
            'id'            => $this->primaryKey(),
            'sesion_id'     => $this->integer()->notNull(),
            'producto_id'   => $this->integer()->notNull(),
            'nombre'        => $this->string(255)->notNull(),
            'codigo_barras' => $this->string(100)->null(),
            'stock_sistema' => $this->decimal(10, 2)->notNull()->defaultValue(0),
            'conteo_real'   => $this->decimal(10, 2)->notNull()->defaultValue(0),
            'diferencia'    => $this->decimal(10, 2)->notNull()->defaultValue(0),
        ]);
    }

    public function safsDown()
    {
        $this->dropTable('conteo_fisico_detalle');
        $this->dropTable('conteo_fisico_sesion');
    }
}
