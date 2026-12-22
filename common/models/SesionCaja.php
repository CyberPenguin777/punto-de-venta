<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "sesion_caja".
 *
 * @property int $id
 * @property int $usuario_id
 * @property string $fecha_apertura
 * @property string|null $fecha_cierre
 * @property float $monto_apertura
 * @property float|null $monto_esperado_efectivo
 * @property float|null $monto_real_efectivo
 * @property float|null $monto_ventas_tarjeta
 * @property float|null $monto_ventas_transferencia
 * @property float|null $diferencia
 * @property string|null $estado
 * @property string|null $observaciones
 *
 * @property CajaMovimiento[] $movimientoCajas
 */
class SesionCaja extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const ESTADO_ABIERTA = 'ABIERTA';
    const ESTADO_CERRADA = 'CERRADA';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'sesion_caja';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['fecha_cierre', 'monto_real_efectivo', 'diferencia', 'observaciones'], 'default', 'value' => null],
            [['monto_ventas_transferencia'], 'default', 'value' => 0.00],
            [['estado'], 'default', 'value' => 'ABIERTA'],
            [['usuario_id', 'monto_apertura'], 'required'],
            [['usuario_id'], 'integer'],
            [['fecha_apertura', 'fecha_cierre'], 'safe'],
            [['monto_apertura', 'monto_esperado_efectivo', 'monto_real_efectivo', 'monto_ventas_tarjeta', 'monto_ventas_transferencia', 'diferencia'], 'number'],
            [['estado', 'observaciones'], 'string'],
            ['estado', 'in', 'range' => array_keys(self::optsEstado())],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'usuario_id' => 'Usuario ID',
            'fecha_apertura' => 'Fecha Apertura',
            'fecha_cierre' => 'Fecha Cierre',
            'monto_apertura' => 'Monto Apertura',
            'monto_esperado_efectivo' => 'Monto Esperado Efectivo',
            'monto_real_efectivo' => 'Monto Real Efectivo',
            'monto_ventas_tarjeta' => 'Monto Ventas Tarjeta',
            'monto_ventas_transferencia' => 'Monto Ventas Transferencia',
            'diferencia' => 'Diferencia',
            'estado' => 'Estado',
            'observaciones' => 'Observaciones',
        ];
    }

    /**
     * Gets query for [[MovimientoCajas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMovimientoCajas()
    {
        return $this->hasMany(CajaMovimiento::class, ['sesion_caja_id' => 'id']);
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
     * column estado ENUM value labels
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_ABIERTA => 'ABIERTA',
            self::ESTADO_CERRADA => 'CERRADA',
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
    public function isEstadoAbierta()
    {
        return $this->estado === self::ESTADO_ABIERTA;
    }

    public function setEstadoToAbierta()
    {
        $this->estado = self::ESTADO_ABIERTA;
    }

    /**
     * @return bool
     */
    public function isEstadoCerrada()
    {
        return $this->estado === self::ESTADO_CERRADA;
    }

    public function setEstadoToCerrada()
    {
        $this->estado = self::ESTADO_CERRADA;
    }
}
