<?php
/**
 * @version     2.6.2
 * @package     Sellacious Toolbar Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
use Sellacious\User\User;

defined('_JEXEC') or die('Restricted access');

// Include the helper functions only once
JLoader::register('ModSellaciousToolbarHelper', __DIR__ . '/helper.php');
jimport('sellacious.loader');

$toolbarHelper = new ModSellaciousToolbarHelper;
$options       = $toolbarHelper::loadOptions($params);

if (array_filter($options->toArray()))
{
	$helper = SellaciousHelper::getInstance();
	$user   = User::getInstance();

	$class_sfx             = $params->get('class_sfx', '');
	$bar_position          = $params->get('bar_position', 'top');
	$unread_check_interval = $params->get('check_messages_interval', 3);
	$siteurl               = JUri::root();
	$sitename              = $app->get('sitename');
	$sellaciousUrl         = $siteurl . JPATH_SELLACIOUS_DIR . '/';
	$returnurl             = base64_encode(JUri::getInstance()->toString());

	$user = $user->getUser();

	require JModuleHelper::getLayoutPath('mod_sellacious_toolbar', 'default');
}
