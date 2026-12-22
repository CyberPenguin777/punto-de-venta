<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use common\models\SesionCaja;
use common\models\CajaMovimiento;
use yii\filters\AccessControl;
use yii\web\Response;
use yii\web\NotFoundHttpException;

class CajaController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'], // Requiere login
                    ],
                ],
            ],
        ];
    }

    /**
     * Interfaz para abrir caja e iniciar turno.
     */
    public function actionAbrir()
    {
        // 1. Verificar si el usuario ya tiene una sesión abierta
        $sesionActiva = SesionCaja::find()
            ->where(['usuario_id' => Yii::$app->user->id, 'estado' => 'ABIERTA'])
            ->one();
        
        if ($sesionActiva) {
            Yii::$app->session->setFlash('info', 'Usted ya tiene una sesión de caja activa.');
            return $this->redirect(['/pos/index']);
        }

        $model = new SesionCaja();
        
        if ($model->load(Yii::$app->request->post())) {
            $model->usuario_id = Yii::$app->user->id;
            $model->fecha_apertura = date('Y-m-d H:i:s');
            $model->estado = 'ABIERTA';
            $model->monto_esperado_efectivo = $model->monto_apertura;
            
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Caja abierta con éxito. ¡Buen turno!');
                return $this->redirect(['/pos/index']);
            }
        }

        return $this->render('abrir', [
            'model' => $model,
        ]);
    }

    /**
     * Interfaz para realizar el arqueo y cerrar el turno.
     */
    public function actionCerrar()
    {
        // 1. Buscar la sesión abierta del usuario
        $model = SesionCaja::find()
            ->where(['usuario_id' => Yii::$app->user->id, 'estado' => 'ABIERTA'])
            ->one();

        if (!$model) {
            Yii::$app->session->setFlash('warning', 'No tiene ninguna sesión de caja abierta para cerrar.');
            return $this->redirect(['abrir']);
        }

        if ($model->load(Yii::$app->request->post())) {
            $model->fecha_cierre = date('Y-m-d H:i:s');
            $model->estado = 'CERRADA';
            $model->diferencia = (float)$model->monto_real_efectivo - (float)$model->monto_esperado_efectivo;
            
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Caja cerrada correctamente. Saldo final guardado.');
                return $this->redirect(['/site/index']);
            }
        }

        return $this->render('cerrar', [
            'model' => $model,
        ]);
    }

    /**
     * Registro rápido de movimientos de entrada/salida (AJAX).
     */
    public function actionAjaxMovimiento()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $params = Yii::$app->request->post();

        $session = SesionCaja::find()
            ->where(['usuario_id' => Yii::$app->user->id, 'estado' => 'ABIERTA'])
            ->one();

        if (!$session) {
            return ['success' => false, 'message' => 'No hay una sesión de caja activa.'];
        }

        $mov = new CajaMovimiento();
        $mov->sesion_caja_id = $session->id;
        $mov->tipo = $params['tipo'] ?? 'EGRESO';
        $mov->monto = (float)($params['monto'] ?? 0);
        $mov->motivo = $params['motivo'] ?? 'Gasto de operación';
        
        if ($mov->save()) {
            // Actualizar el esperado de la sesión
            if ($mov->tipo === 'INGRESO') {
                $session->monto_esperado_efectivo += $mov->monto;
            } else {
                $session->monto_esperado_efectivo -= $mov->monto;
            }
            $session->save(false); // Guardar sin re-validar

            return ['success' => true];
        }

        return ['success' => false, 'message' => 'Error al registrar movimiento.'];
    }
}
