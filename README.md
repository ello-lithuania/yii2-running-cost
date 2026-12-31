# yii2-running-cost

Shows what the electricity of a household appliance costs. Useful for shops, energy blogs and admin panels.

- `RunningCostWidget` – a small calculator for your page. The first result comes from the server, then a short script without jQuery updates it while the visitor types.
- `RunningCostColumn` – a `GridView` column that calculates the cost from the power and hours in each row.
- `RunningCost` – the calculations: energy, cost a day, month and year, and the time in which a more efficient appliance pays off.
- English and Lithuanian labels, every label can be replaced.

## Installation

The package is installed from GitHub, so add the repository to your `composer.json` first:

```
composer config repositories.running-cost vcs https://github.com/ello-lithuania/yii2-running-cost
composer require ello-lithuania/yii2-running-cost
```

It needs PHP 7.4 or newer and Yii 2.0.14 or newer.

## Widget

```php
use ello\runningcost\RunningCostWidget;

echo RunningCostWidget::widget([
    'values' => ['watts' => 1500, 'hours' => 2, 'price' => 0.22],
    'hidden' => ['days'],
    'currency' => '€',
]);
```

Fields: `watts`, `hours` (a day), `days` (a week) and `price` (of one kWh).

## GridView column

```php
use ello\runningcost\RunningCostColumn;

echo GridView::widget([
    'dataProvider' => $dataProvider,
    'columns' => [
        'name',
        [
            'class' => RunningCostColumn::class,
            'label' => 'Cost a year',
            'watts' => 'power',   // attribute of the model
            'hours' => 2,         // or a fixed number, or a function
            'price' => 0.22,
            'period' => 'year',   // day, month, year, dayKwh or yearKwh
        ],
    ],
]);
```

A row with a missing or impossible value shows "(not set)".

## Calculations

```php
use ello\runningcost\RunningCost;

$old = new RunningCost(1500, 2, 0.2);   // watts, hours a day, price of one kWh
$old->day();                            // 0.6
$old->month();                          // 18.25
$old->year();                           // 219.0

$new = new RunningCost(750, 2, 0.2);
$old->payback($new, 219);               // 2.0 years
```

A year has 365 days and a month is a twelfth of it.

## About

The extension is maintained by [buiciai.lt](https://buiciai.lt/), a Lithuanian homeware shop. Yearly costs of common appliances are listed in its [table of appliance running costs](https://buiciai.lt/kiek-kainuoja-prietaisu-elektra/) (in Lithuanian).

Licence: MIT. Tests: `php tests/run.php path/to/vendor`.
