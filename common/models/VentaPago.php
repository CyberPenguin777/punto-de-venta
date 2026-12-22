<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "venta_pago".
 *
 * @property int $id
 * @property int $venta_id
 * @property string $metodo
 * @property float $monto
 * @property string $fecha
 *
 * @property Venta $venta
 */
class VentaPago extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'venta_pago';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['venta_id', 'metodo', 'monto'], 'required'],
            [['venta_id'], 'integer'],
            [['monto'], 'number'],
            [['fecha'], 'safe'],
            [['metodo'], 'string'],
            [['venta_id'], 'exist', 'skipOnError' => true, 'targetClass' => Venta::class, 'targetAttribute' => ['venta_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'venta_id' => 'Venta ID',
            'metodo' => 'Metodo',
            'monto' => 'Monto',
            'fecha' => 'Fecha',
        ];
    }

    /**
     * Gets query for [[Venta]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVenta()
    {
        return $this->hasOne(Venta::class, ['id' => 'venta_id']);
    }
}
