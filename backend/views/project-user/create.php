<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\ProjectUser $model */

$this->title = 'Crear usuario de proyecto';
$this->params['breadcrumbs'][] = ['label' => 'Usuarios de proyecto', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="project-user-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
