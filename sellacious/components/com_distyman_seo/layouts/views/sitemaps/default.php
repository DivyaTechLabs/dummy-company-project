<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

JHtml::_('behavior.framework');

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
$data['view_item'] = 'urls';

$options = array('client' => 2, 'debug' => 0);

JHtml::_('jquery.framework');
JHtml::_('ctech.clipboardjs');

$indexFile = 'sitemap_index_1.xml';

if (JFile::exists(JPATH_ROOT . '/sitemaps/' . $indexFile))
{
	?>
	<div class="text-align-right">
		<span class="btn btn-subhead" data-clipboardjs="text" data-copy-text="<?php JUri::root() . 'sitemaps/' . $indexFile ?>">
			<strong><?php echo $indexFile ?></strong>
			<i class="fa fa-clipboard"></i>
		</span>
		<a download href="<?php echo JUri::root(true) . '/sitemaps/' . $indexFile ?>"><i class="fa fa-download"></i></a>
	</div>
	<?php
}

echo JLayoutHelper::render('com_sellacious.view.list', $data, '', $options);
