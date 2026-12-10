<?php

use yii\helpers\Url;

class LoginCest
{
    public function ensureLoginPageLoads(AcceptanceTester $I)
    {
        $I->amOnPage(Url::toRoute('/site/login'));
        $I->see('Sign in', 'h1');
        $I->seeElement('form#login-form');
    }
}
