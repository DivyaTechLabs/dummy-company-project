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

$lang = JFactory::getLanguage();
$tag  = $lang->getTag();
$lang->load('com_sellacious', JPATH_BASE, $tag, true, false);
$lang->load('com_sellacious', JPATH_BASE . '/components/com_sellacious', $tag, true, false);

$controller = JControllerLegacy::getInstance('Sellaciousopc');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
