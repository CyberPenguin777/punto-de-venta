<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\ProductoSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="producto-search w-100">

    <?php $form = ActiveForm::begin([
        'action' => $action ?? ['index'],
        'method' => 'get',
        'options' => ['class' => 'd-flex align-items-center w-100']
    ]); ?>

    <div class="input-group" style="width: 100%; max-width: 520px;">
        <?= Html::textInput('ProductoSearch[nombre]', $model->nombre, [
            'class' => 'form-control border-end-0 shadow-none',
            'style' => 'border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text);',
            'placeholder' => 'Buscar por nombre o código de barras',
            'autocomplete' => 'off',
            'id' => 'global-search-input'
        ]) ?>
        <button class="btn btn-editorial-primary px-3 shadow-none" type="submit" aria-label="Buscar">
            <i class="fas fa-search"></i>
        </button>
    </div>

    <?php ActiveForm::end(); ?>

</div>
