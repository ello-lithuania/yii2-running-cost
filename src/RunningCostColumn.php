<?php

namespace ello\runningcost;

use yii\base\InvalidConfigException;
use yii\grid\DataColumn;
use yii\helpers\ArrayHelper;

/**
 * A GridView column with the running cost of the appliance in the row.
 *
 * ```php
 * ['class' => RunningCostColumn::class, 'watts' => 'power', 'hours' => 2, 'price' => 0.22]
 * ```
 */
class RunningCostColumn extends DataColumn
{
    /** @var string|\Closure|int|float attribute name, function ($model, $key) or a fixed number */
    public $watts = 'watts';
    /** @var string|\Closure|int|float hours a day: attribute name, function or a fixed number */
    public $hours = 'hours';
    /** @var string|\Closure|int|float days a week: attribute name, function or a fixed number */
    public $days = 7;
    /** @var string|\Closure|int|float price of one kWh: attribute name, function or a fixed number */
    public $price;
    /** @var string "day", "month", "year", "dayKwh" or "yearKwh" */
    public $period = 'year';
    /** @var string|array */
    public $format = ['decimal', 2];

    public function init()
    {
        parent::init();
        if ($this->price === null) {
            throw new InvalidConfigException('The "price" property must be set.');
        }
        if (!in_array($this->period, ['day', 'month', 'year', 'dayKwh', 'yearKwh'], true)) {
            throw new InvalidConfigException("Unknown period: $this->period");
        }
    }

    /**
     * {@inheritdoc}
     * @return float|null null when a value of the row is missing or out of range
     */
    public function getDataCellValue($model, $key, $index)
    {
        try {
            $cost = new RunningCost(
                $this->resolve($this->watts, $model, $key),
                $this->resolve($this->hours, $model, $key),
                $this->resolve($this->price, $model, $key),
                $this->resolve($this->days, $model, $key)
            );
        } catch (\InvalidArgumentException $e) {
            return null;
        }

        return $cost->{$this->period}();
    }

    /**
     * @param mixed $source
     * @param mixed $model
     * @param mixed $key
     * @return mixed
     */
    private function resolve($source, $model, $key)
    {
        if ($source instanceof \Closure) {
            return $source($model, $key);
        }

        return is_int($source) || is_float($source) ? $source : ArrayHelper::getValue($model, $source);
    }
}
