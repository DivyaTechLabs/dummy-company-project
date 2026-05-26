<?php
namespace PhpUnitConversion\Unit\Volume;

use PhpUnitConversion\Traits\HasRelativeFactor;

class Tablespoon extends USLiquidGallon
{
    use HasRelativeFactor;

    const FACTOR = 0.00390625;

    const SYMBOL = 'Tbsp';
    const LABEL = 'tablespoon';
}
