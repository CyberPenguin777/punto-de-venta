<?php



namespace backend\models;

use Yii;
use yii\behaviors\TimestampBehavior; 
use yii\behaviors\BlameableBehavior; 
use yii\db\Expression;
/**
 * This is the model class for table "project".
 *
 * @property int $id
 * @property string $name
 * @property string $description
 * @property string $created_at
 * @property string $updated_at
 * @property int $created_by
 * @property int $updated_by
 *
 * @property ProjectUser[] $projectUsers
 * @property Task[] $tasks
 * @property User[] $users
 * @property \common\models\Usuario $createdBy
 * @property \common\models\Usuario $updatedBy
 */
class Project extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'project';
    }

    /**
     * {@inheritdoc}
     */
public function rules() 
{ 
return [ 
[['name', 'description'], 'required'], 
[['description'], 'string'], 
[['created_at', 'updated_at'], 'safe'], 
[['created_by', 'updated_by'], 'integer'], 
[['name'], 'string', 'max' => 255], 
]; 
} 
    
public function behaviors() 
{ 
return [ 
[ 
'class' => TimestampBehavior::className(), 
'createdAtAttribute' => 'created_at', 
'updatedAtAttribute' => 'updated_at', 
'value' => new Expression('NOW()'), 
], 
[ 

'class' => BlameableBehavior::className(), 
'createdByAttribute' => 'created_by', 
'updatedByAttribute' => 'updated_by', 
], 
]; 
} 

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Nombre del proyecto',
            'description' => 'Descripción',
            'created_at' => 'Creado en',
            'updated_at' => 'Actualizado en',
            'created_by' => 'Creado por',
            'updated_by' => 'Actualizado por',
        ];
    }

    /**
     * Gets query for [[ProjectUsers]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProjectUsers()
    {
        return $this->hasMany(ProjectUser::class, ['project_id' => 'id']);
    }

    /**
     * Gets query for [[Tasks]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTasks()
    {
        return $this->hasMany(Task::class, ['project_id' => 'id']);
    }

    /**
     * Gets query for [[Users]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('project_user', ['project_id' => 'id']);
    }

    /**
     * Gets query for [[CreatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(\common\models\Usuario::class, ['id' => 'created_by']);
    }

    /**
     * Gets query for [[UpdatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(\common\models\Usuario::class, ['id' => 'updated_by']);
    }
}
