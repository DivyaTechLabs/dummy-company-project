<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

$data = array(
	'name'  => $this->getName(),
	'state' => $this->state,
	'item'  => $this->item,
	'form'  => $this->form,
);

$options = array(
	'client' => 2,
	'debug'  => 0,
);

JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');
JHtml::_('ctech.clipboardjs');
JHtml::_('stylesheet', 'com_sellacious/view.addresspreset.css', array('version' => S_VERSION_CORE, 'relative' => true));

echo JLayoutHelper::render('com_sellacious.view.edittabs', $data, '', $options);
