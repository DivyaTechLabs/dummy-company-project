<?php
/**
 * @version     2.6.2
 * @package     Sellacious Products Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

$modPath = JPATH_SITE . '/modules/mod_sellacious_products/mod_sellacious_products.php';

if (file_exists($modPath))
{
	$params->set('module_type', 'recently_viewed');

	include $modPath;
}
