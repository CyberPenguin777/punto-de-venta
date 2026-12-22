<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\Task $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="task-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'description')->textarea(['rows' => 6]) ?>

    <!-- <?= $form->field($model, 'project_id')->dropDownList($model->getProjectsList(), [
        'prompt' => 'Seleccione un proyecto...',
        'disabled' => $model->project_id ? true : false,
    ]) ?> -->

    <?= $form->field($model, 'status_id')->dropDownList($model->getStatusesList(), ['prompt' => 'Seleccione un estado...']) ?>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

    

</div>
