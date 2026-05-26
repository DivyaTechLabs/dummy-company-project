<?php
/**
 * @version     2.6.2
 * @package     Sellacious Cart Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Bhavika Matariya <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die('Restricted access');

jimport('sellacious.loader');

/** @var  Joomla\Registry\Registry  $params */
$helper = SellaciousHelper::getInstance();
$config = ConfigHelper::getInstance('com_sellacious');

if ($config->getBool('disable_checkout'))
{
	return;
}

$cart      = $helper->cart->getCart();
$class_sfx = $params->get('class_sfx', '');
$cart_btn  = $params->get('show_cart_button', 'modal');

require JModuleHelper::getLayoutPath('mod_sellacious_cart');
