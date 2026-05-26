<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Joomla\Registry\Registry;

jimport('sellacious.loader');

if (!class_exists('SellaciousHelper'))
{
	return;
}

JLoader::register('ModSmartyMenuHelper', __DIR__ . '/helper.php');
JLoader::register('JAdminCssSmartyMenu', __DIR__ . '/smartymenu.php');

/**
 * @var  Registry $params
 */
require JModuleHelper::getLayoutPath('mod_smartymenu', $params->get('layout', 'default'));
