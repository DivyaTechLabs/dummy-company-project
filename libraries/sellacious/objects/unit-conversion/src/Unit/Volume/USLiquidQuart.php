<?php
namespace PhpUnitConversion\Unit\Volume;

use PhpUnitConversion\Traits\HasRelativeFactor;

class USLiquidQuart extends USLiquidGallon
{
    use HasRelativeFactor;

    const FACTOR = 0.25;

    const SYMBOL = 'qt';
    const LABEL = 'US quart';
}
