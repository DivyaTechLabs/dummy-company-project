<?php
namespace PhpUnitConversion\Unit\Area;

use PhpUnitConversion\Traits\HasRelativeFactor;

class SquareInch extends SquareYard
{
    use HasRelativeFactor;

    const FACTOR = 0.0007716049383;

    const SYMBOL = 'in2';
    const LABEL = 'square inch';
}
