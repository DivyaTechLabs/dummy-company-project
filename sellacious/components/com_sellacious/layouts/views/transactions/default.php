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

/** @var  SellaciousViewTransactions  $this */
$tOptions = array('view' => $this, 'options' => array('filtersHidden' => true, 'searchFieldSelector' => '#filter_search_text'));
$html     = array(
	'toolbar' => JLayoutHelper::render('joomla.searchtools.default', $tOptions),
	'head'    => $this->loadTemplate('head'),
	'body'    => $this->loadTemplate('body'),
);

$data = $this->getProperties();

$data['name']      = $this->getName();
$data['view']      = &$this;
$data['html']      = &$html;
$data['view_item'] = 'transaction';

$options = array('client' => 2, 'debug' => 0);

echo $this->loadTemplate('summary');

echo JLayoutHelper::render('com_sellacious.view.list', $data, '', $options);
