<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\UnidadMedida $model */

$this->title = 'Editar unidad de medida: ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Unidades de medida', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="unidad-medida-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
