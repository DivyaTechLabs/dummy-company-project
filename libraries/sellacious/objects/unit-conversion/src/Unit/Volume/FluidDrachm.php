<?php
namespace PhpUnitConversion\Unit\Volume;

use PhpUnitConversion\Traits\HasRelativeFactor;

class FluidDrachm extends Gallon
{
    use HasRelativeFactor;

    const FACTOR = 0.00078125;

    const SYMBOL = 'fl dr';
    const LABEL = 'fluid drachm';
}
