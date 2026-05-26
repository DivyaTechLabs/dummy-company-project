<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

// No direct access
defined('_JEXEC') or die;

// Include dependencies
JLoader::import('sellacious.loader');

JForm::addFormPath(__DIR__ . '/models/forms');
JForm::addFieldPath(__DIR__ . '/models/fields');

if (!class_exists('SellaciousHelper'))
{
	throw new Exception(JText::_('COM_SELLACIOUS_LIBRARY_MISSING'));
}

$app        = JFactory::getApplication();
$helper     = SellaciousHelper::getInstance();
$controller = JControllerLegacy::getInstance('DistymanSeo');
$task       = $app->input->getCmd('task');

if (!defined('S_VERSION_CORE'))
{
	throw new Exception(JText::_('COM_DISTYMAN_SEO_SELLACIOUS_VERSION_UNSUPPORTED'));
}

$controller->execute($task);
$controller->redirect();

// Meta Redirect check will occur only if not redirected by the controller above.
$helper->core->metaRedirect();
