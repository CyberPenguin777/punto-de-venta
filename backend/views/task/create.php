<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\Task $model */

$this->title = 'Crear tarea';
$this->params['breadcrumbs'][] = ['label' => 'Tarea', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="task-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
