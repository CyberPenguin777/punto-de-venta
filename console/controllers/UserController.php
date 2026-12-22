<?php

namespace console\controllers;

use yii\console\Controller;
use common\models\Usuario;
use Yii;

class UserController extends Controller
{
    public function actionCreateAdmin()
    {
        $usuario = new Usuario();
        $usuario->username         = 'admin';
        $usuario->nombres          = 'Admin';
        $usuario->email            = 'admin@ejemplo.com';
        $usuario->rol_id           = 2; // Administrador
        $usuario->activo           = 1;
        $usuario->status           = Usuario::STATUS_ACTIVE;
        $usuario->setPassword('admin123');
        $usuario->generateAuthKey();

        if ($usuario->save(false)) {
            echo "Admin created. ID: " . $usuario->id . "\n";
            $auth = Yii::$app->authManager;
            $role = $auth->getRole('SuperAdmin');
            if ($role) {
                $auth->assign($role, $usuario->id);
                echo "SuperAdmin role assigned.\n";
            }
        } else {
            print_r($usuario->getErrors());
        }
    }
}
