<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

// Include dependencies
JLoader::import('sellacious.loader');

if (!class_exists('SellaciousHelper'))
{
	JLog::add(JText::_('COM_SELLACIOUS_LIBRARY_NOT_FOUND'));

	return false;
}

$controller = JControllerLegacy::getInstance('Sellaciouscoq');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
