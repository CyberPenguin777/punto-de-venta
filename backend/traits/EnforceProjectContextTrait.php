<?php
namespace backend\traits;

use backend\models\Project;
use yii\web\ForbiddenHttpException;


trait EnforceProjectContextTrait
{
    public function loadProject($project_id)
    {
        if (($model = Project::findOne($project_id)) !== null) {
            return $model;
        } else {
            throw new ForbiddenHttpException('Seleccione un proyecto válido.');
        }
    }
}