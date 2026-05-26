<?php
namespace PhpUnitConversion\Unit\Length;

use PhpUnitConversion\Traits\HasRelativeFactor;

class Inch extends Yard
{
    use HasRelativeFactor;

    const FACTOR = 0.02777777778;

    const SYMBOL = 'in';
    const LABEL = 'inch';
}
