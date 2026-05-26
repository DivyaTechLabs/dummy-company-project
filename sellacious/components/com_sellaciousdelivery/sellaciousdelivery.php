<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

JLoader::registerNamespace('Sellacious', __DIR__ . '/libraries/src', false, false, 'psr4');

$controller = JControllerLegacy::getInstance('Sellaciousdelivery');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
