<?php
namespace PhpUnitConversion\Unit\Volume;

use PhpUnitConversion\Traits\HasRelativeFactor;

class Teaspoon extends USLiquidGallon
{
    use HasRelativeFactor;

    const FACTOR = 0.001302083333;

    const SYMBOL = 'tsp';
    const LABEL = 'teaspoon';
}
