<?php

namespace backend\controllers;

use common\models\LoginForm;
use common\models\Usuario;
use Yii;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use frontend\models\PasswordResetRequestForm;
use frontend\models\ResetPasswordForm;

/**
 * Site controller
 */
class SiteController extends Controller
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
                        'actions' => ['login', 'error', 'setup', 'request-password-reset', 'reset-password'],
                        'allow'   => true,
                    ],
                    [
                        'actions' => ['logout', 'index', 'dashboard'],
                        'allow'   => true,
                        'roles'   => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => \yii\web\ErrorAction::class,
            ],
        ];
    }

    /**
     * Redirige al dashboard o al POS según el rol del usuario.
     */
    public function actionIndex()
    {
        if (!Yii::$app->user->isGuest) {
            $u = Usuario::findOne(Yii::$app->user->id);
            if ($u && $u->rol && strtolower($u->rol->nombre) !== 'administrador') {
                return $this->redirect(['pos/index']);
            }
        }
        return $this->redirect(['dashboard']);
    }

    public function actionDashboard()
    {
        if (!Yii::$app->user->isGuest) {
            $u = Usuario::findOne(Yii::$app->user->id);
            if ($u && $u->rol && strtolower($u->rol->nombre) !== 'administrador') {
                throw new \yii\web\ForbiddenHttpException('Permisos Insuficientes. Su rol no tiene nivel administrativo para ver métricas.');
            }
        }

        $hoy = date('Y-m-d');

        // 1. Estadísticas para tarjetas
        $ventasHoy = \common\models\Venta::find()
            ->where(['>=', 'fecha', $hoy . ' 00:00:00'])
            ->sum('total') ?: 0;

        $conteoVentasHoy = \common\models\Venta::find()
            ->where(['>=', 'fecha', $hoy . ' 00:00:00'])
            ->count();

        $totalProductos = \common\models\Producto::find()
            ->where(['activo' => 1])
            ->count();

        // 2. Listado de productos con bajo stock (Límite 10 para el Dashboard)
        $quienVerBajo = \common\models\Producto::find()
            ->where(['activo' => 1])
            ->andWhere('stock_total <= stock_minimo')
            ->orderBy(['stock_total' => SORT_ASC])
            ->limit(10)
            ->all();
        $conteoBajoStock = \common\models\Producto::find()
            ->where(['activo' => 1])
            ->andWhere('stock_total <= stock_minimo')
            ->count();

        // 3. Listado de lotes próximos a vencer (3 meses, Límite 10)
        $fechaLimite = date('Y-m-d', strtotime('+90 days'));
        $vencimientosProximos = \common\models\LoteProducto::find()
            ->where(['>=', 'fecha_vencimiento', $hoy])
            ->andWhere(['<=', 'fecha_vencimiento', $fechaLimite])
            ->andWhere(['>', 'stock_actual', 0])
            ->orderBy(['fecha_vencimiento' => SORT_ASC])
            ->limit(10)
            ->all();
        $conteoVencimientos = \common\models\LoteProducto::find()
            ->where(['>=', 'fecha_vencimiento', $hoy])
            ->andWhere(['<=', 'fecha_vencimiento', $fechaLimite])
            ->andWhere(['>', 'stock_actual', 0])
            ->count();

        // Nombre desde el modelo unificado (getter virtual siempre disponible)
        $user = Yii::$app->user->identity;
        $nombreAMostrar = !empty($user->nombres)
            ? $user->nombre_completo
            : '@' . $user->username;

        return $this->render('dashboard', [
            'ventasHoy'          => (float)$ventasHoy,
            'conteoVentasHoy'    => (int)$conteoVentasHoy,
            'totalProductos'     => (int)$totalProductos,
            'productosBajosStock'=> $quienVerBajo,
            'conteoBajosStock'   => (int)$conteoBajoStock,
            'vencimientosProximos' => $vencimientosProximos,
            'conteoVencimientos' => (int)$conteoVencimientos,
            'nombreAMostrar'     => $nombreAMostrar,
        ]);
    }

    /**
     * Login action.
     */
    public function actionLogin()
    {
        if ((int)Usuario::find()->count() === 0) {
            return $this->redirect(['setup']);
        }

        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $this->layout = 'blank';

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            if (!Usuario::isAdmin()) {
                return $this->redirect(['/pos/index']);
            }
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->goHome();
    }

    /**
     * Setup action for first-time installation initialization.
     */
    public function actionSetup()
    {
        if ((int)Usuario::find()->count() > 0) {
            return $this->redirect(['login']);
        }

        $this->layout = 'blank';
        $model = new \backend\models\SetupForm();

        if ($model->load(Yii::$app->request->post()) && $model->setup()) {
            $user = Usuario::findByUsername($model->username);
            if ($user) {
                Yii::$app->user->login($user, 3600 * 24 * 30);
                return $this->goHome();
            }
        }

        return $this->render('setup', [
            'model' => $model,
        ]);
    }

    /**
     * Requests password reset.
     *
     * @return mixed
     */
    public function actionRequestPasswordReset()
    {
        if (empty(Yii::$app->params['passwordResetEnabled'])) {
            throw new \yii\web\NotFoundHttpException('La recuperación de contraseña por correo está deshabilitada hasta configurar un servicio SMTP.');
        }

        $model = new PasswordResetRequestForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                // Cuando configures SMTP real, el usuario recibirá el enlace por correo.
                // Nunca redirigir aquí con el token en la URL.
                Yii::$app->session->setFlash('success', 'Si el correo está registrado, recibirás instrucciones para restablecer tu contraseña.');
                return $this->goHome();
            }

            Yii::$app->session->setFlash('error', 'Lo sentimos, no pudimos procesar la solicitud.');
        }

        $this->layout = 'blank';
        return $this->render('requestPasswordResetToken', [
            'model' => $model,
        ]);
    }

    /**
     * Resets password.
     *
     * @param string $token
     * @return mixed
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionResetPassword($token)
    {
        try {
            $model = new ResetPasswordForm($token);
        } catch (\yii\base\InvalidArgumentException $e) {
            throw new \yii\web\BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', 'Nueva contraseña guardada correctamente.');

            return $this->redirect(['login']);
        }

        $this->layout = 'blank';
        return $this->render('resetPassword', [
            'model' => $model,
        ]);
    }
}
