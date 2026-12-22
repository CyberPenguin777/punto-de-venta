<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "movimiento_inventario".
 *
 * @property int $id
 * @property int $producto_id
 * @property int|null $lote_id
 * @property int $usuario_id
 * @property string $tipo
 * @property string $motivo
 * @property float $cantidad
 * @property string|null $tipo_documento
 * @property int|null $referencia_id
 * @property float $stock_anterior
 * @property float $stock_nuevo
 * @property string|null $fecha
 *
 * @property LoteProducto $lote
 * @property Producto $producto
 * @property Usuario $usuario
 */
class MovimientoInventario extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const TIPO_ENTRADA = 'ENTRADA';
    const TIPO_SALIDA = 'SALIDA';
    const MOTIVO_VENTA = 'VENTA';
    const MOTIVO_COMPRA = 'COMPRA';
    const MOTIVO_AJUSTE = 'AJUSTE';
    const MOTIVO_ALERTA_SANITARIA = 'ALERTA_SANITARIA';
    const MOTIVO_MERMA = 'MERMA';
    const MOTIVO_CONTEO_FISICO = 'CONTEO_FISICO';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'movimiento_inventario';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['lote_id', 'tipo_documento', 'referencia_id'], 'default', 'value' => null],
            [['stock_nuevo'], 'default', 'value' => 0.00],
            [['producto_id', 'usuario_id', 'tipo', 'motivo', 'cantidad'], 'required'],
            [['producto_id', 'lote_id', 'usuario_id', 'referencia_id'], 'integer'],
            [['tipo', 'motivo'], 'string'],
            [['cantidad', 'stock_anterior', 'stock_nuevo'], 'number'],
            [['fecha'], 'safe'],
            [['tipo_documento'], 'string', 'max' => 50],
            ['tipo', 'in', 'range' => array_keys(self::optsTipo())],
            ['motivo', 'in', 'range' => array_keys(self::optsMotivo())],
            [['lote_id'], 'exist', 'skipOnError' => true, 'targetClass' => LoteProducto::class, 'targetAttribute' => ['lote_id' => 'id']],
            [['producto_id'], 'exist', 'skipOnError' => true, 'targetClass' => Producto::class, 'targetAttribute' => ['producto_id' => 'id']],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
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
            'lote_id' => 'Lote ID',
            'usuario_id' => 'Usuario ID',
            'tipo' => 'Tipo',
            'motivo' => 'Motivo',
            'cantidad' => 'Cantidad',
            'tipo_documento' => 'Tipo Documento',
            'referencia_id' => 'Referencia ID',
            'stock_anterior' => 'Stock Anterior',
            'stock_nuevo' => 'Stock Nuevo',
            'fecha' => 'Fecha',
        ];
    }

    /**
     * Gets query for [[Lote]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLote()
    {
        return $this->hasOne(LoteProducto::class, ['id' => 'lote_id']);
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
     * Gets query for [[Usuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }


    /**
     * column tipo ENUM value labels
     * @return string[]
     */
    public static function optsTipo()
    {
        return [
            self::TIPO_ENTRADA => 'ENTRADA',
            self::TIPO_SALIDA => 'SALIDA',
        ];
    }

    /**
     * column motivo ENUM value labels
     * @return string[]
     */
    public static function optsMotivo()
    {
        return [
            self::MOTIVO_VENTA => 'VENTA',
            self::MOTIVO_COMPRA => 'COMPRA',
            self::MOTIVO_AJUSTE => 'AJUSTE',
            self::MOTIVO_ALERTA_SANITARIA => 'ALERTA_SANITARIA',
            self::MOTIVO_MERMA => 'MERMA',
            self::MOTIVO_CONTEO_FISICO => 'CONTEO_FISICO',
        ];
    }

    /**
     * @return string
     */
    public function displayTipo()
    {
        return self::optsTipo()[$this->tipo];
    }

    /**
     * @return bool
     */
    public function isTipoEntrada()
    {
        return $this->tipo === self::TIPO_ENTRADA;
    }

    public function setTipoToEntrada()
    {
        $this->tipo = self::TIPO_ENTRADA;
    }

    /**
     * @return bool
     */
    public function isTipoSalida()
    {
        return $this->tipo === self::TIPO_SALIDA;
    }

    public function setTipoToSalida()
    {
        $this->tipo = self::TIPO_SALIDA;
    }

    /**
     * @return string
     */
    public function displayMotivo()
    {
        return self::optsMotivo()[$this->motivo];
    }

    /**
     * @return bool
     */
    public function isMotivoVenta()
    {
        return $this->motivo === self::MOTIVO_VENTA;
    }

    public function setMotivoToVenta()
    {
        $this->motivo = self::MOTIVO_VENTA;
    }

    /**
     * @return bool
     */
    public function isMotivoCompra()
    {
        return $this->motivo === self::MOTIVO_COMPRA;
    }

    public function setMotivoToCompra()
    {
        $this->motivo = self::MOTIVO_COMPRA;
    }

    /**
     * @return bool
     */
    public function isMotivoAjuste()
    {
        return $this->motivo === self::MOTIVO_AJUSTE;
    }

    public function setMotivoToAjuste()
    {
        $this->motivo = self::MOTIVO_AJUSTE;
    }

    /**
     * @return bool
     */
    public function isMotivoAlertasanitaria()
    {
        return $this->motivo === self::MOTIVO_ALERTA_SANITARIA;
    }

    public function setMotivoToAlertasanitaria()
    {
        $this->motivo = self::MOTIVO_ALERTA_SANITARIA;
    }

    /**
     * @return bool
     */
    public function isMotivoMerma()
    {
        return $this->motivo === self::MOTIVO_MERMA;
    }

    public function setMotivoToMerma()
    {
        $this->motivo = self::MOTIVO_MERMA;
    }
}
