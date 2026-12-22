<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\Task $model */

$this->title = 'Actualizar tarea: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Tarea', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Actualizar';
?>
<div class="task-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
