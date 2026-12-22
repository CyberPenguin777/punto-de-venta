<?php

namespace backend\controllers;

use common\models\SesionCaja;
use common\models\CajaMovimiento;
use Yii;
use yii\web\Controller;
use yii\helpers\Html;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;

class CajaController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['abrir', 'cerrar', 'generar-pdf', 'check-sesion', 'retirar'],
                        'roles' => ['@'],
                    ],
                    [
                        'allow' => true,
                        'actions' => ['index', 'view'],
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $u = \common\models\Usuario::findOne(['username' => \Yii::$app->user->identity->username]);
                            return $u && $u->rol && strtolower($u->rol->nombre) === 'administrador';
                        }
                    ],
                ],
            ],
        ];
    }

    public function actionRetirar()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        
        $monto = Yii::$app->request->post('monto');
        $motivo = Yii::$app->request->post('motivo');
        $observaciones = Yii::$app->request->post('observaciones');
        $usernameAdmin = Yii::$app->request->post('username_admin');
        $passwordAdmin = Yii::$app->request->post('password_admin');

        // 1. Validar inputs
        if (!$monto || $monto <= 0 || !$motivo || !$usernameAdmin || !$passwordAdmin) {
            return ['success' => false, 'message' => 'Todos los campos son obligatorios y el monto debe ser mayor a cero.'];
        }

        // 2. Validar credenciales de administrador
        $admin = \common\models\Usuario::find()
            ->joinWith('rol')
            ->where(['username' => $usernameAdmin])
            ->andWhere(['LOWER(rol.nombre)' => 'administrador'])
            ->one();

        if (!$admin || !Yii::$app->security->validatePassword($passwordAdmin, $admin->password_hash)) {
            return ['success' => false, 'message' => 'Credenciales de administrador inválidas.'];
        }

        // 3. Buscar sesión activa del usuario actual
        $sesion = SesionCaja::find()
            ->where(['usuario_id' => \common\models\Usuario::getLoggedId(), 'estado' => 'ABIERTA'])
            ->one();

        if (!$sesion) {
            return ['success' => false, 'message' => 'No tiene una sesión de caja abierta para realizar el retiro.'];
        }

        // 4. Validar que hay suficiente efectivo
        if ($monto > $sesion->monto_esperado_efectivo) {
            return ['success' => false, 'message' => 'El monto a retirar excede el efectivo disponible en caja ($' . number_format($sesion->monto_esperado_efectivo, 2) . ').'];
        }

        // 5. Transacción y Registro
        $db = Yii::$app->db;
        $transaction = $db->beginTransaction();
        try {
            $mov = new CajaMovimiento();
            $mov->sesion_caja_id = $sesion->id;
            $mov->tipo = CajaMovimiento::TIPO_EGRESO;
            $mov->monto = $monto;
            
            $motivoFinal = "RETIRO (Autorizado por: $usernameAdmin): " . $motivo;
            if ($observaciones) {
                $motivoFinal .= " | OBS: " . $observaciones;
            }
            $mov->motivo = $motivoFinal;
            
            $mov->fecha = date('Y-m-d H:i:s');
            
            if (!$mov->save()) {
                throw new \Exception('Error al crear el movimiento: ' . implode(', ', $mov->getErrorSummary(true)));
            }

            $sesion->monto_esperado_efectivo -= $monto;
            if (!$sesion->save()) {
                throw new \Exception('Error al actualizar el balance de caja.');
            }

            $transaction->commit();
            return ['success' => true, 'message' => 'Retiro de caja realizado exitosamente.'];
        } catch (\Exception $e) {
            $transaction->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function actionIndex()
    {
        $desde = Yii::$app->request->get('desde');
        $hasta = Yii::$app->request->get('hasta');

        $query = SesionCaja::find()->orderBy(['id' => SORT_DESC]);
        
        // Determinar el tamaño de página y si se usa paginación
        $pagination = ['pageSize' => 20];

        if ($desde || $hasta) {
            if ($desde) {
                $query->andWhere(['>=', 'fecha_apertura', $desde . ' 00:00:00']);
            }
            if ($hasta) {
                $query->andWhere(['<=', 'fecha_apertura', $hasta . ' 23:59:59']);
            }
        } else {
            // Default: Desactivar paginación y limitar a 10 para máximo rendimiento
            $query->limit(10);
            $pagination = false;
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => $pagination,
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }

    public function actionAbrir()
    {
        // Verificar si ya existe caja abierta
        $abierta = SesionCaja::find()
            ->where(['usuario_id' => \common\models\Usuario::getLoggedId(), 'estado' => 'ABIERTA'])
            ->one();

        if ($abierta) {
            Yii::$app->session->setFlash('info', 'Usted ya tiene una sesión de caja abierta.');
            return $this->redirect(['/pos/index']);
        }

        $model = new SesionCaja();
        if ($model->load(Yii::$app->request->post())) {
            $model->usuario_id = \common\models\Usuario::getLoggedId();
            $model->fecha_apertura = date('Y-m-d H:i:s');
            $model->monto_esperado_efectivo = $model->monto_apertura;
            $model->estado = 'ABIERTA';

            if ($model->save()) {
                return $this->redirect(['/pos/index']);
            }
        }

        return $this->render('abrir', ['model' => $model]);
    }

    public function actionCerrarAjax()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        
        $montoReal = Yii::$app->request->post('monto_real');
        $observaciones = Yii::$app->request->post('observaciones');

        if ($montoReal === null || $montoReal < 0) {
            return ['success' => false, 'message' => 'El monto real declarado no es válido.'];
        }

        $session = SesionCaja::find()
            ->where(['usuario_id' => \common\models\Usuario::getLoggedId(), 'estado' => 'ABIERTA'])
            ->one();

        if (!$session) {
            return ['success' => false, 'message' => 'No se encontró una sesión de caja abierta para este usuario.'];
        }

        // Restricción de diferencia negativa (opcional, según política previa la mantengo para consistencia)
        if ($montoReal < $session->monto_esperado_efectivo) {
            return ['success' => false, 'message' => 'El monto declarado no coincide con el balance registrado. Por favor, rectifique el conteo físico del cajón.'];
        }

        $session->monto_real_efectivo = $montoReal;
        $session->observaciones = $observaciones;
        $session->fecha_cierre = date('Y-m-d H:i:s');
        $session->estado = 'CERRADA';
        $session->diferencia = $session->monto_real_efectivo - $session->monto_esperado_efectivo;

        if ($session->save()) {
            return ['success' => true, 'message' => 'Caja cerrada exitosamente. El arqueo ha sido registrado.'];
        } else {
            return ['success' => false, 'message' => 'Error al guardar el cierre de caja: ' . implode(', ', $session->getErrorSummary(true))];
        }
    }

    public function actionCerrar($id)
    {
        $model = $this->findModel($id);
        
        if ($model->estado === 'CERRADA') {
            Yii::$app->session->setFlash('error', 'Esta caja ya fue cerrada.');
            return $this->redirect(['index']);
        }

        if ($model->load(Yii::$app->request->post())) {
            if ($model->monto_real_efectivo < $model->monto_esperado_efectivo) {
                Yii::$app->session->setFlash('error', 'El monto declarado no coincide con el balance registrado.');
                return $this->render('cerrar', ['model' => $model]);
            }

            $model->fecha_cierre = date('Y-m-d H:i:s');
            $model->estado = 'CERRADA';
            $model->diferencia = $model->monto_real_efectivo - $model->monto_esperado_efectivo;

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Turno finalizado satisfactoriamente.');
                return $this->redirect(['/site/index']);
            }
        }

        return $this->render('cerrar', ['model' => $model]);
    }

    public function actionView($id)
    {
        $model = $this->findModel($id);
        $ventas = \common\models\Venta::find()
            ->where(['sesion_caja_id' => $id])
            ->andWhere(['estado' => 'COMPLETADA'])
            ->all();

        $movimientos = CajaMovimiento::find()
            ->where(['sesion_caja_id' => $id])
            ->orderBy(['fecha' => SORT_DESC])
            ->all();

        return $this->render('view', [
            'model' => $model,
            'ventas' => $ventas,
            'movimientos' => $movimientos
        ]);
    }

    /**
     * Verifica si el usuario actual tiene una caja abierta.
     * Retorna JSON con el estado.
     */
    public function actionCheckSesion()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        
        $abierta = SesionCaja::find()
            ->where(['usuario_id' => \common\models\Usuario::getLoggedId(), 'estado' => 'ABIERTA'])
            ->one();

        if ($abierta) {
            return [
                'hasOpenSession' => true,
                'sessionId' => $abierta->id,
                'message' => 'Usted tiene una caja abierta. Debe cerrarla antes de salir.'
            ];
        }

        return ['hasOpenSession' => false];
    }

    /**
     * Genera un PDF detallado de la sesión de caja (Turno).
     */
    public function actionGenerarPdf($id)
    {
        // Silenciar errores de depreciación que pueden bloquear mPDF en algunas versiones de PHP
        error_reporting(E_ALL & ~E_DEPRECATED);

        $model = $this->findModel($id);
        $ventas = \common\models\Venta::find()
            ->where(['sesion_caja_id' => $id])
            ->andWhere(['estado' => 'COMPLETADA'])
            ->all();

        $movimientos = CajaMovimiento::find()
            ->where(['sesion_caja_id' => $id])
            ->orderBy(['fecha' => SORT_DESC])
            ->all();

        $html = $this->renderPartial('pdf_turno', [
            'model' => $model,
            'ventas' => $ventas,
            'movimientos' => $movimientos
        ]);

        $tempPath = Yii::getAlias('@runtime/mpdf');
        if (!is_dir($tempPath)) {
            mkdir($tempPath, 0777, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'tempDir' => $tempPath,
        ]);

        $mpdf->SetTitle('Arqueo de Caja - Turno #' . $model->id);
        
        // El pie de página ya se define y maqueta de forma responsiva y limpia en la vista HTML (pdf_turno.php)
        // $mpdf->SetFooter('Arqueo generado por: ' . Html::encode($nombreGenerador) . ' | Turno #' . $model->id . ' | Página {PAGENO}');
        
        $mpdf->WriteHTML($html);
        
        $content = $mpdf->Output('', 'S');
        return Yii::$app->response->sendContentAsFile($content, 'Arqueo_Turno_' . $model->id . '.pdf', [
            'mimeType' => 'application/pdf',
            'inline' => false
        ]);
    }

    protected function findModel($id)
    {
        if (($model = SesionCaja::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('La sesión de caja no existe.');
    }
}
