<?php
namespace PhpUnitConversion\Unit\Area;

use PhpUnitConversion\Traits\HasRelativeFactor;

class SquareFoot extends SquareYard
{
	use HasRelativeFactor;

	const FACTOR = 0.1111111111;

	const SYMBOL = 'ft2';
	const LABEL = 'square foot';
}
