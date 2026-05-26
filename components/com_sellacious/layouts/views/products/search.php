<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

$searchValue  = $this->app->input->get('q', '');

if (strlen($searchValue) > 0)
{
	$this->setLayout('default');
	echo $this->loadTemplate();
}
else
{
	/** @var  SellaciousViewOrder $this */
	JHtml::_('jquery.framework');
	JHtml::_('behavior.formvalidator');
	JHtml::_('ctech.bootstrap');

	JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
	JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
	JHtml::_('stylesheet', 'com_sellacious/fe.view.products_search.css', array('version' => S_VERSION_CORE, 'relative' => true));
	JHtml::_('script', 'com_sellacious/fe.view.products_search.js', array('version' => S_VERSION_CORE, 'relative' => true));
	?>
	<div class="ctech-wrapper">
		<div class="ctech-row">
			<div class="ctech-col-md-8 ctech-offset-md-2 ctech-text-center">
				<h4 class="search-heading"><strong><?php echo JText::_('COM_SELLACIOUS_PRODUCTS_SEARCH_HEADER'); ?></strong></h4>
				<div class="ctech-row google-form">
					<form action="<?php echo JRoute::_('index.php') ?>" method="get" class="ctech-col-md-12" id="search-box">
						<div class="ctech-form-group">
							<input type="hidden" name="option" value="com_sellacious"/>
							<input type="hidden" name="task" value="products.search"/>
							<input type="text" class="ctech-form-control search-input" name="q" placeholder="<?php echo JText::_('COM_SELLACIOUS_PRODUCTS_SEARCH_PLACEHOLDER'); ?>" title="">
							<div class="btn-group search-btn">
								<button type="submit" disabled class="ctech-btn ctech-btn-primary"><i class="fa fa-search"></i></button>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
<?php
}
