<?php

namespace backend\models;

use Yii;
use common\models\Usuario;
use backend\models\Role;
use yii\helpers\ArrayHelper;
/**
 * This is the model class for table "project_user".
 *
 * @property int $project_id
 * @property int $user_id
 * @property int $role_id
 *
 * @property Project $project
 * @property Role $role
 * @property Usuario $user
 */
class ProjectUser extends \yii\db\ActiveRecord
{

public $userEmail;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'project_user';
    }

    /**
     * {@inheritdoc}
     */
public function rules()
{
    return [
        [['project_id', 'userEmail', 'role_id'], 'required'],
        [['userEmail'], 'email'],
        [['project_id', 'user_id', 'role_id'], 'integer'],
        [['project_id', 'user_id'], 'unique', 'targetAttribute' => ['project_id', 'user_id']],
        [['project_id'], 'exist', 'skipOnError' => true, 'targetClass' => Project::className(), 'targetAttribute' => ['project_id' => 'id']],
        [['role_id'], 'exist', 'skipOnError' => true, 'targetClass' => Role::className(), 'targetAttribute' => ['role_id' => 'id']],
        [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['user_id' => 'id']],
    ];
}

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'project_id' => 'ID de proyecto',
            'user_id' => 'ID de usuario',
            'role_id' => 'ID de rol',
            'userEmail' => 'Correo electrónico del usuario',
        ];
    }

    /**
     * Gets query for [[Project]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    /**
     * Gets query for [[Role]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRole()
    {
        return $this->hasOne(Role::class, ['id' => 'role_id']);
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(Usuario::class, ['id' => 'user_id']);
    }
    public function getRolesList()
{
    $roles = Role::find()->all();

    $rolesList = ArrayHelper::map($roles, 'id', 'name');

    return $rolesList;
}
}
