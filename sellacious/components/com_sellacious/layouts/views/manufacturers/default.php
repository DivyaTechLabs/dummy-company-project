<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;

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
$data['view_item'] = 'manufacturer';

$options = array('client' => 2, 'debug' => 0);

$access    = AccessHelper::getAllowed('com_sellacious');
$sellerUid = $this->state->get('manufacturer.alias_uid');

if ($sellerUid > 0 && $access->get('manufacturer.alias.import'))
{
	echo $this->loadTemplate('import');
}

echo $this->loadTemplate('intro');

echo JLayoutHelper::render('com_sellacious.view.list', $data, '', $options);
