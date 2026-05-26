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

$tOptions = array('view' => $this, 'options' => array('filtersHidden' => true));
$html     = array(
	'toolbar' => JLayoutHelper::render('joomla.searchtools.default', $tOptions),
	'head'    => $this->loadTemplate('head'),
	'body'    => array(),
);

foreach ($this->items as $i => $item)
{
	$this->current_item = $i;
	$html['body'][$i]	= $this->loadTemplate('body');
}

unset($this->current_item);

$data              = $this->getProperties();
$data['name']      = $this->getName();
$data['view']      = &$this;
$data['html']      = &$html;
$data['view_item'] = 'listingtype';

$options = array('client' => 2, 'debug'  => 0);

echo JLayoutHelper::render('com_sellacious.view.nestedlist', $data, '', $options);
