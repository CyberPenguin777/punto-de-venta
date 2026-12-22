<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "lote_producto".
 *
 * @property int $id
 * @property int $producto_id
 * @property string $codigo_lote
 * @property string $fecha_vencimiento
 * @property float $precio_compra
 * @property float $stock_actual
 * @property string|null $estado
 *
 * @property MovimientoInventario[] $movimientoInventarios
 * @property Producto $producto
 * @property VentaDetalle[] $ventaDetalles
 */
class LoteProducto extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const ESTADO_ACTIVO = 'ACTIVO';
    const ESTADO_VENCIDO = 'VENCIDO';
    const ESTADO_BLOQUEADO = 'BLOQUEADO';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'lote_producto';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['stock_actual'], 'default', 'value' => 0.00],
            [['estado'], 'default', 'value' => 'ACTIVO'],
            [['producto_id', 'codigo_lote', 'fecha_vencimiento'], 'required'],
            [['producto_id'], 'integer'],
            [['fecha_vencimiento'], 'safe'],
            [['precio_compra', 'stock_actual'], 'number'],
            [['estado'], 'string'],
            [['codigo_lote'], 'string', 'max' => 50],
            ['estado', 'in', 'range' => array_keys(self::optsEstado())],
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
            'producto_id' => 'Producto ID',
            'codigo_lote' => 'Codigo Lote',
            'fecha_vencimiento' => 'Fecha Vencimiento',
            'precio_compra' => 'Precio de compra',
            'stock_actual' => 'Stock Actual',
            'estado' => 'Estado',
        ];
    }

    /**
     * Gets query for [[MovimientoInventarios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMovimientoInventarios()
    {
        return $this->hasMany(MovimientoInventario::class, ['lote_id' => 'id']);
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

    /**
     * Gets query for [[VentaDetalles]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVentaDetalles()
    {
        return $this->hasMany(VentaDetalle::class, ['lote_id' => 'id']);
    }


    /**
     * column estado ENUM value labels
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_ACTIVO => 'ACTIVO',
            self::ESTADO_VENCIDO => 'VENCIDO',
            self::ESTADO_BLOQUEADO => 'BLOQUEADO',
        ];
    }

    /**
     * @return string
     */
    public function displayEstado()
    {
        return self::optsEstado()[$this->estado];
    }

    /**
     * @return bool
     */
    public function isEstadoActivo()
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    public function setEstadoToActivo()
    {
        $this->estado = self::ESTADO_ACTIVO;
    }

    /**
     * @return bool
     */
    public function isEstadoVencido()
    {
        return $this->estado === self::ESTADO_VENCIDO;
    }

    public function setEstadoToVencido()
    {
        $this->estado = self::ESTADO_VENCIDO;
    }

    /**
     * @return bool
     */
    public function isEstadoBloqueado()
    {
        return $this->estado === self::ESTADO_BLOQUEADO;
    }

    public function setEstadoToBloqueado()
    {
        $this->estado = self::ESTADO_BLOQUEADO;
    }
}
