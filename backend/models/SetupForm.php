<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use common\models\Rol;
use common\models\Usuario;

/**
 * Setup form for first admin creation
 */
class SetupForm extends Model
{
    public $username;
    public $nombres;
    public $apellido_paterno;
    public $apellido_materno;
    public $email;
    public $password;
    public $password_repeat;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $minLength = Yii::$app->params['user.passwordMinLength'] ?? 6;
        return [
            [['username', 'nombres', 'apellido_paterno', 'email', 'password', 'password_repeat'], 'required'],
            [['username', 'nombres', 'apellido_paterno', 'apellido_materno', 'email'], 'string', 'max' => 255],
            ['email', 'email'],
            ['password', 'string', 'min' => $minLength],
            ['password_repeat', 'compare', 'compareAttribute' => 'password', 'message' => 'Las contraseñas no coinciden.'],
            ['username', 'match', 'pattern' => '/[a-zA-Z]/', 'message' => 'El usuario debe contener al menos una letra.'],
            [['nombres', 'apellido_paterno', 'apellido_materno'], 'match', 'pattern' => '/^[^0-9]*$/', 'message' => 'Este campo no puede contener números.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'username'         => 'Nombre de usuario (para entrar al sistema)',
            'nombres'          => 'Nombres',
            'apellido_paterno' => 'Apellido paterno',
            'apellido_materno' => 'Apellido materno',
            'email'            => 'Correo electrónico',
            'password'         => 'Contraseña de acceso',
            'password_repeat'  => 'Repetir contraseña',
        ];
    }

    /**
     * Inicializa la base de datos con el primer administrador en la tabla unificada `usuario`.
     */
    public function setup()
    {
        if (!$this->validate()) {
            return false;
        }

        // Buscar el rol de Administrador en la tabla rol
        $rolAdmin = Rol::find()->where(['like', 'nombre', 'Administrador'])->one();
        $rolId    = $rolAdmin ? $rolAdmin->id : 2;

        $usuario = new Usuario();
        $usuario->username         = $this->username;
        $usuario->nombres          = $this->nombres;
        $usuario->apellido_paterno = $this->apellido_paterno;
        $usuario->apellido_materno = $this->apellido_materno;
        $usuario->email            = $this->email;
        $usuario->rol_id           = $rolId;
        $usuario->activo           = 1;
        $usuario->status           = Usuario::STATUS_ACTIVE;
        $usuario->fecha_registro   = date('Y-m-d H:i:s');

        // Usar los atributos virtuales para que pase la validación del modelo
        $usuario->password        = $this->password;
        $usuario->password_repeat = $this->password_repeat;

        $usuario->setPassword($this->password);
        $usuario->generateAuthKey();

        if (!$usuario->validate()) {
            $this->addErrors($usuario->getErrors());
            return false;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            if (!$usuario->save(false)) {
                throw new \Exception("Error al guardar en tabla 'usuario'.");
            }

            // Asignar rol en RBAC para que funcione AccessControl de Yii2
            if (Yii::$app->authManager) {
                try {
                    $auth = Yii::$app->authManager;
                    $role = $auth->getRole('SuperAdmin') ?: $auth->getRole('Administrador') ?: $auth->getRole('admin');
                    if ($role) {
                        $auth->assign($role, $usuario->id);
                    }
                } catch (\Exception $e) {
                    // Ignoramos errores menores de RBAC si no está inicializado
                }
            }

            $transaction->commit();
            return true;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error("Error en setup inicial: " . $e->getMessage());
            $this->addError('username', 'Error al inicializar la base de datos: ' . $e->getMessage());
            return false;
        }
    }
}
