<?php
namespace PhpUnitConversion\Unit\Length;

use PhpUnitConversion\System\Imperial;
use PhpUnitConversion\System\USC;
use PhpUnitConversion\Traits\HasFactor;
use PhpUnitConversion\Unit\Length;

class Yard extends Length implements Imperial, USC
{
	use HasFactor;

	const FACTOR = 0.9144;

	const SYMBOL = 'yd';
	const LABEL = 'yard';
}
