<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Subhas Chandra Show <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

/** @var  SellaciousViewOrder $this */
JHtml::_('jquery.framework');
JHtml::_('behavior.formvalidator');
JHtml::_('ctech.bootstrap');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.search.css', array('version' => S_VERSION_CORE, 'relative' => true));

$config   = ConfigHelper::getInstance('com_sellacious');
$keywords = $config->getArray('search_keyword_match_product');
$hint     = '';

if (in_array('title', $keywords))
{
	$hint = JText::sprintf('COM_SELLACIOUS_SEARCH_VIEW_BUTTON_HINT', JText::_('COM_SELLACIOUS_SEARCH_FIELD_PRODUCT_TITLE'));
}
?>
<div class="ctech-wrapper">
	<div class="ctech-row">
		<div class="ctech-col-md-8 ctech-offset-md-2 ctech-text-center">
			<div class="ctech-row google-form">
				<form action="<?php echo JRoute::_('index.php') ?>" method="get" class="ctech-col-md-12">
					<div class="ctech-form-group">
						<input type="hidden" name="option" value="com_sellacious"/>
						<input type="hidden" name="task" value="products.search"/>
						<input type="text" class="ctech-form-control search-box" name="q" placeholder="<?php echo $hint; ?>" title="">
						<div class="btn-group search-btn">
							<button type="submit" class="ctech-btn ctech-btn-primary"><?php echo JText::_('COM_SELLACIOUS_SEARCH_VIEW_BUTTON_TEXT') ?></h4></button>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>
