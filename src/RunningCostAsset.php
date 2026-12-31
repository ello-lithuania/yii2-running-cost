<?php

namespace ello\runningcost;

use yii\web\AssetBundle;

/**
 * The script that recalculates the results while the visitor types. It needs no jQuery.
 */
class RunningCostAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/assets';
    public $js = ['running-cost.js'];
}
