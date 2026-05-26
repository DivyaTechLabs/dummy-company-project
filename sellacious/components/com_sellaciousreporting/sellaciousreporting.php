<?php
/**
 * @version     2.6.2
 * @package     com_sellaciousreporting
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

// Include dependencies
JLoader::import('sellacious.loader');
JLoader::import('components.com_sellaciousreporting.libraries.loader', JPATH_SITE);

if (!class_exists('SellaciousHelper'))
{
	throw new Exception(JText::_('COM_SELLACIOUSREPORTING_SELLACIOUS_LIBRARY_MISSING'));
}

JTable::addIncludePath(__DIR__ . '/tables');
JForm::addFormPath(__DIR__ . '/models/forms');
JForm::addFieldPath(__DIR__ . '/models/fields');

JLoader::register('ReportingHelper', __DIR__ . '/helpers/reporting.php');

$controller = JControllerLegacy::getInstance('Sellaciousreporting');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
