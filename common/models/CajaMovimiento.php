<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "caja_movimiento".
 *
 * @property int $id
 * @property int $sesion_caja_id
 * @property string $tipo
 * @property float $monto
 * @property string $motivo
 * @property string $fecha
 */
class CajaMovimiento extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const TIPO_INGRESO = 'INGRESO';
    const TIPO_EGRESO = 'EGRESO';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'caja_movimiento';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['sesion_caja_id', 'tipo', 'monto', 'motivo'], 'required'],
            [['sesion_caja_id'], 'integer'],
            [['tipo'], 'string'],
            [['monto'], 'number'],
            [['fecha'], 'safe'],
            [['motivo'], 'string', 'max' => 255],
            ['tipo', 'in', 'range' => array_keys(self::optsTipo())],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'sesion_caja_id' => 'Sesion Caja ID',
            'tipo' => 'Tipo',
            'monto' => 'Monto',
            'motivo' => 'Motivo',
            'fecha' => 'Fecha',
        ];
    }


    /**
     * column tipo ENUM value labels
     * @return string[]
     */
    public static function optsTipo()
    {
        return [
            self::TIPO_INGRESO => 'INGRESO',
            self::TIPO_EGRESO => 'EGRESO',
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
    public function isTipoIngreso()
    {
        return $this->tipo === self::TIPO_INGRESO;
    }

    public function setTipoToIngreso()
    {
        $this->tipo = self::TIPO_INGRESO;
    }

    /**
     * @return bool
     */
    public function isTipoEgreso()
    {
        return $this->tipo === self::TIPO_EGRESO;
    }

    public function setTipoToEgreso()
    {
        $this->tipo = self::TIPO_EGRESO;
    }
}
