<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;
use Sellacious\LongTexts\LongTextHelper;

try
{
	$configurations = ProductsHelper::addBlockConfigurations('products-list', array('products'));

	ProductsHelper::addSplCategoryStyles();
	ProductsHelper::addScriptAndStyles($configurations['block_style']);
	ProductsHelper::registerVueTemplates($configurations['block_style']);

	switch ($configurations['list_pagination_type'])
	{
		default:
		case 'pages':
			JHtml::_('ctech.vueTemplate', 'vue-template-list-paginator', __DIR__ . '/paginator.vue');
			break;
		case 'more':
			JHtml::_('ctech.vueTemplate', 'vue-template-list-paginator', __DIR__ . '/paginator_more.vue');
			break;
		case 'scroll':
			JHtml::_('ctech.vueTemplate', 'vue-template-list-paginator', __DIR__ . '/paginator_scroll.vue');
			break;
	}

	$config     = ConfigHelper::getInstance('com_sellacious');
	$catId      = $this->state->get('filter.category_id');
	$showHeader = $config->getBool('product_list_category_header', true);
	$showFooter = $config->getBool('product_list_category_footer', true);

	if ($showHeader && $catId > 0)
	{
		$category = $this->helper->category->getItem($catId);
		$this->viewOpts->set('category_description.header', $category->description);
	}

	if ($showFooter && $catId > 0)
	{
		$catFooterDesc = LongTextHelper::getContents('categories', $catId, 'category_footer_description');
		$this->viewOpts->set('category_description.footer', $catFooterDesc);
	}

	include_once __DIR__ . '/default_banner.php';

	$this->document->addScriptOptions('com_sellacious.products.state', $this->viewOpts->toArray());
	$this->document->addScriptOptions('sellacious.product.params.module-products-list', $configurations);

	JHtml::_('script', 'com_sellacious/util.cart.aio.js', array('relative' => true, 'version' => S_VERSION_CORE));
	JHtml::_('script', 'com_sellacious/fe.view.sellacious.js', array('relative' => true, 'version' => S_VERSION_CORE));
	JHtml::_('script', 'com_sellacious/isotope.pkgd.min.js', array('relative' => true, 'version' => S_VERSION_CORE));
	JHtml::_('script', 'com_sellacious/fe.view.products.js', array('relative' => true, 'version' => S_VERSION_CORE));
	JHtml::_('script', 'com_sellacious/fe.view.products.vue.js', array('relative' => true, 'version' => S_VERSION_CORE));
	JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('relative' => true, 'version' => S_VERSION_CORE));
	JHtml::_('stylesheet', 'com_sellacious/fe.view.products.vue.css', array('relative' => true, 'version' => S_VERSION_CORE));

	JText::script('COM_SELLACIOUS_SORT_BY');
	JText::script('COM_SELLACIOUS_PRODUCTS_ORDERING_ORDER_COUNT');
	JText::script('COM_SELLACIOUS_PRODUCTS_ORDERING_RATING');
	JText::script('COM_SELLACIOUS_PRODUCTS_ORDERING_NEWEST_FIRST');
	JText::script('COM_SELLACIOUS_PRODUCTS_ORDERING_PRICE_ASC');
	JText::script('COM_SELLACIOUS_PRODUCTS_ORDERING_PRICE_DESC');
	JText::script('COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON');
	JText::script('COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON_LOADING');
}
catch (Exception $e)
{

}

?>

<div class="ctech-wrapper" >

	<div class="ctech-container-fluid">
		<div class="ctech-row">
			<div class="ctech-col-lg-12">
				<?php
				echo $this->loadTemplate('bar');
				echo $this->loadTemplate('switcher');
				echo '<div class="ctech-wrapper" id="products-list-page">';
				echo file_get_contents(__DIR__ . '/banner.vue');
				echo file_get_contents(__DIR__ . '/default.vue');
				echo '</div>';
				?>
			</div>
		</div>
	</div>

</div>
