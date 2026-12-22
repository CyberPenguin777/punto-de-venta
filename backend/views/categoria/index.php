<?php

use common\models\Categoria;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\CategoriaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Control de categorías';
?>
<div class="categoria-index">

    <div class="toolbar">
        <h5 class="mb-0 fw-bold">Clasificación de productos</h5>
        <div>
            <?= Html::a('<i class="fas fa-plus"></i> Nueva categoría', ['create'], ['class' => 'btn btn-primary']) ?>
        </div>
    </div>

    <div class="table-container">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'summary' => false,
            'tableOptions' => ['class' => 'table table-hover'],
            'columns' => [
                [
                    'attribute' => 'id',
                    'headerOptions' => ['style' => 'width: 80px'],
                ],
                [
                    'attribute' => 'nombre',
                    'contentOptions' => ['class' => 'fw-bold text-primary'],
                ],
                [
                    'class' => ActionColumn::className(),
                    'template' => '{update} {delete}',
                    'buttons' => [
                        'update' => function($url) {
                            return Html::a('<i class="fas fa-edit"></i>', $url, ['class' => 'btn btn-sm btn-outline-primary border-0']);
                        },
                        'delete' => function($url) {
                            return Html::a('<i class="fas fa-trash"></i>', $url, [
                                'class' => 'btn btn-sm btn-outline-danger border-0',
                                'data-method' => 'post',
                                'data-confirm' => '¿Estás seguro de eliminar esta categoría?'
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>
    </div>
</div>
