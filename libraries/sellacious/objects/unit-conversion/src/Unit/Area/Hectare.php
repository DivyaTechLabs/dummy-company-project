<?php
namespace PhpUnitConversion\Unit\Area;

use PhpUnitConversion\System\Metric;

class Hectare extends SquareMeter implements Metric
{
	const FACTOR = 1E4;

    const SYMBOL = 'ha';
    const LABEL = 'hectare';
}
