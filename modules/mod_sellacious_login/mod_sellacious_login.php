<?php
/**
 * @version     2.6.2
 * @package     Sellacious Login Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

JLoader::register('ModSellaciousLoginHelper', __DIR__ . '/helper.php');

$return    = ModSellaciousLoginHelper::getReturnUrl($params);
$loginOpts = ModSellaciousLoginHelper::getLoginOptions();
$form      = ModSellaciousLoginHelper::getForm();
$user      = JFactory::getUser();
$helper    = SellaciousHelper::getInstance();

$defaultSeller = $helper->category->getDefault('seller');
$defaultClient = $helper->category->getDefault('client');

$usersConfig       = JComponentHelper::getParams('com_users');
$allowRegistration = $usersConfig->get('allowUserRegistration');

$allowClientRegistration = $allowRegistration && $defaultClient;
$allowSellerRegistration = $allowRegistration && $defaultSeller;

require JModuleHelper::getLayoutPath($module->module, $params->get('layout') . ($user->guest ? '' : '_logout'));
