<?php

namespace backend\controllers;

use common\models\Proveedor;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use Yii;

class ProveedorController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                    'class' => \yii\filters\AccessControl::class,
                    'rules' => [
                        [
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                    ],
                ],
                'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => Proveedor::find(),
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCreate()
    {
        $model = new Proveedor();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['index']);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Alta rápida vía AJAX
     */
    public function actionCreateAjax()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $model = new Proveedor();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return [
                'success' => true,
                'id' => $model->id,
                'nombre' => $model->nombre_comercial
            ];
        }

        return [
            'success' => false,
            'errors' => $model->getErrorSummary(true)
        ];
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        
        $adminPassword = Yii::$app->request->post('confirm_password');
        if (empty($adminPassword) || !Yii::$app->user->identity->validatePassword($adminPassword)) {
            return ['success' => false, 'message' => 'Seguridad: Contraseña de autorización incorrecta o no proporcionada.'];
        }

        $model = $this->findModel($id);
        $isDeactivating = ($model->activo == 1);
        
        // Toggles status
        $model->activo = $isDeactivating ? 0 : 1;
        
        if ($model->save(false)) {
            $msg = $isDeactivating ? 'Proveedor desactivado correctamente.' : 'Proveedor activado correctamente.';
            return ['success' => true, 'message' => $msg];
        }

        return ['success' => false, 'message' => 'Error al intentar cambiar el estado del proveedor.'];
    }

    protected function findModel($id)
    {
        if (($model = Proveedor::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('La página solicitada no existe.');
    }

    public function actionGetForm()
    {
        $model = new Proveedor();
        return $this->renderAjax('create', [
            'model' => $model,
        ]);
    }
}
