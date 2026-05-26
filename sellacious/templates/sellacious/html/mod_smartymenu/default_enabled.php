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

/**
 * @var  array                $menuItems
 * @var  JAdminCssSmartyMenu  $menu
 * @var  int                  $level
 */

foreach ($menuItems as $menuItem)
{
	addMenuItem($menuItem, $menu, 1);
}

/**
 * Add the menu item to the menu tree
 *
 * @param   stdClass             $menuItem  The menu item
 * @param   JAdminCssSmartyMenu  $menu      The menu tree object
 * @param   int                  $level     The level of the current menu group
 *
 * @return  void
 *
 * @since   2.4.1
 */
function addMenuItem(stdClass $menuItem, JAdminCssSmartyMenu $menu, int $level)
{
	$defaultIcon = $level > 2 ? '' : 'gear';
	$node        = ModSmartyMenuHelper::getMenuNode($menuItem, $defaultIcon);
	$childMenus  = ModSmartyMenuHelper::getMenus($menuItem->id);

	$menu->addChild($node, true);

	foreach ($childMenus as $childMenu)
	{
		addMenuItem($childMenu, $menu, $level + 1);
	}

	$menu->getParent(true);
}
