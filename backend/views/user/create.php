<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Usuario $model */

$this->title = 'Nuevo usuario';
?>
<div class="user-create">
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
