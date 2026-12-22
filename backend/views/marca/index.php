<?php

use common\models\Marca;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\MarcaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Gestión de marcas';
?>
<div class="marca-index">

    <div class="toolbar">
        <h5 class="mb-0 fw-bold">Listado de marcas</h5>
        <div>
            <?= Html::a('<i class="fas fa-plus"></i> Nueva marca', ['create'], ['class' => 'btn btn-primary']) ?>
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
                    'contentOptions' => ['class' => 'fw-bold'],
                ],
                'descripcion',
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
                                'data-confirm' => '¿Eliminar esta marca?'
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>
    </div>
</div>
