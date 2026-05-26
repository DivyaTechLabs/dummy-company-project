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

$tOptions = array('view' => $this, 'options' => array('filtersHidden' => true));
$html     = array(
	'toolbar' => JLayoutHelper::render('joomla.searchtools.default', $tOptions),
	'head'    => $this->loadTemplate('head'),
	'body'    => array(),
	'batch'   => preg_match('/product\/*/', $this->state->get('filter.type')) ? $this->loadTemplate('batch') : '',
);

foreach ($this->items as $i => $item)
{
	$this->current_item = $i;
	$html['body'][$i]   = $this->loadTemplate('body');
}

unset($this->current_item);

$data              = $this->getProperties();
$data['name']      = $this->getName();
$data['view']      = &$this;
$data['html']      = &$html;
$data['view_item'] = 'category';

$options = array('client' => 2, 'debug' => 0);

JText::script('COM_SELLACIOUS_CATEGORIES_DELETE_WITH_PRODUCTS_WARNING_MSG');
JText::script('COM_SELLACIOUS_CATEGORIES_DELETE_WITHOUT_PRODUCTS_WARNING_MSG');
JText::script('COM_SELLACIOUS_CATEGORIES_TRASH_WITH_PRODUCTS_WARNING_MSG');
JText::script('COM_SELLACIOUS_CATEGORIES_TRASH_WITHOUT_PRODUCTS_WARNING_MSG');
JText::script('COM_SELLACIOUS_CATEGORIES_UNPUBLISH_WITH_PRODUCTS_WARNING_MSG');
JText::script('COM_SELLACIOUS_CATEGORIES_UNPUBLISH_WITHOUT_PRODUCTS_WARNING_MSG');
JText::script('COM_SELLACIOUS_CATEGORIES_ACTION_CONFIRM_CATEGORIES_PUBLISH');
JText::script('COM_SELLACIOUS_CATEGORIES_ACTION_CONFIRM_CATEGORIES_UNPUBLISH');

JHtml::_('jquery.framework');
JHtml::_('stylesheet', 'com_sellacious/view.categories.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.categories.js', array('version' => S_VERSION_CORE, 'relative' => true));

echo JLayoutHelper::render('com_sellacious.view.nestedlist', $data, '', $options);
