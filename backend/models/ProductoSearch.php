<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Producto;

/**
 * ProductoSearch represents the model behind the search form of `common\models\Producto`.
 */
class ProductoSearch extends Producto
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'categoria_id', 'unidad_id', 'marca_id', 'impuesto_id', 'requiere_receta', 'activo'], 'integer'],
            [['codigo_interno', 'codigo_barras', 'nombre', 'nombre_generico', 'descripcion', 'imagen_url'], 'safe'],
            [['stock_minimo', 'stock_total', 'precio_compra', 'precio_venta'], 'number'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = Producto::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 15,
            ],
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'categoria_id' => $this->categoria_id,
            'unidad_id' => $this->unidad_id,
            'marca_id' => $this->marca_id,
            'impuesto_id' => $this->impuesto_id,
            'stock_minimo' => $this->stock_minimo,
            'stock_total' => $this->stock_total,
            'precio_compra' => $this->precio_compra,
            'precio_venta' => $this->precio_venta,
            'requiere_receta' => $this->requiere_receta,
            'activo' => $this->activo,
        ]);

        // Búsqueda global (Nombres y Código de barras sposente)
        if ($this->nombre) {
            $query->andWhere([
                'or',
                ['like', 'nombre', $this->nombre],
                ['like', 'codigo_barras', $this->nombre],
            ]);
        }

        $query->andFilterWhere(['like', 'descripcion', $this->descripcion])
            ->andFilterWhere(['like', 'imagen_url', $this->imagen_url]);

        return $dataProvider;
    }
}
