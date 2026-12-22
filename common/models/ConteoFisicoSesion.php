<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Encabezado de una sesión de conteo físico de inventario.
 *
 * @property int $id
 * @property string $fecha
 * @property int $usuario_id
 * @property int $total_items
 * @property string|null $observacion
 */
class ConteoFisicoSesion extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'conteo_fisico_sesion';
    }

    public function getDetalles()
    {
        return $this->hasMany(ConteoFisicoDetalle::class, ['sesion_id' => 'id']);
    }

    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }
}
