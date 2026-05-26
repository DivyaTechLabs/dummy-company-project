<?php
namespace PhpUnitConversion\Unit\Length;

use PhpUnitConversion\Traits\HasRelativeFactor;

class Foot extends Yard
{
    use HasRelativeFactor;

    const FACTOR = 0.3333333333;

    const SYMBOL = 'ft';
    const LABEL = 'foot';
}
