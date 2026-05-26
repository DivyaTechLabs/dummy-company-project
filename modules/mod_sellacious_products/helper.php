<?php
/**
 * @version     2.6.2
 * @package     Sellacious Products Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Database\Table\Sort\TableSort;
use Sellacious\Marketplace\CrossReference\RelatedGroup;
use Sellacious\Price\PriceHelper;

/**
 * @package   Sellacious Products Module
 *
 * @since     2.4.0
 */
class ModSellaciousProductsHelper
{
	/**
	 * @var   JApplicationCms
	 *
	 * @since   2.4.0
	 */
	protected $app;

	/**
	 * @var   SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * @var   ProductsCacheReader
	 *
	 * @since   2.4.0
	 */
	protected $loader;

	/**
	 * @var   Registry
	 *
	 * @since   2.4.0
	 */
	protected $params;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $module_type;

	/**
	 * Method to get products for a Module
	 *
	 * @param   Registry  $params  The module parameters
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getList(Registry $params)
	{
		$this->params = $params;
		$this->app    = JFactory::getApplication();
		$this->helper = SellaciousHelper::getInstance();
		$this->loader = new ProductsCacheReader;

		$this->loader->filterValue('is_visible', 0, '>');

		$this->module_type = $params->get('module_type', 'default');

		$this->getProductsDefault();

		switch ($this->module_type)
		{
			case 'latest':
				$this->getProductsLatest();
				break;
			case 'related':
				$this->getProductsRelated();
				break;
			case 'bestselling':
				$this->getProductsBestSelling();
				break;
			case 'recently_viewed':
				$this->getProductsRecentlyViewed();
				break;
			case 'seller':
				if ($this->params->get('current_page_seller_products'))
				{
					$this->getProductsOfCurrentSeller();
				}
				else
				{
					$this->getProductsSellerWise();
				}
				break;
			case 'special_cats':
				// Not implemented maybe?
				break;
		}

		try
		{
			$limit = $params->get('total_products', '10');

			$this->loader->addFilter(new FilterElement('=', 'is_preferred', 1));

			$items = $this->loader->getItems(0, $limit);

			if ($items)
			{
				$items = $this->processList($items);
			}

			return $items;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return array();
		}
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function processList(&$items)
	{
		foreach ($items as &$item)
		{
			$item->category         = is_string($item->category) ? json_decode($item->category, true) : $item->category;
			$item->category_ext     = is_string($item->category_ext) ? json_decode($item->category_ext, true) : $item->category_ext;
			$item->spl_category     = is_string($item->spl_category) ? json_decode($item->spl_category, true) : $item->spl_category;
			$item->product_rating   = is_string($item->product_rating) ? json_decode($item->product_rating) : $item->product_rating;
			$item->product_features = is_string($item->product_features) ? json_decode($item->product_features) : $item->product_features;

			$handler = PriceHelper::getHandler($item->pricing_type);

			$handler->processCacheProduct($item);
		}

		return $items;
	}

	protected function getProductsDefault()
	{
		$this->loader->filterValue('is_visible', 0, '>');

		// If variants are configured to be shown as option to product but still to remain hidden
		$config       = ConfigHelper::getInstance('com_sellacious');
		$multiVariant = $config->get('multi_variant', 0);

		if ($multiVariant == 3)
		{
			$this->loader->addFilter(new FilterElement('=', 'variant_id', 0));
		}

		$language = JFactory::getLanguage()->getTag();

		if ($language)
		{
			$this->loader->filterValue('language', array($language, '*', ''));
		}

		if (($this->module_type != 'related'))
		{
			$filter_products = $this->params->get('products');
			$filter_products = is_array($filter_products) ? $filter_products : explode(',', $filter_products);
			$filter_products = array_unique(array_filter($filter_products));

			if ($filter_products)
			{
				$filter_products = array_map('intval', $filter_products);

				$this->loader->filterValue('product_id', $filter_products, 'IN');
			}
		}

		$filter_categories = $this->params->get('categories');
		$filter_categories = is_string($filter_categories) ? array_filter(explode(',', $filter_categories)) : (array) $filter_categories;

		if ($filter_categories)
		{
			if (count($filter_categories) > 1)
			{
				// This will be slow due to JSON query
				$this->loader->filterIntersectJsonArray('category_id_ext', null, array_map('intval', $filter_categories));
			}
			else
			{
				$filter_cid = reset($filter_categories);

				if ($filter_cid > 1)
				{
					try
					{
						$tmp = new ProductsCacheReader;

						$tmp->setFrom('products_' . $filter_cid);
						$tmp->getItem();

						$this->loader->setFrom('products_' . $filter_cid);
					}
					catch (Exception $e)
					{
						$this->loader->fallacy();
					}
				}
			}
		}

		$spl_category = (int) $this->params->get('splcategory', 0);

		if ($spl_category)
		{
			// This will be slow due to JSON query
			$this->loader->filterInJsonArray('spl_cat_ids', null, $spl_category);
		}

		$orderCol = $this->params->get('ordering');

		if (!in_array($orderCol, array('newest', 'rating_max', 'price_min', 'price_max', 'order_max', 'product_introtext')))
		{
			$orderCol = $config->get('products_default_ordering', 'order_max');
		}

		$this->loader->addSort(new TableSort('sort_' . $orderCol, TableSort::SORT_ASC));
	}

	protected function getProductsRelated()
	{
		$productId       = 0;
		$filter_products = array();
		$related_for     = $this->params->get('related_for', '');
		$group_id        = $this->params->get('group_id', '');
		$related_type    = $this->params->get('related_type', 'related_to');

		if ($related_for === 'module' || $related_for === '')
		{
			$filter_products = $this->params->get('products');
			$filter_products = is_array($filter_products) ? $filter_products : array_map('intval', explode(',', $filter_products));
			$filter_products = array_unique(array_filter($filter_products));
		}

		if ($related_for === 'page' || $related_for === '')
		{
			$option = $this->app->input->getCmd('option');
			$view   = $this->app->input->getCmd('view');
			$pCode  = $this->app->input->getString('p');

			if ($option === 'com_sellacious' && $view === 'product' && $pCode)
			{
				$this->helper->product->parseCode($pCode, $productId, $variantId, $sellerUid);
			}
		}

		if ($productId)
		{
			$filter_products[] = $productId;

			$this->loader->filterValue('product_id', (int) $productId, '!=');
		}

		if ($filter_products)
		{
			$filter_products = array_map('intval', $filter_products);

			if ($group_id > 0)
			{
				$group = new RelatedGroup($group_id);

				if ($group->is_collection || $related_type == 'as_related')
				{
					$this->loader->filterIntersectJsonArray('related_products', $group_id, $filter_products);
				}
				elseif ($related_type == 'related_to')
				{
					$this->loader->filterIntersectJsonArray('related_parent_products', $group_id, $filter_products);
				}
			}
			else
			{
				// Nothing will be displayed if no group is selected
				$this->loader->fallacy();
			}

			$this->loader->addFilter(new FilterElement('except', 'product_id', $filter_products));
		}
		else
		{
			$this->loader->fallacy();
		}
	}

	protected function getProductsBestSelling()
	{
		$this->loader->filterValue('order_count', 0, '>');

		$this->loader->addSort(new TableSort('order_count', TableSort::SORT_DESC), true);
	}

	protected function getProductsRecentlyViewed()
	{
		$option = $this->app->input->getString('option');
		$view   = $this->app->input->getString('view');
		$pCode  = array();

		if ($option === 'com_sellacious' && $view === 'product')
		{
			$pCode = (array) $this->app->input->getString('p');
		}

		$session = JFactory::getSession();
		$codes   = $session->get('sellacious.lastviewed', array());
		$codes   = array_diff($codes, $pCode);

		if ($codes)
		{
			$this->loader->filterValue('code', $codes, 'IN');
		}
		else
		{
			$this->loader->fallacy();
		}
	}

	protected function getProductsSellerWise()
	{
		$sellerUid = null;

		// By seller uid or seller category id
		$showBy  = $this->params->get('products_by', 'sid');
		$exclude = (int) $this->params->get('exclude_on_detail');

		if ($exclude)
		{
			$option = $this->app->input->getCmd('option');
			$view   = $this->app->input->getCmd('view');
			$pCode  = $this->app->input->getString('p');
			$sId    = $this->app->input->getInt('id');

			if ($option === 'com_sellacious' && $view === 'product' && $pCode)
			{
				$this->helper->product->parseCode($pCode, $productId, $variantId, $sellerUid);
			}
			elseif ($option === 'com_sellacious' && $view === 'store' && $sId)
			{
				$sellerUid = $sId;
			}

			if ($showBy == 'sid')
			{
				$sid = $sellerUid;
			}
			else
			{
				$sid = $this->helper->seller->getCategory($sellerUid, true);
			}

			$sellers = $sid ? array($sid) : null;
		}
		else
		{
			$sellers = $this->params->get('sellers');
			$sellers = array_unique(array_filter(array_map('intval', explode(',', $sellers))));
		}

		if ($sellers)
		{
			$this->loader->filterValue($showBy == 'sid' ? 'seller_uid' : 'seller_catid', array_map('intval', $sellers), 'IN');
		}
	}

	/**
	 * Add filter to get products of the selected store
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function getProductsOfCurrentSeller()
	{
		$sellerUid = 0;
		$option    = $this->app->input->getCmd('option');
		$view      = $this->app->input->getCmd('view');
		$pCode     = $this->app->input->getString('p');
		$sId       = $this->app->input->getInt('id');

		if ($option === 'com_sellacious' && $view === 'product' && $pCode)
		{
			$this->helper->product->parseCode($pCode, $productId, $variantId, $sellerUid);
		}
		elseif ($option === 'com_sellacious' && $view === 'store' && $sId)
		{
			$sellerUid = $sId;
		}

		if ($sellerUid > 0)
		{
			$this->loader->filterValue('seller_uid', $sellerUid, '=');
		}
	}

	protected function getProductsLatest()
	{
		$this->loader->addSort(new TableSort('listing_start', TableSort::SORT_DESC), true);
		$this->loader->addSort(new TableSort('is_visible', TableSort::SORT_DESC));
	}
}
