<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

JHtml::_('jquery.framework');
JHtml::_('script', 'com_sellacious/view.config.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.config.css', array('version' => S_VERSION_CORE, 'relative' => true));

$data = array(
	'name'      => $this->getName(),
	'state'     => $this->state,
	'item'      => $this->item,
	'form'      => $this->form,
	'multipart' => true
);

$options = array(
	'client' => 2,
	'debug'  => 0,
);

echo JLayoutHelper::render('com_sellacious.view.edittabs', $data, '', $options);
