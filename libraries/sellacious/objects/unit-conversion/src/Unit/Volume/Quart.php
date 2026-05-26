<?php
namespace PhpUnitConversion\Unit\Volume;

use PhpUnitConversion\Traits\HasRelativeFactor;

class Quart extends Gallon
{
    use HasRelativeFactor;

    const FACTOR = 0.25;

    const SYMBOL = 'qt';
    const LABEL = 'quart';
}
