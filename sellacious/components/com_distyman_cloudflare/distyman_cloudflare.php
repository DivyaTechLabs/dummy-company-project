<?php
/**
 * @version     2.6.2
 * @package     com_distyman_cloudflare
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */

defined('_JEXEC') or die;

JLoader::import('sellacious.loader');

if (!class_exists('SellaciousHelper'))
{
	throw new Exception(JText::_('COM_DISTYMAN_CLOUDFLARE_SELLACIOUS_LIBRARY_MISSING'));
}

$controller = JControllerLegacy::getInstance('DistymanCloudflare');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
