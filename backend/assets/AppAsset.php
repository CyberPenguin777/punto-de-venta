<?php

namespace backend\assets;

use yii\web\AssetBundle;

/**
 * Main backend application asset bundle.
 */
class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/site.css',
    ];
    public $js = [
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset',
    ];

    public function init()
    {
        parent::init();
        $file = \Yii::getAlias($this->basePath . '/js/app-global.js');
        if (file_exists($file)) {
            $this->js[] = 'js/app-global.js?v=' . filemtime($file);
        } else {
            $this->js[] = 'js/app-global.js';
        }
    }
}
