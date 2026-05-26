<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

/**
 * @package  Sellacious
 *
 * @since   1.6.0
 */
class ModSellaciousFinderForCategoryHelper
{
	/**
	 * Check whether the module should be displayed on current page
	 *
	 * @return  bool
	 *
	 * @since   1.6.0
	 *
	 * @throws  \Exception
	 */
	public static function validate()
	{
		$app = JFactory::getApplication();

		$option   = $app->input->get('option');
		$view     = $app->input->get('view');
		$category = $app->input->get('category_id');

		return ($option == 'com_sellacious' && ($view == 'categories' || $view == 'products' && !empty($category)));
	}
}
