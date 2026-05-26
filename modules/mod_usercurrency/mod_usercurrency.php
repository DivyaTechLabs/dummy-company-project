<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

// Include the sellacious helpers
JLoader::import('sellacious.loader');

if (class_exists('SellaciousHelper'))
{
	/** @var  Registry  $params */
	require JModuleHelper::getLayoutPath('mod_usercurrency', $params->get('layout', 'default'));
}
