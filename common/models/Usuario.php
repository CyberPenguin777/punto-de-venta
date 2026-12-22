<?php

namespace common\models;

use Yii;
use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * Modelo unificado de Usuario.
 * Combina la autenticación de Yii2 (IdentityInterface) con los datos
 * de negocio de la Punto de venta (roles, caja, ventas, etc.).
 *
 * @property int $id
 * @property int $rol_id
 * @property string $username
 * @property string $password_hash
 * @property-read string $nombre_completo Calculado automáticamente desde nombres + apellidos
 * @property string $nombres
 * @property string|null $apellido_paterno
 * @property string|null $apellido_materno
 * @property string|null $dni
 * @property string|null $email
 * @property int|null $activo
 * @property string|null $fecha_registro
 * @property string $auth_key
 * @property string|null $password_reset_token
 * @property string|null $verification_token
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Compra[] $compras
 * @property MovimientoInventario[] $movimientoInventarios
 * @property Rol $rol
 * @property SesionCaja[] $sesionCajas
 * @property Venta[] $ventas
 */
class Usuario extends ActiveRecord implements IdentityInterface
{
    public const STATUS_DELETED  = 0;
    public const STATUS_INACTIVE = 9;
    public const STATUS_ACTIVE   = 10;

    /** Propiedad virtual para capturar la contraseña en texto plano (solo en formularios) */
    public $password;
    public $password_repeat;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'usuario';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * Propiedad virtual: apellidos concatenados.
     */
    public function getApellidos()
    {
        return trim(($this->apellido_paterno ?? '') . ' ' . ($this->apellido_materno ?? ''));
    }

    /**
     * Propiedad virtual: nombre completo (nombres + apellido paterno + apellido materno).
     * Reemplaza la columna de BD eliminada; toda lectura de $model->nombre_completo
     * sigue funcionando sin cambios en el resto del código.
     *
     * Nota: Yii2 resuelve $model->nombre_completo buscando getNombre_completo() (literal).
     */
    public function getNombre_completo()
    {
        return trim(($this->nombres ?? '') . ' ' . $this->getApellidos());
    }

    /**
     * Alias camelCase del mismo getter (para llamadas directas en PHP como ->getNombreCompleto()).
     */
    public function getNombreCompleto()
    {
        return $this->getNombre_completo();
    }

    // =========================================================================
    // IdentityInterface — Requeridos por Yii2 para autenticación
    // =========================================================================

    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        throw new NotSupportedException('"findIdentityByAccessToken" no está implementado.');
    }

    /**
     * {@inheritdoc}
     */
    public function getId()
    {
        return $this->getPrimaryKey();
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * {@inheritdoc}
     */
    public function validateAuthKey($authKey)
    {
        return $this->getAuthKey() === $authKey;
    }

    // =========================================================================
    // Métodos de búsqueda
    // =========================================================================

    /**
     * Busca un usuario activo por su nombre de usuario.
     */
    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Busca un usuario activo por su correo electrónico.
     */
    public static function findByEmail($email)
    {
        return static::findOne(['email' => $email, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Busca un usuario por su token de restablecimiento de contraseña.
     */
    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }
        return static::findOne([
            'password_reset_token' => $token,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    /**
     * Busca un usuario por su token de verificación de correo.
     */
    public static function findByVerificationToken($token)
    {
        return static::findOne([
            'verification_token' => $token,
            'status' => self::STATUS_INACTIVE,
        ]);
    }

    /**
     * Verifica si el token de restablecimiento de contraseña es válido.
     */
    public static function isPasswordResetTokenValid($token)
    {
        if (empty($token)) {
            return false;
        }
        $timestamp = (int) substr($token, strrpos($token, '_') + 1);
        $expire    = Yii::$app->params['user.passwordResetTokenExpire'];
        return $timestamp + $expire >= time();
    }

    // =========================================================================
    // Métodos de seguridad
    // =========================================================================

    /**
     * Valida la contraseña del usuario.
     */
    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    /**
     * Genera el hash de la contraseña y lo asigna al modelo.
     */
    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    /**
     * Genera el auth_key aleatorio.
     */
    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }

    /**
     * Genera un nuevo token de restablecimiento de contraseña.
     */
    public function generatePasswordResetToken()
    {
        $this->password_reset_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Genera un token de verificación de email.
     */
    public function generateEmailVerificationToken()
    {
        $this->verification_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Elimina el token de restablecimiento de contraseña.
     */
    public function removePasswordResetToken()
    {
        $this->password_reset_token = null;
    }

    // =========================================================================
    // Validación de fortaleza de contraseña
    // =========================================================================

    /**
     * Valida que la contraseña no contenga secuencias comunes ni años.
     */
    public function validateStrongPassword($attribute, $params)
    {
        $password = $this->$attribute;
        if (empty($password)) {
            return;
        }

        $sequences = ['012','123','234','345','456','567','678','789','987','876','765','654','543','432','321','210'];
        foreach ($sequences as $s) {
            if (strpos($password, $s) !== false) {
                $this->addError($attribute, 'La contraseña no puede contener secuencias comunes (como "' . $s . '").');
                return;
            }
        }

        if (preg_match_all('/\d{4}/', $password, $matches)) {
            foreach ($matches[0] as $year) {
                $y = (int)$year;
                if ($y >= 1900 && $y <= 2099) {
                    $this->addError($attribute, 'Por seguridad, la contraseña no puede contener años (como "' . $y . '").');
                    return;
                }
            }
        }
    }

    // =========================================================================
    // Reglas de validación
    // =========================================================================

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            // Campos de negocio básicos
            [['dni', 'email', 'apellido_materno'], 'default', 'value' => null],
            [['activo'], 'default', 'value' => 1],
            [['rol_id', 'activo'], 'integer'],
            [['fecha_registro'], 'safe'],
            [['username'], 'string', 'max' => 50],
            [['password_hash'], 'string', 'max' => 255],
            [['nombre_completo', 'email'], 'string', 'max' => 100],
            [['dni'], 'string', 'max' => 15],
            [['nombres', 'apellido_paterno', 'apellido_materno'], 'string', 'max' => 255],
            [['username'], 'unique', 'message' => 'Este usuario ya está registrado en el sistema.'],
            [['dni'], 'unique'],
            [['email'], 'email', 'message' => 'El formato del correo electrónico no es válido.'],
            [['email'], 'unique', 'message' => 'Este correo ya está registrado en el sistema.'],
            [['nombres', 'apellido_paterno', 'apellido_materno'], 'match', 'pattern' => '/^[^0-9]*$/', 'message' => 'Este campo no puede contener números.'],
            ['username', 'match', 'pattern' => '/[a-zA-Z]/', 'message' => 'El usuario de acceso debe contener al menos una letra.'],

            // Campos requeridos
            [['rol_id', 'username', 'password_hash'], 'required'],
            [['nombres', 'apellido_paterno', 'username', 'email'], 'required'],

            // Relación a tabla Rol
            [['rol_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rol::class, 'targetAttribute' => ['rol_id' => 'id']],

            // Estado del usuario (herencia de tabla user)
            ['status', 'default', 'value' => self::STATUS_INACTIVE],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED]],

            // Validaciones de contraseña (campos virtuales para formularios)
            [['password', 'password_repeat'], 'safe'],
            [['password', 'password_repeat'], 'required',
                'when'       => function($model) { return $model->isNewRecord; },
                'whenClient' => "function (attribute, value) { return " . ($this->isNewRecord ? "true" : "false") . "; }",
                'message'    => 'Este campo es obligatorio.',
            ],
            ['password', 'string', 'min' => 8, 'tooShort' => 'La contraseña debe tener al menos 8 caracteres.'],
            ['password', 'match', 'pattern' => '/[A-Z]/', 'message' => 'La contraseña debe contener al menos una letra mayúscula.'],
            ['password', 'match', 'pattern' => '/[0-9]/', 'message' => 'La contraseña debe contener al menos un número.'],
            ['password', 'validateStrongPassword'],
            ['password_repeat', 'compare', 'compareAttribute' => 'password', 'message' => 'Las contraseñas no coinciden.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id'              => 'ID',
            'rol_id'          => 'Rol',
            'username'        => 'Nombre de usuario',
            'password_hash'   => 'Contraseña (hash)',
            'nombres'         => 'Nombres',
            'apellido_paterno'=> 'Apellido paterno',
            'apellido_materno'=> 'Apellido materno',
            'dni'             => 'DNI',
            'email'           => 'Correo electrónico',
            'activo'          => 'Activo',
            'status'          => 'Estado',
            'fecha_registro'  => 'Fecha de registro',
            'created_at'      => 'Creado en',
            'updated_at'      => 'Actualizado en',
            'password'        => 'Contraseña',
            'password_repeat' => 'Repetir contraseña',
        ];
    }

    // =========================================================================
    // Helpers de negocio
    // =========================================================================

    /**
     * Retorna el ID del usuario actualmente logueado, directamente desde la sesión.
     * Como ahora 'usuario' es la tabla de identidad, Yii::$app->user->id ya apunta al ID correcto.
     */
    public static function getLoggedId()
    {
        if (\Yii::$app->user->isGuest) return null;
        return \Yii::$app->user->id;
    }

    /**
     * Verifica si el usuario actual tiene permisos de administrador.
     */
    public static function isAdmin()
    {
        if (\Yii::$app->user->isGuest) return false;
        $u = static::findOne(\Yii::$app->user->id);
        if (!$u || !$u->rol) return false;
        return in_array($u->rol->nombre, ['Administrador', 'SuperAdmin', 'Admin']);
    }

    // =========================================================================
    // Relaciones ActiveRecord con el negocio
    // =========================================================================

    /**
     * Gets query for [[Rol]].
     */
    public function getRol()
    {
        return $this->hasOne(Rol::class, ['id' => 'rol_id']);
    }

    /**
     * Gets query for [[Compras]].
     */
    public function getCompras()
    {
        return $this->hasMany(Compra::class, ['usuario_id' => 'id']);
    }

    /**
     * Gets query for [[MovimientoInventarios]].
     */
    public function getMovimientoInventarios()
    {
        return $this->hasMany(MovimientoInventario::class, ['usuario_id' => 'id']);
    }

    /**
     * Gets query for [[SesionCajas]].
     */
    public function getSesionCajas()
    {
        return $this->hasMany(SesionCaja::class, ['usuario_id' => 'id']);
    }

    /**
     * Gets query for [[Ventas]].
     */
    public function getVentas()
    {
        return $this->hasMany(Venta::class, ['usuario_id' => 'id']);
    }
}
