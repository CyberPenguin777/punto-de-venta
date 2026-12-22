<?php

namespace backend\components;

use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * Widget para renderizar el botón de "Volver" estandarizado del sistema.
 */
class AppBackButton extends Widget
{
    /** @var string|array URL a la que retorna el botón */
    public $url;
    
    /** @var string Texto del botón */
    public $label = 'Volver';
    
    /** @var string Icono de FontAwesome */
    public $icon = 'fas fa-arrow-left';
    
    /** @var string Clases CSS adicionales para el botón */
    public $cssClass = 'btn btn-sm btn-editorial-neutral px-3';

    /** @var bool Indica si debe solicitar confirmación al salir */
    public $confirm = false;

    public function init()
    {
        parent::init();
        if ($this->url === null) {
            // Intentamos volver al referrer (de donde vino), si no existe, al index
            $this->url = \Yii::$app->request->referrer ?: ['index'];
        }
    }

    public function run()
    {
        $classes = $this->cssClass;
        if ($this->confirm) {
            $classes .= ' btn-back-confirm';
        }

        $content = '<i class="' . $this->icon . ' me-1"></i> ' . Html::encode($this->label);
        return Html::a($content, $this->url, [
            'class' => $classes,
            'style' => 'text-decoration: none;'
        ]);
    }
}
