<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

jimport('sellacious.loader');

if (!class_exists('SellaciousHelper'))
{
	return;
}

require_once __DIR__ . '/module.php';

try
{
	/** @var  stdClass  $module */
	/** @var  Registry  $params */
	$instance = ModSellaciousFilters::getInstance($module, $params);

	if ($instance->isValid())
	{
		$instance->render();
	}
}
catch (Exception $e)
{
	JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
}
