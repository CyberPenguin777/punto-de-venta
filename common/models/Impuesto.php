<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "impuesto".
 *
 * @property int $id
 * @property string $nombre
 * @property float $porcentaje
 *
 * @property Producto[] $productos
 */
class Impuesto extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'impuesto';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre', 'porcentaje'], 'required'],
            [['porcentaje'], 'number'],
            [['nombre'], 'string', 'max' => 50],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nombre' => 'Nombre',
            'porcentaje' => 'Porcentaje',
        ];
    }

    /**
     * Gets query for [[Productos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProductos()
    {
        return $this->hasMany(Producto::class, ['impuesto_id' => 'id']);
    }

}
