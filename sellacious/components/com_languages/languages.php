<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
defined('_JEXEC') or die;

$user = JFactory::getUser();

// Access to Joomla language extension is required to use this feature as of now.
if (!$user->authorise('core.manage', 'com_languages'))
{
	throw new JAccessExceptionNotallowed(JText::_('JERROR_ALERTNOAUTHOR'), 403);
}

$controller = JControllerLegacy::getInstance('Languages');
$app        = JFactory::getApplication();
$task       = $app->input->get('task');

$controller->execute($task);
$controller->redirect();
