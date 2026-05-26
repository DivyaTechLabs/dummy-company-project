<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Price\PriceHelper;

class ProductsHelper
{
	/**
	 * Add the style declarations for special category products
	 *
	 * @param   string  $selector  The selector for the container element
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function addSplCategoryStyles($selector = '.product-block-wrap')
	{
		static $cache = array();

		if (!isset($cache[$selector]))
		{
			$doc    = JFactory::getDocument();
			$helper = SellaciousHelper::getInstance();
			$style  = $helper->splCategory->getCss($selector);

			if ($style)
			{
				$doc->addStyleDeclaration($style);
			}

			$cache[$selector] = $style;
		}

		return $cache[$selector];
	}

	/**
	 * Add the vue templates for product blocks
	 *
	 * @param   string  $block_style
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function registerVueTemplates($block_style)
	{
		$options = array('relative' => true);

		JHtml::_('ctech.vueTemplate', 'vue-product-block-' . $block_style, "sellacious/product/designs/{$block_style}/block-{$block_style}.vue", $options);
		JHtml::_('ctech.vueTemplate', 'ctech-modal-layout', 'sellacious/product/modal.vue', $options);
		JHtml::_('ctech.vueTemplate', 'vue-product-quick-view', 'sellacious/product/QuickView.vue', $options);

		$handlers = PriceHelper::getHandlers();

		foreach ($handlers as $handler)
		{
			$instance = PriceHelper::getHandler($handler->name);

			$instance->renderVueLayout();
		}
	}

	/**
	 * Method to get the configuration options for products grid
	 *
	 * @param   string    $layout
	 * @param   string    $contextId
	 * @param   string[]  $contexts
	 * @param   string    $block_style
	 * @param   Registry  $params
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function addBlockConfigurations($contextId, $contexts, $layout = null, $block_style = null, &$params = null)
	{
		$app    = JFactory::getApplication();
		$config = ConfigHelper::getInstance('com_sellacious');
		$view   = $app->input->getCmd('view');
		$values = array(
			'categories'                => array(),
			'class_sfx'                 => '',
			'display_delivery_slots'    => '1',
			'displayaddtocartbtn'       => '1',
			'displaybuynowbtn'          => '1',
			'displaycomparebtn'         => '1',
			'displayquickviewbtn'       => '1',
			'displayratings'            => '1',
			'displayproductprice'       => '1',
			'featurelist'               => '1',
			'header_class'              => '',
			'header_tag'                => 'h3',
			'module_tag'                => 'div',
			'section_desc'              => '',
			'section_title'             => '',
			'splcategory'               => '',
			'standout_special_category' => '1',
			'style'                     => '0',
			'total_products'            => '50',
			'layout'                    => 'grid',
		);

		if ($params instanceof Registry)
		{
			foreach ($values as $key => $value)
			{
				$params->def($key, $value);
			}
		}
		else
		{
			$params = new Registry($values);
		}

		$uri      = JUri::getInstance();
		$helper   = SellaciousHelper::getInstance();
		$contexts = $contexts ? (array) $contexts : array('products');

		$configurations = array();

		$configurations['login_url']                  = JRoute::_('index.php?option=com_users&view=login&return=' . base64_encode($uri), false);
		$configurations['c_currency']                 = $helper->currency->current('code_3');
		$configurations['product_detail_page']        = $config->get('product_detail_page');
		$configurations['allow_rating']               = $config->get('product_rating');
		$configurations['show_zero_rating']           = $config->get('show_zero_rating');
		$configurations['login_to_see_price']         = $config->get('login_to_see_price', 0);
		$configurations['disable_checkout']           = $config->get('disable_checkout');
		$configurations['security']                   = $config->get('contact_spam_protection');
		$configurations['price_display']              = $config->get('product_price_display');
		$configurations['image_height']               = $config->get('products_image_height', 220);
		$configurations['products_image_size']        = $config->get('products_image_size_adjust', 'contain');
		$configurations['show_thumbs']                = $config->get('products_block_thumbs');
		$configurations['rating_pages']               = $config->getArray('product_rating_display');
		$configurations['features_pages']             = $config->getArray('product_features_list');
		$configurations['compare_pages']              = $config->getArray('product_compare_display');
		$configurations['cart_pages']                 = $config->getArray('product_add_to_cart_display');
		$configurations['buynow_pages']               = $config->getArray('product_buy_now_display');
		$configurations['show_modal']                 = $config->getArray('product_quick_detail_pages');
		$configurations['price_d_pages']              = $config->getArray('product_price_display_pages');
		$configurations['display_stock_product_list'] = $config->getInt('display_stock_in_product_list');
		$configurations['list_pagination_type']       = $config->getString('list_pagination_mode');
		$configurations['context']                    = $contexts;
		$configurations['module_id']                  = $contextId;
		$configurations['mod_params']                 = $params->toArray();
		$configurations['precision']                  = CURRENCY_PRECISION;
		$configurations['block_style']                = $block_style ?: $config->get('product-block-layout', 'default');
		$configurations['block_enable_detail_btn']    = $config->get('product_block_enable_detail_page_btn');
		$configurations['width_class']                = '';
		$configurations['grid_columns']               = $config->getInt('products_cols', 4);

		if ($layout === null)
		{
			$layout          = $config->getString('list_style');
			$switcherOptions = array_filter($config->getArray('list_switcher_display'));

			if (!in_array($layout, $switcherOptions))
			{
				$layout = reset($switcherOptions) ?: 'grid';
			}

			$configurations['page_layout']           = $layout;
			$configurations['list_switcher_options'] = $switcherOptions;
		}

		if ($layout === 'grid' || $layout === 'masonry' || $layout === 'list')
		{
			$widths = array(
				'2' => 'ctech-col-sm-6 ctech-col-12',
				'3' => 'ctech-col-md-4 ctech-col-sm-6 ctech-col-12',
				'4' => 'ctech-col-lg-3 ctech-col-md-4 ctech-col-sm-6 ctech-col-12',
				'5' => 'ctech-col-c5 ctech-col-lg-3 ctech-col-md-4 ctech-col-sm-6 ctech-col-12',
			);

			$configurations['width_class'] = ArrayHelper::getValue($widths, $config->get('products_cols', 4));
		}

		if ($view === 'store' || $view === 'wishlist' || $view === 'products')
		{
			$configurations['show_price'] = in_array('products', (array) $config->get('product_price_display_pages'));
		}
		elseif ($view === 'categories')
		{
			$configurations['show_price'] = in_array('categories', (array) $config->get('product_price_display_pages'));
		}
		elseif (in_array('module', $contexts))
		{
			$configurations['show_price'] = true;
		}
		else
		{
			$configurations['show_price'] = true;
		}

		return $configurations;
	}

	/**
	 * Add js and css for products list
	 *
	 * @param   string  $block_style
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function addScriptAndStyles($block_style)
	{
		JHtml::_('behavior.core');
		JHtml::_('jquery.framework');
		JHtml::_('ctech.bootstrap');

		JHtml::_('script', 'sellacious/vue.min.js', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('script', 'sellacious/vue.product.block.js', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('script', 'com_sellacious/util.product-block.height.js', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('script', 'sellacious/owl.carousel.js', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'sellacious/owl.carousel.min.css', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'sellacious/owl-custom.css', array('relative' => true, 'version' => S_VERSION_CORE));

		JHtml::_('script', 'com_sellacious/util.cart.aio.js', array('relative' => true, 'version' => S_VERSION_CORE));

		JHtml::_('script', 'com_sellacious/util.modal.js', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'com_sellacious/util.modal.css', array('relative' => true, 'version' => S_VERSION_CORE));

		JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('relative' => true, 'version' => S_VERSION_CORE));

		JHtml::_('script', 'com_sellacious/fe.view.sellacious.js', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.aio.css', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.css', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'com_sellacious/util.rating.css', array('relative' => true, 'version' => S_VERSION_CORE));

		JHtml::_('stylesheet', "sellacious/product.block-{$block_style}.css", array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'sellacious/product.quickview.css', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'sellacious/product.price-queryform.css', array('relative' => true, 'version' => S_VERSION_CORE));

		JText::script('COM_SELLACIOUS_PRODUCTS_ADD_TO_CART');
		JText::script('COM_SELLACIOUS_PRODUCTS_BUY_NOW');
		JText::script('COM_SELLACIOUS_PRODUCTS_COMPARE');
		JText::script('COM_SELLACIOUS_PRODUCTS_QUICK_VIEW');
		JText::script('COM_SELLACIOUS_PRODUCTS_DELIVERY_SLOTS');
		JText::script('COM_SELLACIOUS_PRODUCTS_OFFER');
		JText::script('COM_SELLACIOUS_PRODUCT_PRICING_LOGIN_TO_VIEW');
		JText::script('COM_SELLACIOUS_PRODUCT_PRICING_TYPE_CALL_CALL_US');
		JText::script('COM_SELLACIOUS_PRODUCT_PRICING_TYPE_EMAIL_EMAIL_US');
		JText::script('COM_SELLACIOUS_PRODUCT_PRICING_TYPE_QUERYFORM_OPEN_QUERY_FORM');
		JText::script('COM_SELLACIOUS_PRODUCTS_IN_STOCK');
		JText::script('COM_SELLACIOUS_PRODUCTS_OUT_OF_STOCK');
		JText::script('COM_SELLACIOUS_PRODUCTS_NOT_ENOUGH_STOCK');
		JText::script('COM_SELLACIOUS_PRODUCTS_GO_TO_PRODUCT');
		JText::script('COM_SELLACIOUS_PRODUCTS_QUANTITY');
		JText::script('COM_SELLACIOUS_PRODUCTS_CATEGORIES');
		JText::script('COM_SELLACIOUS_PRODUCT_PRICE_FREE');
		JText::script('COM_SELLACIOUS_PRODUCT_CHECKOUT_QUESTIONS_FORM_TITLE');
		JText::script('COM_SELLACIOUS_PRODUCT_STOCK_IN_CART');
		JText::script('COM_SELLACIOUS_PRODUCT_NO_MATCH_FILTER');
		JText::script('COM_SELLACIOUS_PRODUCT_DETAILS');
	}
}
