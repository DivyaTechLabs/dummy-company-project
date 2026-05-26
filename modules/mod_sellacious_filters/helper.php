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

require_once __DIR__ . '/module.php';

/**
 * @package  Sellacious\ProductsFilter
 *
 * @since   2.4.0
 */
class ModSellaciousFiltersHelper
{
	public static function getOptionsAjax()
	{
		try
		{
			$app     = JFactory::getApplication();
			$id      = $app->input->getInt('module_id');
			$name    = $app->input->getString('name');
			$filter  = $app->input->get('filter', array(), 'array');
			$limited = $app->input->getBool('limited');
			$params  = $app->input->get('params', array(), 'array');
			$module  = JModuleHelper::getModuleById((string) $id);
			$state   = new JObject;

			foreach ($filter as $key => $value)
			{
				$state->set('filter.' . $key, $value);
			}

			$instance = ModSellaciousFilters::getInstance($module);
			$props    = $instance->getOptions($name, $state, !$limited, $params);

			echo new JResponseJson($props);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		jexit();
	}
}
