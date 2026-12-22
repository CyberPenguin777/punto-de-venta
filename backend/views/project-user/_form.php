<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use kartik\widgets\Typeahead; 
use yii\helpers\Url;

use yii\web\JsExpression; 

/** @var yii\web\View $this */
/** @var backend\models\ProjectUser $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="project-user-form">

    <?php $form = ActiveForm::begin(); ?>

    <!-- <?= $form->field($model, 'project_id')->textInput() ?> -->

    <!-- <?= $form->field($model, 'user_id')->textInput() ?> -->
    <?php
echo $form->field($model, 'userEmail')->widget(Typeahead::classname(), [
    'bsVersion' => '5.x',
    'options' => ['placeholder' => 'Escriba el correo del usuario...'],
    'pluginOptions' => ['highlight'=>true],
    'dataset' => [
        [
            'local' => [
                ['value' => 'pedroanpa2001@gmail.com'],
                ['value' => 'l23070018@valladolid.tecnm.mx'],
            ],
            'datumTokenizer' => new JsExpression("Bloodhound.tokenizers.obj.whitespace('value')"),
            'display' => 'value',
            'remote' => [
                'url' => Url::to(['/project-user/user-list', 'q' => '%QUERY']),
                'wildcard' => '%QUERY'
            ]
        ]
    ]
]);
?>
    <?= $form->field($model, 'role_id')->dropDownList($model->getRolesList(), ['prompt' => 'Seleccione']) ?>
    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
