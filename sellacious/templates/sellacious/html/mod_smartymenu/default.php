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

JHtml::_('jquery.framework');
JHtml::_('script', 'navmenu.js', ['version' => S_VERSION_CORE, 'relative' => true]);
JHtml::_('script', 'jquery.jarvismenu.js', ['version' => S_VERSION_CORE, 'relative' => true]);
JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', ['version' => S_VERSION_CORE, 'relative' => true]);

$menu      = new JAdminCssSmartyMenu;
$menuItems = ModSmartyMenuHelper::getMenus();
$document  = JFactory::getDocument();
$enabled   = !JFactory::getApplication()->input->getBool('hidemainmenu');
$direction = $document->direction == 'rtl' ? 'pull-right' : '';

require JModuleHelper::getLayoutPath('mod_smartymenu', $enabled ? 'default_enabled' : 'default_disabled');

echo "<div id='smartymenu'>\n";
$menu->renderMenu('smartymenu-nav', $enabled ? ' ' . $direction : 'nav disabled ' . $direction);
echo "</div>";
