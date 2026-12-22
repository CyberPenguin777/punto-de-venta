<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "venta".
 *
 * @property int $id
 * @property string $numero_ticket
 * @property string $fecha
 * @property float $subtotal
 * @property float $impuestos
 * @property float $total
 * @property float $monto_pagado
 * @property float|null $cambio
 * @property string|null $metodo_pago
 * @property int $usuario_id
 * @property int|null $sesion_caja_id
 *
 * @property SesionCaja $sesionCaja
 */
class Venta extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const METODO_PAGO_EFECTIVO = 'EFECTIVO';
    const METODO_PAGO_TARJETA = 'TARJETA';
    const METODO_PAGO_TRANSFERENCIA = 'TRANSFERENCIA';
    const METODO_PAGO_MIXTO = 'MIXTO';
    const METODO_PAGO_OTRO = 'OTRO';
    const ESTADO_COMPLETADA = 'COMPLETADA';
    const ESTADO_ANULADA = 'ANULADA';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'venta';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['cambio'], 'default', 'value' => 0.00],
            [['descuento'], 'default', 'value' => 0.00],
            [['descuento_autorizado_por'], 'default', 'value' => null],
            [['metodo_pago'], 'default', 'value' => 'EFECTIVO'],
            [['estado'], 'default', 'value' => 'COMPLETADA'],
            [['numero_ticket', 'subtotal', 'impuestos', 'total', 'monto_pagado', 'usuario_id'], 'required'],
            [['fecha'], 'safe'],
            [['subtotal', 'impuestos', 'total', 'monto_pagado', 'cambio', 'descuento'], 'number'],
            [['metodo_pago', 'estado', 'descuento_autorizado_por'], 'string'],
            [['usuario_id', 'sesion_caja_id'], 'integer'],
            [['numero_ticket'], 'string', 'max' => 20],
            ['metodo_pago', 'in', 'range' => ['EFECTIVO', 'TARJETA', 'TRANSFERENCIA', 'MIXTO', 'OTRO']],
            ['estado', 'in', 'range' => array_keys(self::optsEstado())],
            [['numero_ticket'], 'unique'],
            [['sesion_caja_id'], 'exist', 'skipOnError' => true, 'targetClass' => SesionCaja::class, 'targetAttribute' => ['sesion_caja_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id'                     => 'ID',
            'numero_ticket'          => 'Numero Ticket',
            'fecha'                  => 'Fecha',
            'subtotal'               => 'Subtotal',
            'impuestos'              => 'Impuestos',
            'total'                  => 'Total',
            'monto_pagado'           => 'Monto Pagado',
            'cambio'                 => 'Cambio',
            'metodo_pago'            => 'Metodo Pago',
            'estado'                 => 'Estado',
            'usuario_id'             => 'Usuario ID',
            'descuento'              => 'Descuento',
            'descuento_autorizado_por' => 'Descuento Autorizado Por',
        ];
    }


    /**
     * column metodo_pago ENUM value labels
     * @return string[]
     */
    public static function optsMetodoPago()
    {
        return [
            self::METODO_PAGO_EFECTIVO => 'EFECTIVO',
            self::METODO_PAGO_TARJETA => 'TARJETA',
            self::METODO_PAGO_TRANSFERENCIA => 'TRANSFERENCIA',
            self::METODO_PAGO_OTRO => 'OTRO',
        ];
    }

    /**
     * column estado ENUM value labels
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_COMPLETADA => 'COMPLETADA',
            self::ESTADO_ANULADA => 'ANULADA',
        ];
    }

    /**
     * @return string
     */
    public function displayMetodoPago()
    {
        return self::optsMetodoPago()[$this->metodo_pago];
    }

    /**
     * @return bool
     */
    public function isMetodoPagoEfectivo()
    {
        return $this->metodo_pago === self::METODO_PAGO_EFECTIVO;
    }

    public function setMetodoPagoToEfectivo()
    {
        $this->metodo_pago = self::METODO_PAGO_EFECTIVO;
    }

    /**
     * @return bool
     */
    public function isMetodoPagoTarjeta()
    {
        return $this->metodo_pago === self::METODO_PAGO_TARJETA;
    }

    public function setMetodoPagoToTarjeta()
    {
        $this->metodo_pago = self::METODO_PAGO_TARJETA;
    }

    /**
     * @return bool
     */
    public function isMetodoPagoTransferencia()
    {
        return $this->metodo_pago === self::METODO_PAGO_TRANSFERENCIA;
    }

    public function setMetodoPagoToTransferencia()
    {
        $this->metodo_pago = self::METODO_PAGO_TRANSFERENCIA;
    }

    /**
     * @return bool
     */
    public function isMetodoPagoOtro()
    {
        return $this->metodo_pago === self::METODO_PAGO_OTRO;
    }

    public function setMetodoPagoToOtro()
    {
        $this->metodo_pago = self::METODO_PAGO_OTRO;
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
    public function isEstadoCompletada()
    {
        return $this->estado === self::ESTADO_COMPLETADA;
    }

    public function setEstadoToCompletada()
    {
        $this->estado = self::ESTADO_COMPLETADA;
    }

    /**
     * @return bool
     */
    public function isEstadoAnulada()
    {
        return $this->estado === self::ESTADO_ANULADA;
    }

    public function setEstadoToAnulada()
    {
        $this->estado = self::ESTADO_ANULADA;
    }

    /**
     * Gets query for [[VentaDetalles]].
     * @return \yii\db\ActiveQuery
     */
    public function getVentaDetalles()
    {
        return $this->hasMany(VentaDetalle::class, ['venta_id' => 'id']);
    }

    /**
     * Gets query for [[VentaPagos]].
     * @return \yii\db\ActiveQuery
     */
    public function getVentaPagos()
    {
        return $this->hasMany(VentaPago::class, ['venta_id' => 'id']);
    }

    /**
     * Gets query for [[Usuario]].
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }
}
