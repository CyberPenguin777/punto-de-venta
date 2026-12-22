<?php

namespace backend\models;

use Yii;
use yii\helpers\ArrayHelper;
use yii\behaviors\TimestampBehavior; 
use yii\behaviors\BlameableBehavior; 
use yii\db\Expression; 
/**
 * This is the model class for table "task".
 *
 * @property int $id
 * @property string $name
 * @property string $description
 * @property int $project_id
 * @property int $status_id
 * @property string $created_at
 * @property string $updated_at
 * @property int $created_by
 * @property int $updated_by
 *
 * @property Project $project
 * @property Status $status
 * @property Status $status0
 * @property \common\models\Usuario $createdBy
 * @property \common\models\Usuario $updatedBy
 */
class Task extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'task';
    }

    /**
     * {@inheritdoc}
     */
public function rules() 
{ 
return [ 
[['name', 'description', 'project_id', 'status_id'], 
'required'], 
[['description'], 'string'], 
[['project_id', 'status_id', 'created_by', 'updated_by'], 
'integer'], 
[['created_at', 'updated_at'], 'safe'], 
[['name'], 'string', 'max' => 255], 
[['project_id'], 'exist', 'skipOnError' => true, 
'targetClass' => Project::className(), 'targetAttribute' => 
['project_id' => 'id']], 
[['status_id'], 'exist', 'skipOnError' => true, 
'targetClass' => Status::className(), 'targetAttribute' => 
['status_id' => 'id']], 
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
            'name' => 'Nombre',
            'description' => 'Descripción',
            'project_id' => 'ID de proyecto',
            'status_id' => 'ID de estado',
            'created_at' => 'Creado en',
            'updated_at' => 'Actualizado en',
            'created_by' => 'Creado por',
            'updated_by' => 'Actualizado por',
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
     * Gets query for [[Status]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getStatus()
    {
        return $this->hasOne(Status::class, ['id' => 'status_id']);
    }

    /**
     * Gets query for [[Status0]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getStatus0()
    {
        return $this->hasOne(Status::class, ['id' => 'status_id']);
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
        /**
     * Obtiene la lista de estados para el menú desplegable
     */
    public function getStatusesList() 
    { 
        $statuses = Status::find()->all(); 
        $statusesList = ArrayHelper::map($statuses, 'id', 'description'); 
        return $statusesList; 
    }

    /**
     * Obtiene la lista de proyectos para el menú desplegable
     */
    public function getProjectsList() 
    { 
        $projects = Project::find()->all(); 
        $projectsList = ArrayHelper::map($projects, 'id', 'name'); 
        return $projectsList; 
    }

    public function loadProject($project_id) 
    { 
        if (($model = Project::findOne($project_id)) !== null) { 
            return $model; 
        } else { 
            throw new \yii\web\ForbiddenHttpException('Debe seleccionar un proyecto válido.'); 
        } 
    }
}
