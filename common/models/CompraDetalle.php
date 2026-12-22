<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "compra_detalle".
 *
 * @property int $id
 * @property int $compra_id
 * @property int $producto_id
 * @property float $cantidad
 * @property float $precio_costo
 * @property float $total_linea
 *
 * @property Compra $compra
 * @property Producto $producto
 */
class CompraDetalle extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'compra_detalle';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['compra_id', 'producto_id', 'cantidad', 'precio_costo', 'total_linea'], 'required'],
            [['compra_id', 'producto_id'], 'integer'],
            [['cantidad', 'precio_costo', 'total_linea'], 'number'],
            [['compra_id'], 'exist', 'skipOnError' => true, 'targetClass' => Compra::class, 'targetAttribute' => ['compra_id' => 'id']],
            [['producto_id'], 'exist', 'skipOnError' => true, 'targetClass' => Producto::class, 'targetAttribute' => ['producto_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'compra_id' => 'Compra ID',
            'producto_id' => 'Producto',
            'cantidad' => 'Cantidad',
            'precio_costo' => 'Costo Unitario',
            'total_linea' => 'Subtotal',
        ];
    }

    /**
     * Gets query for [[Compra]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompra()
    {
        return $this->hasOne(Compra::class, ['id' => 'compra_id']);
    }

    /**
     * Gets query for [[Producto]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProducto()
    {
        return $this->hasOne(Producto::class, ['id' => 'producto_id']);
    }

    public function __get($name)
    {
        $value = parent::__get($name);
        if ($name === 'producto' && $value === null) {
            return new Producto([
                'nombre' => '[Producto Eliminado]',
                'codigo_barras' => '',
            ]);
        }
        return $value;
    }
}
