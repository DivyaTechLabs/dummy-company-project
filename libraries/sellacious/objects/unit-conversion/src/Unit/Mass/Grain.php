<?php
namespace PhpUnitConversion\Unit\Mass;

use PhpUnitConversion\Traits\HasRelativeFactor;

class Grain extends Pound
{
    use HasRelativeFactor;

    const FACTOR = 0.0001428571429;

    const SYMBOL = 'gr';
    const LABEL = 'grain';
}
