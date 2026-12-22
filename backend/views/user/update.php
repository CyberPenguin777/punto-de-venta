<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Usuario $model */

$this->title = 'Editar usuario: ' . $model->username;
?>
<div class="user-update">
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
