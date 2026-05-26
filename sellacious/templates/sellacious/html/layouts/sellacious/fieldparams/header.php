<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

use Sellacious\ListView\ListTable\TableFieldParamColumn;

extract($displayData);

/**
 * Layout variables
 * ---------------------
 * @var  TableFieldParamColumn $column Field parameter column data
 */
?>
<th class="nowrap text-center"><?php echo $column->getLabel(); ?></th>
