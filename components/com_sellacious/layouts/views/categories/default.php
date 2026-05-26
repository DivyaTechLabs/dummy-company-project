<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

JHtml::_('ctech.bootstrap');

JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.categories.css', array('version' => S_VERSION_CORE, 'relative' => true));

$config = ConfigHelper::getInstance('com_sellacious');

$blockLayout = $this->state->get('list.layout', 'default');

if ($blockLayout === 'default')
{
	echo $this->loadTemplate('hierarchical');
}
else
{
	echo $this->loadTemplate('paginated');
}
