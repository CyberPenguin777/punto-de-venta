<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "venta_detalle".
 *
 * @property int $id
 * @property int $venta_id
 * @property int $producto_id
 * @property int $lote_id
 * @property float $cantidad
 * @property float $precio_unitario
 * @property float $impuesto_porcentaje
 * @property float $subtotal
 * @property float|null $descuento
 * @property int|null $created_at
 * @property int|null $updated_at
 */
class VentaDetalle extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'venta_detalle';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['created_at', 'updated_at'], 'default', 'value' => null],
            [['venta_id', 'producto_id', 'lote_id', 'cantidad', 'precio_unitario', 'impuesto_porcentaje', 'subtotal'], 'required'],
            [['venta_id', 'producto_id', 'lote_id', 'created_at', 'updated_at'], 'integer'],
            [['cantidad', 'precio_unitario', 'impuesto_porcentaje', 'subtotal', 'descuento'], 'number'],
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
            'producto_id' => 'Producto ID',
            'lote_id' => 'Lote ID',
            'cantidad' => 'Cantidad',
            'precio_unitario' => 'Precio Unitario',
            'impuesto_porcentaje' => 'Impuesto Porcentaje',
            'subtotal' => 'Subtotal',
            'descuento' => 'Descuento',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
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
