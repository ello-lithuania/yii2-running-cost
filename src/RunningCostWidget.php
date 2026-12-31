<?php

namespace ello\runningcost;

use Yii;
use yii\base\InvalidConfigException;
use yii\base\Widget;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/**
 * A calculator that shows what the electricity of an appliance costs.
 *
 * The first result is calculated on the server, later ones in the browser while the visitor types.
 *
 * ```php
 * echo RunningCostWidget::widget(['values' => ['watts' => 1500, 'hours' => 2, 'price' => 0.22]]);
 * ```
 */
class RunningCostWidget extends Widget
{
    /** @var array initial values by field name, see [[fields()]] */
    public $values = [];
    /** @var array labels by field or result name, they replace the translated ones */
    public $labels = [];
    /** @var string[] names of the fields that are not shown, their initial value is still used */
    public $hidden = [];
    /** @var string currency sign that follows the costs */
    public $currency = '€';
    /** @var array HTML attributes of the container, "tag" sets the element */
    public $options = ['class' => 'running-cost'];
    /** @var array HTML attributes of the element around one field */
    public $fieldOptions = ['class' => 'form-group mb-3'];
    /** @var array HTML attributes of the labels */
    public $labelOptions = ['class' => 'form-label'];
    /** @var array HTML attributes of the inputs */
    public $inputOptions = ['class' => 'form-control'];
    /** @var array HTML attributes of the list with the results */
    public $resultOptions = ['class' => 'running-cost-results'];

    public function init()
    {
        parent::init();
        $names = array_keys($this->fields());
        foreach (array_merge(array_keys($this->values), $this->hidden) as $name) {
            if (!in_array($name, $names, true)) {
                throw new InvalidConfigException("Unknown field: $name");
            }
        }
        if (!isset(Yii::$app->i18n->translations['ello-runningcost'])) {
            Yii::$app->i18n->translations['ello-runningcost'] = [
                'class' => 'yii\i18n\PhpMessageSource',
                'sourceLanguage' => 'en-US',
                'basePath' => __DIR__ . '/messages',
                'fileMap' => ['ello-runningcost' => 'messages.php'],
            ];
        }
    }

    /**
     * @return array name => [label, default value, minimum, maximum or null]
     */
    public static function fields()
    {
        return [
            'watts' => ['Power, W', 1000, 0, null],
            'hours' => ['Hours a day', 1, 0, 24],
            'days' => ['Days a week', 7, 0, 7],
            'price' => ['Price of one kWh', 0.2, 0, null],
        ];
    }

    public function run()
    {
        RunningCostAsset::register($this->view);

        $values = [];
        $html = '';
        foreach (static::fields() as $name => $field) {
            $values[$name] = ArrayHelper::getValue($this->values, $name, $field[1]);
            $html .= $this->renderField($name, $field, $values[$name]);
        }
        $html .= $this->renderResults($this->calculate($values));

        $options = $this->options;
        $tag = ArrayHelper::remove($options, 'tag', 'div');
        if (!isset($options['id'])) {
            $options['id'] = $this->id;
        }
        $options['data-running-cost'] = true;
        $options['data-locale'] = extension_loaded('intl') ? Yii::$app->formatter->locale : 'en-US';
        $options['data-currency'] = $this->currency;

        return Html::tag($tag, $html, $options);
    }

    /**
     * @param array $values values by field name
     * @return array result text by result name
     */
    protected function calculate(array $values)
    {
        try {
            $cost = new RunningCost($values['watts'], $values['hours'], $values['price'], $values['days']);

            return [
                'energy' => $this->number($cost->yearKwh(), 1),
                'day' => $this->money($cost->day()),
                'month' => $this->money($cost->month()),
                'year' => $this->money($cost->year()),
            ];
        } catch (\InvalidArgumentException $e) {
            return array_fill_keys(['energy', 'day', 'month', 'year'], '–');
        }
    }

    /**
     * @param string $name
     * @param array $field
     * @param mixed $value
     * @return string
     */
    protected function renderField($name, array $field, $value)
    {
        $id = $this->id . '-' . $name;
        $input = array_merge($this->inputOptions, [
            'id' => $id,
            'data-field' => $name,
            'min' => $field[2],
            'max' => $field[3],
            'step' => 'any',
            'inputmode' => 'decimal',
        ]);
        if (in_array($name, $this->hidden, true)) {
            return Html::input('hidden', null, $value, ['id' => $id, 'data-field' => $name]);
        }
        $options = $this->fieldOptions;
        $tag = ArrayHelper::remove($options, 'tag', 'div');
        $content = Html::label($this->label($name, $field[0]), $id, $this->labelOptions)
            . Html::input('number', null, $value, $input);

        return Html::tag($tag, $content, $options);
    }

    /**
     * @param array $results
     * @return string
     */
    protected function renderResults(array $results)
    {
        $labels = ['energy' => 'Energy a year, kWh', 'day' => 'Cost a day of use', 'month' => 'Cost a month', 'year' => 'Cost a year'];
        $html = '';
        foreach ($results as $name => $text) {
            $html .= Html::tag('dt', $this->label($name, $labels[$name]))
                . Html::tag('dd', Html::tag('output', Html::encode($text), ['data-result' => $name]));
        }

        return Html::tag('dl', $html, $this->resultOptions);
    }

    /**
     * @param string $name
     * @param string $message
     * @return string encoded label
     */
    protected function label($name, $message)
    {
        return Html::encode(isset($this->labels[$name]) ? $this->labels[$name] : Yii::t('ello-runningcost', $message));
    }

    /**
     * @param float $value
     * @param int $decimals
     * @return string
     */
    protected function number($value, $decimals)
    {
        return Yii::$app->formatter->asDecimal(round($value, $decimals), $decimals);
    }

    /**
     * @param float $value
     * @return string
     */
    protected function money($value)
    {
        return trim($this->number($value, 2) . ' ' . $this->currency);
    }
}
