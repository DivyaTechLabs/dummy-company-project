<?php
/**
 * @version     2.6.2
 * @package     Sellacious Test Mode Switch Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
defined('_JEXEC') or die('Restricted access');

use Sellacious\TestMode\TestModeHelper;

jimport('sellacious.loader');

try
{
	if (TestModeHelper::isAllowed())
	{
		/** @var  Joomla\Registry\Registry $params */
		$class_sfx = $params->get('class_sfx', '');

		require JModuleHelper::getLayoutPath('mod_sellacious_testmodeswitch');
	}
}
catch (Exception $e)
{
	// Don't show the layout
}
