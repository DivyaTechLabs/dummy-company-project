<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/** @var  object $field */
$helper = SellaciousHelper::getInstance();

if (!isset($field->params))
{
	echo $field->value;
}
else
{
	$configs = new Registry($field->params);

	echo $helper->field->numberFormat($field->value, $configs);
}
