<?php
/**
 * @version     2.6.2
 * @package     Sellacious Contact Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

jimport('sellacious.loader');

/** @var  Registry  $params */
$helper = SellaciousHelper::getInstance();
$config = ConfigHelper::getInstance('com_sellacious');

$contact_name    = $config->get('contact_name');
$contact_email   = $config->get('contact_email');
$contact_phone   = $config->get('contact_phone');
$contact_address = $config->get('contact_address');
// $contact_location   = $helper->location->getGeoLocation()

$class_sfx = $params->get('class_sfx', '');
$text_color = $params->get('text_color', '#000000');
$icon_color = $params->get('icon_color', '#000000');

require JModuleHelper::getLayoutPath('mod_sellacious_contact');
