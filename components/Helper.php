<?php
namespace app\components;

use app\models\Department;
use app\models\User;

class Helper
{
   //getting user
    public static function getUser()
    {
        $q = User::find()->where(['id' => \Yii::$app->user->id])->one();
        if($q){
            return $q;
        }else{
            return null;
        }
    }

    //comparing user ids

    public static function isCurrentUser($id)
    {
        return $id === \Yii::$app->user->id;
    }

    public static function getDepartmentName($id)
    {
        $d = Department::find()->where(['id' => $id])->one();
        if($d){
            return $d->name;
        }else{
            return null;;
        }
    }

}