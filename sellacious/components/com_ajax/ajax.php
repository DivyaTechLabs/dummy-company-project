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

$app = JFactory::getApplication();

JLoader::register('AjaxHelper', __DIR__ . '/helper.php');

$format = $app->input->getWord('format');

// Default to RAW format if not JSON
if (strtolower($format) != 'json')
{
	$app->input->set('format', null);
}

$controller = JControllerLegacy::getInstance('Ajax');
$controller->execute('onAjax');
