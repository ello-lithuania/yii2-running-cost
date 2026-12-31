<?php
/**
 * Usage: php tests/run.php path/to/vendor
 */

use ello\runningcost\RunningCost;
use ello\runningcost\RunningCostColumn;
use ello\runningcost\RunningCostWidget;

error_reporting(E_ALL);
$vendor = $argv[1] ?? dirname(__DIR__) . '/vendor';
require $vendor . '/autoload.php';
require $vendor . '/yiisoft/yii2/Yii.php';
Yii::setAlias('@ello/runningcost', dirname(__DIR__) . '/src');
$assets = sys_get_temp_dir() . '/ello-' . uniqid();
mkdir($assets);
new yii\web\Application([
    'id' => 'test',
    'basePath' => __DIR__,
    'language' => 'en-US',
    'aliases' => ['@bower' => is_dir($vendor . '/bower-asset') ? $vendor . '/bower-asset' : $vendor . '/bower'],
    'components' => [
        'request' => ['cookieValidationKey' => 'test', 'url' => '/', 'scriptFile' => __FILE__, 'scriptUrl' => '/run.php'],
        'assetManager' => ['basePath' => $assets, 'baseUrl' => '/assets'],
    ],
]);

$failed = 0;
$count = 0;
$check = function (string $name, $expected, $actual) use (&$failed, &$count) {
    $count++;
    $same = is_float($expected) ? abs($expected - $actual) < 1e-6 : $expected === $actual;
    if (!$same) {
        $failed++;
        echo "FAIL $name: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
    }
};
$throws = function (callable $call) {
    try {
        $call();
    } catch (\InvalidArgumentException $e) {
        return true;
    }

    return false;
};
$result = function (string $html, string $name) {
    return preg_match('~<output data-result="' . $name . '">([^<]*)</output>~', $html, $m)
        ? str_replace(["\u{a0}", "\u{202f}"], ' ', html_entity_decode($m[1])) : null;
};

$cost = new RunningCost(1500, 2, 0.2);
$check('day energy', 3.0, $cost->dayKwh());
$check('day', 0.6, $cost->day());
$check('month', 18.25, $cost->month());
$check('year', 219.0, $cost->year());
$check('year energy', 1095.0, $cost->yearKwh());
$check('days a week', 156.4285714, (new RunningCost(1500, 2, 0.2, 5))->year());
$check('payback', 2.0, $cost->payback(new RunningCost(750, 2, 0.2), 219));
$check('no payback', null, $cost->payback($cost, 10));
$check('bad hours', true, $throws(function () { new RunningCost(1, 25, 1); }));
$check('bad days', true, $throws(function () { new RunningCost(1, 1, 1, 8); }));
$check('missing power', true, $throws(function () { new RunningCost(null, 1, 1); }));

$grid = function (array $column) {
    return yii\grid\GridView::widget([
        'dataProvider' => new yii\data\ArrayDataProvider(['allModels' => [
            ['name' => 'Heater', 'watts' => 1500, 'hours' => 2],
            ['name' => 'Unknown', 'watts' => null, 'hours' => 2],
        ]]),
        'layout' => '{items}',
        'columns' => ['name', $column + ['class' => RunningCostColumn::class, 'price' => 0.2, 'label' => 'Cost']],
    ]);
};
$table = $grid([]);
$check('column', true, strpos($table, '<td>Heater</td><td>219.00</td>') !== false);
$check('column without a value', true, strpos($table, '<td>Unknown</td><td><span class="not-set">') !== false);
$check('column header', true, strpos($table, '<th>Cost</th>') !== false);
$check('column by function', true, strpos($grid(['hours' => function ($model) { return $model['hours'] * 2; }]), '<td>438.00</td>') !== false);
$check('column by period', true, strpos($grid(['period' => 'dayKwh']), '<td>3.00</td>') !== false);
$badPeriod = false;
try {
    $grid(['period' => 'week']);
} catch (\Exception $e) {
    $badPeriod = true;
}
$check('column with a bad period', true, $badPeriod);

$html = RunningCostWidget::widget(['values' => ['watts' => 1500, 'hours' => 2]]);
$check('widget energy', '1,095.0', $result($html, 'energy'));
$check('widget day', '0.60 €', $result($html, 'day'));
$check('widget month', '18.25 €', $result($html, 'month'));
$check('widget year', '219.00 €', $result($html, 'year'));

$check('labels are translated', true, strpos($html, 'Galia, W') === false);
Yii::$app->language = 'lt-LT';
$check('Lithuanian labels', true, strpos(RunningCostWidget::widget(), 'Galia, W') !== false);
Yii::$app->language = 'en-US';
$check('own label is encoded', true, strpos(RunningCostWidget::widget(['labels' => ['watts' => '<b>']]), '&lt;b&gt;</label>') !== false);
$check('hidden field', true, strpos(RunningCostWidget::widget(['hidden' => ['watts']]), 'type="hidden"') !== false);
$check('invalid value', '–', $result(RunningCostWidget::widget(['values' => ['watts' => -1]]), 'energy'));
$unknown = false;
try {
    RunningCostWidget::widget(['values' => ['colour' => 1]]);
} catch (\Exception $e) {
    $unknown = strpos($e->getMessage(), 'Unknown field') !== false;
}
$check('unknown field', true, $unknown);
$check('script is registered', true, strpos(implode('', array_keys(Yii::$app->view->assetBundles)), 'RunningCostAsset') !== false);
$check('script is published', 1, count(glob($assets . '/*/running-cost.js')));

yii\helpers\FileHelper::removeDirectory($assets);
echo $failed ? "$failed of $count checks failed\n" : "$count checks passed\n";
exit($failed ? 1 : 0);
