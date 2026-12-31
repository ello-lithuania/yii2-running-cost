<?php

namespace ello\runningcost;

/**
 * Energy and cost of one appliance.
 */
class RunningCost
{
    /** @var float */
    private $kwh;
    /** @var float */
    private $price;
    /** @var float */
    private $daysPerWeek;

    /**
     * @param float $watts average power while it works
     * @param float $hoursPerDay 0 to 24
     * @param float $price price of one kWh
     * @param float $daysPerWeek 0 to 7
     */
    public function __construct($watts, $hoursPerDay, $price, $daysPerWeek = 7)
    {
        if (self::check($hoursPerDay, 'Hours', true) > 24) {
            throw new \InvalidArgumentException('A day has 24 hours');
        }
        if (self::check($daysPerWeek, 'Days', true) > 7) {
            throw new \InvalidArgumentException('A week has 7 days');
        }
        $this->kwh = self::check($watts, 'Power', true) * $hoursPerDay / 1000;
        $this->price = self::check($price, 'Price', true);
        $this->daysPerWeek = (float) $daysPerWeek;
    }

    /**
     * @return float energy on a day of use
     */
    public function dayKwh()
    {
        return $this->kwh;
    }

    /**
     * @return float energy in a year of 365 days
     */
    public function yearKwh()
    {
        return $this->kwh * $this->daysPerWeek / 7 * 365;
    }

    /**
     * @return float cost of a day of use
     */
    public function day()
    {
        return $this->kwh * $this->price;
    }

    /**
     * @return float a twelfth of the yearly cost
     */
    public function month()
    {
        return $this->year() / 12;
    }

    /**
     * @return float
     */
    public function year()
    {
        return $this->yearKwh() * $this->price;
    }

    /**
     * @param RunningCost $other an appliance that costs less to run
     * @param float $extraPrice how much more the other one costs to buy
     * @return float|null years until the other one pays off, null when it never does
     */
    public function payback(RunningCost $other, $extraPrice)
    {
        self::check($extraPrice, 'Extra price', true);
        $saving = $this->year() - $other->year();

        return $saving > 0 ? $extraPrice / $saving : null;
    }

    /**
     * @param mixed $value
     * @param string $name
     * @param bool $zero whether zero is allowed
     * @return float
     */
    private static function check($value, $name, $zero = false)
    {
        if (!is_numeric($value) || !is_finite((float) $value) || $value < 0 || (!$zero && $value == 0)) {
            throw new \InvalidArgumentException("$name must be " . ($zero ? 'zero or more' : 'greater than zero'));
        }

        return (float) $value;
    }
}
