<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * @var  array                $menuItems
 * @var  JAdminCssSmartyMenu  $menu
 */

foreach($menuItems as $menuItem)
{
	$mParams = new Registry($menuItem->params);
	$class   = $mParams->get('menu-anchor_css', 'gear');

	$menu->addChild(new JSmartyMenuNode($menuItem->title, '', 'class:' . $class));
}
