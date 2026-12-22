<?php

namespace common\models;

use Yii;

/**
 * Este es el modelo para la tabla "configuracion".
 *
 * @property int $id
 * @property string $clave
 * @property string|null $valor
 */
class Configuracion extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'configuracion';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['clave'], 'required'],
            [['valor'], 'string'],
            [['clave'], 'string', 'max' => 50],
            [['clave'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'clave' => 'Clave',
            'valor' => 'Valor',
        ];
    }

    /**
     * Obtiene un valor de configuración por su clave
     * @param string $clave
     * @param mixed $default
     * @return mixed
     */
    public static function get($clave, $default = null)
    {
        $model = self::findOne(['clave' => $clave]);
        return $model ? $model->valor : $default;
    }

    /**
     * Guarda un valor de configuración
     * @param string $clave
     * @param string $valor
     * @return bool
     */
    public static function set($clave, $valor)
    {
        $model = self::findOne(['clave' => $clave]);
        if (!$model) {
            $model = new self();
            $model->clave = $clave;
        }
        $model->valor = (string)$valor;
        return $model->save();
    }

    /**
     * Obtiene todos los datos de la empresa como un array
     * @return array
     */
    public static function getEmpresaConfig()
    {
        return [
            'nombre' => self::get('empresa_nombre', 'Mi negocio'),
            'direccion' => self::get('empresa_direccion', 'CALLE PRINCIPAL #123'),
            'telefono' => self::get('empresa_telefono', '1234-5678'),
            'rfc' => self::get('empresa_rfc', 'ABC123456789'),
            // Visibilidad
            'mostrar_direccion' => self::get('empresa_mostrar_direccion', '1'),
            'mostrar_telefono' => self::get('empresa_mostrar_telefono', '1'),
            'mostrar_rfc' => self::get('empresa_mostrar_rfc', '1'),
        ];
    }
}
