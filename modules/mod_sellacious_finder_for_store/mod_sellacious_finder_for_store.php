<?php
/**
 * @version     2.6.2
 * @package     Sellacious Finder Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\Uri\Uri;

defined('_JEXEC') or die;

jimport('sellacious.loader');

require_once __DIR__ . '/helper.php';

$isValid = ModSellaciousFinderForStoreHelper::validate();

if ($isValid)
{
	/** @var  Joomla\Registry\Registry $params */
	$helper = SellaciousHelper::getInstance();

	$search_layout           = (string) $params->get('search_layout', 'default');
	$full_width              = (int) $params->get('full_width', 1);
	$input_width             = (int) $params->get('input_width', 200);
	$display_label           = (int) $params->get('display_label', 1);
	$label_value             = (string) $params->get('label_value', 'Search');
	$finder_placeholder      = (string) $params->get('finder_placeholder', 'Search…');
	$button_type             = (string) $params->get('button_type', 'icon');
	$button_text             = (string) $params->get('button_text', 'Search');
	$button_position         = (string) $params->get('button_position', 'right');
	$show_products_results   = (int) $params->get('products.show', 1);
	$show_product_image      = (int) $params->get('products.show_image', 1);
	$show_product_category   = (int) $params->get('products.show_category', 1);
	$show_product_sku        = (int) $params->get('products.show_sku', 1);
	$show_product_mfr        = (int) $params->get('products.show_mfr', 1);
	$show_product_price      = (int) $params->get('products.show_price', 1);
	$product_order           = (int) $params->get('products.ordering', 1);
	$show_categories_results = (int) $params->get('categories.show', 1);
	$categories_redirect     = (int) $params->get('categories.result_redirect', 1);
	$show_categories_image   = (int) $params->get('categories.show_image', 1);
	$categories_order        = (int) $params->get('categories.ordering', 1);
	$class_sfx               = (string) $params->get('moduleclass_sfx', '');
	$show_category_results   = 0;
	$category_redirect       = 1;
	$show_category_image     = 1;

	$search_order = array('void' => -999);

	if ($show_products_results)
	{
		$search_order['products'] = $product_order;
	}

	if ($show_categories_results)
	{
		$search_order['categories'] = $categories_order;
	}

	asort($search_order);

	$search_order = array_flip(array_keys($search_order));

	unset($search_order['void']);

	$app   = JFactory::getApplication();
	$uri   = new Uri('index.php');
	$id    = $app->input->getInt('id') ?: $app->input->getInt('shop_uid');
	$query = array(
		'option' => 'com_sellacious',
		'task'   => 'search.suggest',
		'format' => 'json',
		'tmpl'   => 'component',
		'search' => $search_order,
		'seller' => $id,
	);

	$uri->setQuery($query);

	$ajaxUrl = JRoute::_($uri->toString(), false);

	require JModuleHelper::getLayoutPath('mod_sellacious_finder_for_store', $search_layout);
}
