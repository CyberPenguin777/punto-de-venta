<?php

use yii\db\Migration;

class m260414_131855_add_activo_to_proveedor_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%proveedor}}', 'activo', $this->boolean()->defaultValue(1)->after('estado'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%proveedor}}', 'activo');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260414_131855_add_activo_to_proveedor_table cannot be reverted.\n";

        return false;
    }
    */
}
