<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Bootstrap Icons, served from Composer (npm-asset/bootstrap-icons) instead of a CDN,
 * so the app also works offline (e.g. during a demo without internet).
 */
class BootstrapIconsAsset extends AssetBundle
{
    public $sourcePath = '@npm/bootstrap-icons/font';
    public $css = ['bootstrap-icons.min.css'];
    public $publishOptions = [
        'only' => ['bootstrap-icons.min.css', 'fonts/*'],
    ];
}
