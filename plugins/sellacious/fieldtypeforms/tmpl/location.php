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
$location = $helper->location->loadObject(array('id' => $field->value));

if ($location)
{
	switch ($location->type)
	{
		case 'country':
			echo $location->title;
			break;
		case 'state':
			echo $location->title . ', ' . $location->country_title;
			break;
		case 'district':
			echo $location->title . ', ' . $location->state_title . ', ' . $location->country_title;
			break;
		case 'area':
			echo $location->title . ', ' . $location->state_title . ', ' . $location->country_title;
			break;
		case 'zip':
			echo $location->title . ', ' . $location->district_title . ', ' . $location->country_title;
			break;
	}
}
else
{
	echo '–';
}
