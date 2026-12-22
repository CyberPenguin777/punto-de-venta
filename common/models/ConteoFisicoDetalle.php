<?php

namespace common\models;

use yii\db\ActiveRecord;

/**
 * Detalle de un producto dentro de una sesión de conteo físico.
 *
 * @property int $id
 * @property int $sesion_id
 * @property int $producto_id
 * @property string $nombre
 * @property string|null $codigo_barras
 * @property float $stock_sistema
 * @property float $conteo_real
 * @property float $diferencia
 */
class ConteoFisicoDetalle extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'conteo_fisico_detalle';
    }

    public function getSesion()
    {
        return $this->hasOne(ConteoFisicoSesion::class, ['id' => 'sesion_id']);
    }
}
