<?php

namespace app\models;

use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string $content_type
 * @property int $version
 * @property string $status
 * @property string $pass_score_percent
 * @property string|null $award_title
 * @property int $award_points
 * @property string|null $video_url
 * @property string|null $expires_at
 */
class TrainingModule extends ActiveRecord
{
    public static function tableName()
    {
        return 'training_module';
    }

    public function rules()
    {
        return [
            [['title', 'status'], 'required'],
            [['description', 'award_title'], 'string'],
            [['title'], 'string', 'max' => 512],
            [['content_type'], 'string'],
            [['status'], 'string'],
            [['video_url'], 'string', 'max' => 2048],
            [['video_url'], 'url', 'defaultScheme' => 'https', 'enableIDN' => true, 'skipOnEmpty' => true],
            [['award_points', 'version'], 'integer'],
            [['pass_score_percent'], 'number'],
            [['expires_at'], 'safe'],
        ];
    }

    public function beforeSave($insert)
    {
        if ($this->content_type === null || $this->content_type === '') {
            $this->content_type = 'mixed';
        }
        return parent::beforeSave($insert);
    }

    /**
     * Active published module the user may open from the catalog (department + expiry rules).
     */
    public static function findActiveCatalogModuleForUser(int $id, User $user): ?self
    {
        $deptId = (int) ($user->department_id ?? 0);
        return static::find()
            ->where(['training_module.id' => $id, 'training_module.status' => 'active'])
            ->andWhere(new Expression('(training_module.expires_at IS NULL OR training_module.expires_at >= CURRENT_DATE)'))
            ->andWhere(new Expression("
                (
                    NOT EXISTS (SELECT 1 FROM training_module_department tmd WHERE tmd.module_id = training_module.id)
                    OR EXISTS (SELECT 1 FROM training_module_department tmd2 WHERE tmd2.module_id = training_module.id AND tmd2.department_id = :deptId)
                )
            ", [':deptId' => $deptId]))
            ->one();
    }

    public function getFileResources()
    {
        return $this->hasMany(TrainingContentAsset::class, ['module_id' => 'id'])
            ->where(['content_type' => TrainingContentAsset::TYPE_FILE])
            ->orderBy(['display_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getEnrolments()
    {
        return $this->hasMany(TrainingEnrolment::class, ['module_id' => 'id']);
    }

    public function getQuizQuestions()
    {
        return $this->hasMany(QuizQuestion::class, ['module_id' => 'id'])->orderBy(['display_order' => SORT_ASC, 'id' => SORT_ASC]);
    }
}
