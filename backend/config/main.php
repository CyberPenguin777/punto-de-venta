<?php

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-backend',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'bootstrap' => ['log'],
    'modules' => [],
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-backend',
        ],
        'user' => [
            'identityClass' => 'common\models\Usuario',
            'enableAutoLogin' => false,
            'authTimeout' => 300,
            'identityCookie' => [
                'name' => '_identity-backend',
                'httpOnly' => true,
                'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
            ],
        ],
        'session' => [
            // this is the name of the session cookie used for login on the backend
            'name' => 'advanced-backend',
            'savePath' => '@runtime',
            'gcProbability' => 0,
            'cookieParams' => [
                'httpOnly' => true,
                'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
            ],
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        /*
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
            ],
        ],
        */
    ],
    'on beforeAction' => function (\yii\base\ActionEvent $event) {
        $action = $event->action;
        $controller = $action->controller->id;

        // Modo demostración (solo lectura) cuando DEMO_MODE=true
        if (getenv('DEMO_MODE') === 'true') {
            $request = Yii::$app->request;
            $route = $controller . '/' . $action->id;
            $allowedWriteRoutes = ['site/login', 'site/logout', 'site/error', 'cotizacion/generar-pdf'];
            $demoMsg = 'Esta opción existe en la aplicación real, pero no está disponible en el modo demostración.';
            if (!$request->isGet && !$request->isHead && !in_array($route, $allowedWriteRoutes, true)) {
                if ($request->isAjax) {
                    Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
                    Yii::$app->response->statusCode = 200;
                    Yii::$app->response->data = [
                        'ok' => false,
                        'success' => false,
                        'message' => $demoMsg,
                        'error' => $demoMsg,
                    ];
                } else {
                    Yii::$app->session->setFlash('warning', $demoMsg);
                    Yii::$app->response->redirect($request->referrer ?: ['site/index']);
                }
                $event->isValid = false;
                return false;
            }
        }
        
        // Controladores de Operación Libre (Autorizados a nivel controlador por sus propias reglas RBAC)
        $operativos = ['site', 'pos', 'caja', 'inventario-service'];
        
        if (in_array($controller, $operativos)) {
            return true; // Pasar el filtro a reglas normales
        }
        
        // Si intenta entrar a módulos administrativos (críticos), exigir autenticación y rol admin
        if (Yii::$app->user->isGuest) {
            Yii::$app->user->loginRequired();
            $event->isValid = false;
            return false;
        }
        if (\common\models\Usuario::isAdmin()) {
            return true;
        }
        throw new \yii\web\ForbiddenHttpException('Acceso denegado. Este módulo está reservado exclusivamente para perfiles de nivel administrador.');
    },
    'params' => $params,
];
