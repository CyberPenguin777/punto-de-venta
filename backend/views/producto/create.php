<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Producto $model */

$this->title = 'Registrar nuevo producto';
$this->params['breadcrumbs'][] = ['label' => 'Productos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="producto-create">

    <div class="d-flex flex-wrap align-items-center gap-3 mb-4 header-row">
        <div class="back-button-col">
            <?= \backend\components\AppBackButton::widget(['url' => ['index'], 'confirm' => true]) ?>
        </div>
        <div>
            <h1 class="font-editorial mb-0" style="font-size: 1.6rem; color: var(--pos-text);"><?= Html::encode($this->title) ?></h1>
            <p class="small mb-0" style="color: var(--pos-text-muted);">Añadir un nuevo artículo al catálogo con sus especificaciones.</p>
        </div>
    </div>

    <style>
        /* Ocultar el botón volver si estamos dentro de un modal */
        .modal-body .back-button-col {
            display: none !important;
        }
    </style>

    <div class="row justify-content-center">
        <div class="col-xl-10">
            <?= $this->render('_form', [
                'model' => $model,
            ]) ?>
        </div>
    </div>

</div>
