<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\ProjectUser $model */

$this->title = 'Actualizar usuario de proyecto: ' . $model->project_id;
$this->params['breadcrumbs'][] = ['label' => 'Usuarios de proyecto', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->project_id, 'url' => ['view', 'project_id' => $model->project_id, 'user_id' => $model->user_id]];
$this->params['breadcrumbs'][] = 'Actualizar';
?>
<div class="project-user-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
