<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Producto $model */

$this->title = 'Editar producto: ' . $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Productos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nombre, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="producto-update">

    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <?= \backend\components\AppBackButton::widget(['confirm' => true]) ?>
        <h1 class="font-editorial mb-0" style="font-size: 1.6rem; color: var(--pos-text);">Editar producto: <span style="color: var(--pos-primary);"><?= Html::encode($model->nombre) ?></span></h1>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-10">
            <?= $this->render('_form', [
                'model' => $model,
            ]) ?>
        </div>
    </div>

</div>
