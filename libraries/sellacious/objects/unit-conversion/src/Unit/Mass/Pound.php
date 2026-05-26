<?php
namespace PhpUnitConversion\Unit\Mass;

use PhpUnitConversion\System\Imperial;
use PhpUnitConversion\System\USC;
use PhpUnitConversion\Traits\HasFactor;
use PhpUnitConversion\Unit\Mass;

class Pound extends Mass implements Imperial, USC
{
    use HasFactor;

    const FACTOR = 453.59237;

    const SYMBOL = 'lb';
    const LABEL = 'pound';
}
