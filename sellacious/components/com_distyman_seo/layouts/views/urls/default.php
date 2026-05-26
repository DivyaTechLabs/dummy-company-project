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

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('ctech.clipboardjs');
JHtml::_('stylesheet', 'com_sellacious/view.urls.css', array('relative' => true, 'version' => S_VERSION_CORE));

$tOptions = array('view' => $this, 'options' => array('filtersHidden' => true));
$html     = array(
	'toolbar' => JLayoutHelper::render('joomla.searchtools.default', $tOptions),
	'head'    => $this->loadTemplate('head'),
	'body'    => $this->loadTemplate('body'),
);

$data = $this->getProperties();

$data['name']      = $this->getName();
$data['view']      = &$this;
$data['html']      = &$html;
$data['view_item'] = 'urls';

$options = array('client' => 2, 'debug' => 0);

JHtml::_('jquery.framework');

echo $this->loadTemplate('top');
echo JLayoutHelper::render('com_sellacious.view.list', $data, '', $options);
