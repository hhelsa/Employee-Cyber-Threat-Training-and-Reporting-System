<?php

namespace app\commands;

use yii\console\Controller;
use yii\console\ExitCode;
use app\models\SimulationCampaign;

/**
 * Sends phishing simulation campaigns whose send time has passed.
 *
 * Run from cron / a scheduler, e.g. every 5 minutes:
 *   php yii simulation/send-due
 */
class SimulationController extends Controller
{
    public function actionSendDue(): int
    {
        $due = SimulationCampaign::find()
            ->where(['status' => SimulationCampaign::STATUS_SCHEDULED])
            ->andWhere(['<=', 'send_at', new \yii\db\Expression('CURRENT_TIMESTAMP')])
            ->all();

        foreach ($due as $campaign) {
            $sent = $campaign->send();
            $this->stdout("Campaign #{$campaign->id} \"{$campaign->name}\": sent {$sent} email(s).\n");
        }
        if (!$due) {
            $this->stdout("No campaigns due.\n");
        }
        return ExitCode::OK;
    }
}
