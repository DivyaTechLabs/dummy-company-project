<?php
/**
 * @version     2.6.2
 * @package     Sellacious Products Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

if (!class_exists('SellaciousHelper'))
{
	return;
}

JLoader::register('ModSellaciousProductsHelper', __DIR__ . '/helper.php');

try
{
	$mod      = new ModSellaciousProductsHelper;
	$products = $mod->getList($params);

	if (count($products) === 0)
	{
		return;
	}
}
catch (Exception $e)
{
	JLog::add($e->getMessage(), JLog::WARNING);

	return;
}

/** @noinspection PhpIncludeInspection */
require JModuleHelper::getLayoutPath('mod_sellacious_products');
