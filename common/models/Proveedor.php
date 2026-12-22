<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "proveedor".
 *
 * @property int $id
 * @property string $rfc
 * @property string $nombre_comercial
 * @property string|null $nombre_contacto
 * @property string|null $telefono
 * @property string|null $email
 * @property string|null $direccion
 * @property int|null $dias_credito
 * @property string|null $comentarios
 * @property string|null $calle
 * @property string|null $num_ext
 * @property string|null $num_int
 * @property string|null $colonia
 * @property string|null $cp
 * @property string|null $ciudad
 * @property string|null $estado
 * @property int $activo
 *
 * @property Compra[] $compras
 */
class Proveedor extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'proveedor';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre_comercial'], 'required'],
            [['rfc'], 'string', 'max' => 20],
            [['nombre_comercial', 'nombre_contacto', 'email', 'calle', 'num_ext', 'num_int', 'colonia', 'ciudad', 'estado'], 'string', 'max' => 100],
            [['telefono'], 'string', 'max' => 50],
            [['direccion'], 'string', 'max' => 255],
            [['cp'], 'string', 'max' => 10],
            [['dias_credito'], 'integer'],
            [['comentarios'], 'string'],
            [['rfc'], 'unique', 'when' => function($model) {
                return $model->rfc !== 'XAXX010101000';
            }, 'message' => 'Este RFC ya está registrado para otro proveedor.'],
            [['email'], 'email'],
            [['activo'], 'integer'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            if (empty($this->rfc)) {
                $this->rfc = 'XAXX010101000';
            }
            return true;
        }
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id'  => 'ID',
            'rfc' => 'RFC',
            'nombre_comercial' => 'Nombre Comercial',
            'nombre_contacto' => 'Contacto',
            'telefono' => 'Teléfono',
            'email' => 'Email',
            'direccion' => 'Referencia Adicional',
            'dias_credito' => 'Días de Crédito',
            'comentarios' => 'Comentarios / Notas',
            'calle' => 'Calle',
            'num_ext' => 'Núm. Ext.',
            'num_int' => 'Núm. Int.',
            'colonia' => 'Colonia / Barrio',
            'cp' => 'Código Postal',
            'ciudad' => 'Ciudad / Municipio',
            'estado' => 'Estado / Provincia',
            'activo' => 'Estado de Actividad',
        ];
    }

    /**
     * Gets query for [[Compras]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompras()
    {
        return $this->hasMany(Compra::class, ['proveedor_id' => 'id']);
    }
}
