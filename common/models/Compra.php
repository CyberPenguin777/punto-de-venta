<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "compra".
 *
 * @property int $id
 * @property int $usuario_id
 * @property int $proveedor_id
 * @property string|null $tipo_documento
 * @property string|null $numero_documento
 * @property float $total
 * @property string|null $fecha_emision
 * @property string|null $fecha_recepcion
 * @property string|null $estado
 *
 * @property CompraDetalle[] $compraDetalles
 * @property Proveedor $proveedor
 * @property Usuario $usuario
 */
class Compra extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'compra';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['usuario_id', 'proveedor_id', 'total'], 'required'],
            [['usuario_id', 'proveedor_id'], 'integer'],
            [['total'], 'number'],
            [['fecha_emision', 'fecha_recepcion'], 'safe'],
            [['estado'], 'string'],
            [['tipo_documento', 'numero_documento'], 'string', 'max' => 50],
            [['proveedor_id'], 'exist', 'skipOnError' => true, 'targetClass' => Proveedor::class, 'targetAttribute' => ['proveedor_id' => 'id']],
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
            'usuario_id' => 'Comprador',
            'proveedor_id' => 'Proveedor',
            'tipo_documento' => 'Tipo Documento',
            'numero_documento' => 'N° Documento',
            'total' => 'Total',
            'fecha_emision' => 'Fecha Emisión',
            'fecha_recepcion' => 'Fecha Recepción',
            'estado' => 'Estado',
        ];
    }

    /**
     * Gets query for [[CompraDetalles]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompraDetalles()
    {
        return $this->hasMany(CompraDetalle::class, ['compra_id' => 'id']);
    }

    /**
     * Gets query for [[Proveedor]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProveedor()
    {
        return $this->hasOne(Proveedor::class, ['id' => 'proveedor_id']);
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
}
