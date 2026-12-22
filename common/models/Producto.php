<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "producto".
 *
 * @property int $id
 * @property int $categoria_id
 * @property int $unidad_id
 * @property int $marca_id
 * @property int $impuesto_id
 * @property string|null $codigo_interno
 * @property string|null $codigo_barras
 * @property string $nombre
 * @property string|null $nombre_generico
 * @property string|null $descripcion
 * @property float|null $stock_minimo
 * @property float|null $stock_total
 * @property float $precio_compra
 * @property float $precio_venta
 * @property int|null $requiere_receta
 * @property string|null $imagen_url
 * @property int|null $activo
 * @property int|null $consumo_interno
 * @property int|null $es_servicio

 *
 * @property Categoria $categoria
 * @property CompraDetalle[] $compraDetalles
 * @property Impuesto $impuesto
 * @property LoteProducto[] $loteProductos
 * @property Marca $marca
 * @property MovimientoInventario[] $movimientoInventarios
 * @property UnidadMedida $unidad
 * @property VentaDetalle[] $ventaDetalles
 */
class Producto extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'producto';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['codigo_interno', 'codigo_barras', 'nombre_generico', 'descripcion', 'imagen_url'], 'default', 'value' => null],
            [['stock_total'], 'default', 'value' => 0.00],
            [['requiere_receta', 'consumo_interno', 'es_servicio'], 'default', 'value' => 0],
            [['activo'], 'default', 'value' => 1],
            [['categoria_id', 'unidad_id', 'marca_id', 'impuesto_id', 'nombre', 'precio_compra'], 'required'],
            [['precio_venta'], 'required', 'when' => function($model) {
                return !$model->consumo_interno;
            }, 'whenClient' => "function (attribute, value) {
                return !$('#producto-consumo_interno').is(':checked');
            }"],

            [['codigo_interno'], 'required', 'when' => function($model) {
                return empty($model->codigo_barras);
            }, 'whenClient' => "function (attribute, value) {
                return $('#producto-codigo_barras').val() == '';
            }", 'message' => 'Este campo es necesario si no ingresa un código de barras.'],
            [['codigo_barras', 'codigo_interno'], 'safe'],
            [['categoria_id', 'unidad_id', 'marca_id', 'impuesto_id', 'requiere_receta', 'activo', 'consumo_interno', 'es_servicio'], 'integer'],
            [['stock_minimo', 'stock_total'], 'number', 'min' => 0],
            [['codigo_interno'], 'string', 'max' => 50],
            [['codigo_barras'], 'string', 'max' => 100],
            [['nombre', 'nombre_generico', 'imagen_url'], 'string', 'max' => 255],
            [['imagen_url'], 'file', 'skipOnEmpty' => true, 'extensions' => ['png', 'jpg', 'jpeg', 'webp'], 'mimeTypes' => ['image/png', 'image/jpeg', 'image/webp'], 'checkExtensionByMimeType' => true, 'maxSize' => 2 * 1024 * 1024],
            [['codigo_interno'], 'unique'],
            [['codigo_barras'], 'unique'],
            [['categoria_id'], 'exist', 'skipOnError' => true, 'targetClass' => Categoria::class, 'targetAttribute' => ['categoria_id' => 'id']],
            [['impuesto_id'], 'exist', 'skipOnError' => true, 'targetClass' => Impuesto::class, 'targetAttribute' => ['impuesto_id' => 'id']],
            [['marca_id'], 'exist', 'skipOnError' => true, 'targetClass' => Marca::class, 'targetAttribute' => ['marca_id' => 'id']],
            [['unidad_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnidadMedida::class, 'targetAttribute' => ['unidad_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'categoria_id' => 'Categoria ID',
            'unidad_id' => 'Unidad ID',
            'marca_id' => 'Marca ID',
            'impuesto_id' => 'Impuesto ID',
            'codigo_interno' => 'Codigo Interno',
            'codigo_barras' => 'Codigo Barras',
            'nombre' => 'Nombre',
            'nombre_generico' => 'Nombre Generico',
            'descripcion' => 'Descripcion',
            'stock_minimo' => 'Stock Minimo',
            'stock_total' => 'Stock Total',
            'precio_compra' => 'Precio de compra',
            'precio_venta' => 'Precio de venta',
            'requiere_receta' => 'Requiere receta',
            'imagen_url' => 'Imagen',
            'activo' => 'Activo',
            'consumo_interno' => 'Consumo interno',
            'es_servicio' => 'Es servicio',

        ];
    }

    /**
     * Gets query for [[Categoria]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategoria()
    {
        return $this->hasOne(Categoria::class, ['id' => 'categoria_id']);
    }

    /**
     * Gets query for [[CompraDetalles]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompraDetalles()
    {
        return $this->hasMany(CompraDetalle::class, ['producto_id' => 'id']);
    }

    /**
     * Gets query for [[Impuesto]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getImpuesto()
    {
        return $this->hasOne(Impuesto::class, ['id' => 'impuesto_id']);
    }

    /**
     * Gets query for [[LoteProductos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLoteProductos()
    {
        return $this->hasMany(LoteProducto::class, ['producto_id' => 'id']);
    }

    /**
     * Gets query for [[Marca]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMarca()
    {
        return $this->hasOne(Marca::class, ['id' => 'marca_id']);
    }

    /**
     * Gets query for [[MovimientoInventarios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMovimientoInventarios()
    {
        return $this->hasMany(MovimientoInventario::class, ['producto_id' => 'id']);
    }

    /**
     * Gets query for [[Unidad]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUnidad()
    {
        return $this->hasOne(UnidadMedida::class, ['id' => 'unidad_id']);
    }

    /**
     * Gets query for [[VentaDetalles]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVentaDetalles()
    {
        return $this->hasMany(VentaDetalle::class, ['producto_id' => 'id']);
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($this->consumo_interno) {
                $this->precio_venta = 0;
            }
            return true;
        }
        return false;
    }

    /**
     * Actualiza el stock total consolidando todos los lotes.

     */
    public function actualizarStockTotal()
    {
        $total = $this->getLoteProductos()->sum('stock_actual') ?: 0;
        $this->stock_total = $total;
        return $this->save(false);
    }

}
