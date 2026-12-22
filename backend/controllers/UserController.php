<?php

namespace backend\controllers;

use common\models\Usuario;
use Yii;
use yii\web\Controller;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\web\ForbiddenHttpException;

class UserController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['index', 'view'],
                        'allow'   => true,
                        'roles'   => ['Administrador', 'SuperAdmin'],
                    ],
                    [
                        'actions' => ['create', 'delete'],
                        'allow'   => true,
                        'roles'   => ['Administrador', 'SuperAdmin'],
                    ],
                    [
                        'actions' => ['update', 'cambiar-password'],
                        'allow'   => true,
                        'roles'   => ['@'],
                    ],
                    [
                        'actions' => ['cambiar-logo', 'actualizar-config'],
                        'allow'   => true,
                        'roles'   => ['Administrador', 'SuperAdmin'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Valida la fortaleza de la contraseña.
     */
    private function isPasswordStrong($password)
    {
        if (strlen($password) < 8) return false;
        if (!preg_match('/[A-Z]/', $password)) return false;
        if (!preg_match('/[0-9]/', $password)) return false;
        return true;
    }

    /**
     * Finds the Usuario model based on its primary key value.
     */
    protected function findModel($id)
    {
        if (($model = Usuario::findOne(['id' => $id])) !== null) {
            return $model;
        }
        throw new \yii\web\NotFoundHttpException('Página no encontrada.');
    }

    /**
     * Lists all Usuario models.
     */
    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query'      => Usuario::find(),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new Usuario model.
     */
    public function actionCreate()
    {
        $model = new Usuario();
        $model->status = Usuario::STATUS_ACTIVE;
        $model->activo  = 1;

        if ($model->load(Yii::$app->request->post())) {
            // SEGURIDAD: Validar contraseña del administrador que crea
            $adminPass = Yii::$app->request->post('admin_password_confirm');
            if (empty($adminPass) || !Yii::$app->user->identity->validatePassword($adminPass)) {
                $model->addError('username', 'Seguridad: contraseña de administrador incorrecta o no proporcionada.');
                return $this->render('create', ['model' => $model]);
            }

            if ($model->validate()) {
                if (!empty($model->password)) {
                    $model->setPassword($model->password);
                    $model->generateAuthKey();
                }
                // Asignar rol de tabla rol por defecto si no se especificó
                if (empty($model->rol_id)) {
                    $model->rol_id = 3; // Cajero por defecto
                }
                if ($model->save(false)) {
                    // Roles RBAC
                    $auth     = Yii::$app->authManager;
                    $roleName = Yii::$app->request->post('Role');
                    if ($roleName) {
                        $auth->revokeAll($model->id);
                        $role = $auth->getRole($roleName);
                        if ($role) $auth->assign($role, $model->id);
                    }
                    // Sincronizar rol_id en tabla usuario a partir del RBAC
                    $dbRole = \common\models\Rol::find()->where(['like', 'nombre', $roleName])->one();
                    if ($dbRole) {
                        $model->rol_id = $dbRole->id;
                        $model->save(false);
                    }
                    return $this->redirect(['index']);
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Usuario model.
     * Los administradores pueden editar cualquier perfil. Otros solo el propio.
     */
    public function actionUpdate($id)
    {
        $currentUserId = Yii::$app->user->id;
        $isSuperAdmin  = Yii::$app->user->can('SuperAdmin');
        $isAdmin       = Yii::$app->user->can('Administrador') || $isSuperAdmin;

        $auth         = Yii::$app->authManager;
        $targetRoles  = $auth->getRolesByUser($id);
        $isTargetAdmin = isset($targetRoles['Administrador']) || isset($targetRoles['SuperAdmin']);

        // Seguridad: Un Admin no puede editar a otro Admin (solo SuperAdmin puede)
        if ($isAdmin && !$isSuperAdmin && $isTargetAdmin && $id != $currentUserId) {
            throw new ForbiddenHttpException('No tienes permiso de jerarquía para editar a otro administrador.');
        }

        if (!$isAdmin && $id != $currentUserId) {
            throw new ForbiddenHttpException('No tienes permiso para editar otros perfiles.');
        }

        $model       = $this->findModel($id);
        $oldPassword = $model->password_hash;
        $oldUsername = $model->username; // Inmutable
        $oldNombres  = $model->nombres;
        $oldPaterno  = $model->apellido_paterno;
        $oldMaterno  = $model->apellido_materno;

        if ($model->load(Yii::$app->request->post())) {
            // SEGURIDAD: Si NO es administrador/superadmin, restaurar el nombre real original para evitar alteraciones no autorizadas
            if (!$isAdmin) {
                $model->nombres = $oldNombres;
                $model->apellido_paterno = $oldPaterno;
                $model->apellido_materno = $oldMaterno;
            }
            // SEGURIDAD: Siempre requerimos la contraseña del usuario logueado para autorizar cambios en cualquier perfil
            $confirmPass = Yii::$app->request->post('admin_password_confirm');
            if (empty($confirmPass) || !Yii::$app->user->identity->validatePassword($confirmPass)) {
                $model->addError('username', 'Seguridad: contraseña de confirmación incorrecta o no proporcionada.');
                return $this->render('update', ['model' => $model]);
            }

            $model->username = $oldUsername; // Asegurar inmutabilidad

            $post = Yii::$app->request->post('Usuario');

            // SEGURIDAD: Si editamos a OTRO, ignoramos cualquier intento de cambio de password
            if ($id != $currentUserId) {
                unset($post['password'], $post['password_repeat']);
            }

            // Asignar al modelo para la validación virtual
            $model->password        = $post['password'] ?? null;
            $model->password_repeat = $post['password_repeat'] ?? null;

            if ($model->validate()) {
                if (!empty($model->password)) {
                    $model->setPassword($model->password);
                } else {
                    $model->password_hash = $oldPassword;
                }
                if ($model->save(false)) {
                    // ACTUALIZAR ROL (Solo si es Administrador quien edita y NO es su propio perfil)
                    if ($isAdmin && $id != $currentUserId) {
                        $roleName = Yii::$app->request->post('Role');
                        if ($roleName) {
                            $auth->revokeAll($model->id);
                            $role = $auth->getRole($roleName);
                            if ($role) $auth->assign($role, $model->id);
                        }
                        // Sincronizar rol_id en tabla usuario
                        $dbRole = \common\models\Rol::find()->where(['like', 'nombre', $roleName])->one();
                        if ($dbRole) {
                            $model->rol_id = $dbRole->id;
                            $model->save(false);
                        }
                    }

                    Yii::$app->session->setFlash('success', 'Perfil actualizado correctamente.');
                    return $this->redirect(['index']);
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Toggles an existing Usuario model status (Activate/Deactivate).
     */
    public function actionDelete($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $adminPassword = Yii::$app->request->post('confirm_password');
        if (empty($adminPassword) || !Yii::$app->user->identity->validatePassword($adminPassword)) {
            return ['success' => false, 'message' => 'Contraseña de administrador incorrecta.'];
        }

        if ($id == Yii::$app->user->id) {
            return ['success' => false, 'message' => 'No puedes desactivar tu propia cuenta.'];
        }

        $model = $this->findModel($id);
        $isDeactivating = ($model->status === Usuario::STATUS_ACTIVE);

        // Si vamos a desactivar, verificamos si tiene caja abierta
        if ($isDeactivating) {
            $hasOpenSession = \common\models\SesionCaja::find()
                ->where(['usuario_id' => $id, 'estado' => \common\models\SesionCaja::ESTADO_ABIERTA])
                ->exists();

            if ($hasOpenSession) {
                return ['success' => false, 'message' => 'No se puede desactivar al usuario porque tiene una SESIÓN DE CAJA ABIERTA. Debe realizar el cierre primero para evitar descuadres.'];
            }
        }

        // Toggles status en ambos campos: status (Yii2) y activo (negocio)
        if ($isDeactivating) {
            $model->status = Usuario::STATUS_INACTIVE;
            $model->activo = 0;
        } else {
            $model->status = Usuario::STATUS_ACTIVE;
            $model->activo = 1;
        }

        if ($model->save(false)) {
            $msg = $isDeactivating ? 'Usuario desactivado correctamente.' : 'Usuario activado correctamente.';
            return ['success' => true, 'message' => $msg];
        }

        return ['success' => false, 'message' => 'Error al intentar cambiar el estado del usuario.'];
    }

    /**
     * Acción AJAX para que cualquier usuario cambie su propia contraseña.
     */
    public function actionCambiarPassword()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return ['success' => false, 'message' => 'Método no permitido.'];
        }

        $id    = Yii::$app->user->id;
        $model = $this->findModel($id);

        $currentPass = Yii::$app->request->post('current_password');
        $newPass     = Yii::$app->request->post('new_password');
        $repeatPass  = Yii::$app->request->post('repeat_password');

        // 1. Validar contraseña actual
        if (!$model->validatePassword($currentPass)) {
            return ['success' => false, 'message' => 'La contraseña actual es incorrecta.'];
        }

        // 2. Validar que la nueva y repetición coincidan
        if (empty($newPass) || $newPass !== $repeatPass) {
            return ['success' => false, 'message' => 'Las nuevas contraseñas no coinciden o están vacías.'];
        }

        // 3. Validar fortaleza
        if (!$this->isPasswordStrong($newPass)) {
            return ['success' => false, 'message' => 'La nueva contraseña no cumple con los requisitos mínimos de seguridad (8 caracteres, 1 mayúscula y 1 número).'];
        }

        // 4. Guardar
        $model->setPassword($newPass);
        if ($model->save(false)) {
            return ['success' => true, 'message' => 'Contraseña actualizada correctamente.'];
        }

        return ['success' => false, 'message' => 'No se pudo guardar la nueva contraseña.'];
    }

    /**
     * Acción unificada para actualizar datos y logotipo de la empresa.
     */
    public function actionActualizarConfig()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return ['success' => false, 'message' => 'Método no permitido.'];
        }

        $post       = Yii::$app->request->post();
        $password   = $post['password'] ?? '';
        $base64Image = $post['image'] ?? null;

        if (empty($password)) {
            return ['success' => false, 'message' => 'La contraseña es obligatoria para confirmar cambios.'];
        }

        $user = Yii::$app->user->identity;
        if (!$user->validatePassword($password)) {
            return ['success' => false, 'message' => 'La contraseña de confirmación es incorrecta.'];
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $fields = [
                'empresa_nombre'           => $post['nombre'] ?? '',
                'empresa_direccion'        => $post['direccion'] ?? '',
                'empresa_telefono'         => $post['telefono'] ?? '',
                'empresa_rfc'              => $post['rfc'] ?? '',
                'empresa_mostrar_direccion'=> $post['mostrar_direccion'] ?? '0',
                'empresa_mostrar_telefono' => $post['mostrar_telefono'] ?? '0',
                'empresa_mostrar_rfc'      => $post['mostrar_rfc'] ?? '0',
            ];

            foreach ($fields as $clave => $valor) {
                \common\models\Configuracion::set($clave, $valor);
            }

            if (!empty($base64Image)) {
                if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
                    $base64Image = substr($base64Image, strpos($base64Image, ',') + 1);
                    $data = base64_decode($base64Image);

                    if ($data === false) {
                        throw new \Exception('La decodificación de la imagen falló.');
                    }

                    $path = Yii::getAlias('@backend/web/img/logos/');
                    if (!is_dir($path)) {
                        mkdir($path, 0777, true);
                    }

                    file_put_contents($path . 'logo_transparent.png', $data);
                }
            }

            $transaction->commit();
            return ['success' => true, 'message' => 'Configuración actualizada correctamente.'];

        } catch (\Exception $e) {
            $transaction->rollBack();
            return ['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()];
        }
    }
}
