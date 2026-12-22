<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Proveedor $model */

$this->title = 'Editar proveedor: ' . $model->nombre_comercial;
?>
<style>
    .proveedor-update {
        user-select: none;
    }
</style>

<div class="proveedor-update">
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <?= \backend\components\AppBackButton::widget(['url' => ['index']]) ?>
        <div>
            <h1 class="font-editorial mb-0" style="font-size: 1.6rem; color: var(--pos-text);"><?= Html::encode($this->title) ?></h1>
            <p class="small mb-0" style="color: var(--pos-text-muted);">Actualizar la información fiscal o de contacto del proveedor.</p>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
