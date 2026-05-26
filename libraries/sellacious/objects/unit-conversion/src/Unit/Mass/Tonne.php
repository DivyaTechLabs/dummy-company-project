<?php
namespace PhpUnitConversion\Unit\Mass;

use PhpUnitConversion\System\Metric;

class Tonne extends Gram implements Metric
{
    const FACTOR = 1E6;

    const SYMBOL = 'tonne';
    const LABEL = 'metric tonne';
}
