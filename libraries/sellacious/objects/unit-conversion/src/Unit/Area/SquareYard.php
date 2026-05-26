<?php
namespace PhpUnitConversion\Unit\Area;

use PhpUnitConversion\System\Imperial;
use PhpUnitConversion\System\USC;
use PhpUnitConversion\Traits\HasFactor;
use PhpUnitConversion\Unit\Area;

class SquareYard extends Area implements USC, Imperial
{
    use HasFactor;

    const FACTOR = 0.83612736;

    const SYMBOL = 'sq yd';
    const LABEL = 'square yard';
}
