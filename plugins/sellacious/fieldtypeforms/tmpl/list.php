<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

/** @var  object  $field */
$options = $field->value;

if (is_array($options))
{
	echo implode(', ', $options);
}
elseif (is_object($options))
{
	echo implode(', ', (array) $options);
}
else
{
	echo $options;
}
