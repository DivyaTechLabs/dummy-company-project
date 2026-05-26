<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Sort\TableSort;
use Sellacious\Event\EventHelper;
use Sellacious\Price\PriceHelper;
use Sellacious\Search\SearchHelper;
use Sellacious\Search\SearchIndex;
use Sellacious\Template\ProductCacheDescriptionsTemplate;

/**
 * Methods supporting a list of Products
 *
 * @since   1.0.0
 */
class SellaciousModelProducts extends SellaciousModelList
{
	/**
	 * The handler to load products records from cache db
	 *
	 * @var   ProductsCacheReader
	 *
	 * @since   2.4.0
	 */
	protected $loader;

	/**
	 * The configuration values for component
	 *
	 * @var   Config
	 *
	 * @since   2.4.0
	 */
	protected $config;

	/**
	 * Constructor
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JControllerLegacy
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id',
				'product_id',
				'title',
				'product_title',
			);
		}

		parent::__construct($config);

		$this->loader = new ProductsCacheReader;
		$this->config = ConfigHelper::getInstance('com_sellacious');
	}

	/**
	 * Method to auto-populate the model state
	 *
	 * This method should only be called once per instantiation and is designed
	 * to be called on the first call to the getState() method unless the model
	 * configuration flag to ignore the request is set
	 *
	 * Note: Calling getState in this method will result in recursion
	 *
	 * @param   string  $ordering   An optional ordering field
	 * @param   string  $direction  An optional direction (asc|desc)
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		$this->checkFilterQuery();

		$this->app->setUserState($this->context . '.filter', array());

		parent::populateState($ordering, $direction);

		$search = $this->app->input->getString('q');

		if ($search)
		{
			$this->state->set('filter.search', $search);
		}

		$catId = $this->app->input->getInt('category_id');

		if ($catId)
		{
			$this->state->set('filter.category_id', $catId);
		}

		$mfrId = $this->app->input->getInt('manufacturer_id');

		if ($mfrId)
		{
			$this->state->set('filter.manufacturer_id', $mfrId);
		}

		$value = $this->getName() === 'store' ? $this->app->input->getInt('id') : $this->app->input->getInt('shop_uid');

		if ($value)
		{
			$this->state->set('filter.shop_uid', $value);
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		$defaultOrdering = $config->get('products_default_ordering', 'order_max');
		$value           = $this->app->input->getString('custom_ordering', $defaultOrdering);

		if ($value)
		{
			$this->state->set('list.custom_ordering', $value);
		}

		$showOrderBy = $config->get('show_order_by', 1);
		$this->state->set('list.show_order_by', $showOrderBy);

		$arguments = array(
			'context' => 'com_sellacious.products',
			'loader'  => &$this->loader,
			'state'   => &$this->state,
		);

		EventHelper::trigger('onPopulateState', $arguments);
	}

	/**
	 * Method to get an array of data items
	 *
	 * @return  stdClass[]|boolean  An array of data items on success, false on failure
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getItems()
	{
		$state = $this->getState();
		$store = serialize($state->getProperties());

		if (isset($this->cache[$store]))
		{
			return $this->cache[$store];
		}

		try
		{
			// Get from JCache if enabled in Joomla
			$key     = md5($store);
			$caching = JFactory::getConfig()->get('caching') >= 1;

			if ($caching)
			{
				$jCache = JCache::getInstance('output', array('caching' => true));
				$items  = $jCache->get($key, 'product_cache');

				if ($items)
				{
					return $this->cache[$store] = $items;
				}
			}

			$this->prepareLoader();

			$limit = $state->get('list.limit', 20);
			$items = $this->loader->getItems($this->getStart(), $limit > 0 ? $limit : 20);
			$items = $this->processList($items);

			if ($caching)
			{
				$jCache->store($items, $key, 'product_cache');
			}

			$this->cache[$store] = $items;
		}
		catch (Exception $e)
		{
			if ($e->getCode() === 404)
			{
				throw new Exception($e->getMessage(), 404);
			}

			$this->setError($e->getMessage());

			return false;
		}

		return $this->cache[$store];
	}

	/**
	 * Returns a record count for the query
	 *
	 * @param   JDatabaseQuery  $query  The query
	 *
	 * @return  integer  Number of rows for query
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function _getListCount($query)
	{
		$state   = $this->getState();
		$store   = serialize($state->getProperties());
		$key     = md5($store);
		$caching = JFactory::getConfig()->get('caching') >= 1;

		// Get total from JCache if enabled in Joomla
		if ($caching)
		{
			$jCache = JCache::getInstance('output', array('caching' => true));
			$total  = $jCache->get('total.' . $key, 'product_cache');

			if ($total !== null && $total !== false)
			{
				return (int) $total;
			}
		}

		$this->prepareLoader();

		$total = $this->loader->getTotal();

		if ($caching)
		{
			$jCache->store($total, 'total.' . $key, 'product_cache');
		}

		return (int) $total;
	}

	/**
	 * Method to prepare the list query for cache loader
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function prepareLoader()
	{
		static $map = array();

		// Do not process same object again
		$sig = spl_object_hash($this->loader);

		if (isset($map[$sig]))
		{
			return;
		}

		$map[$sig] = true;

		$state = $this->getState();

		$this->processQuery();

		$arguments = array(
			'context' => 'com_sellacious.products',
			'loader'  => &$this->loader,
			'state'   => &$state,
		);

		EventHelper::trigger('onFetchCacheItems', $arguments);
	}

	/**
	 * Method to process the list query with filters and sorting
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processQuery()
	{
		$tag = JFactory::getLanguage()->getTag();

		$this->loader->filterValue('language', array($tag, '*', ''));

		$catId = $this->getState('filter.category_id', 1);

		if ($catId > 1)
		{
			$cat = $this->helper->category->getItem(['id' => $catId, 'state' => 1]);

			if ($cat->id === null)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_CATEGORY_NOT_FOUND'), 404);
			}

			try
			{
				$loader = new ProductsCacheReader;

				$loader->setFrom('products_' . $catId);

				$loader->getItem();

				$this->loader->setFrom('products_' . $catId);
			}
			catch (Exception $e)
			{
				$this->loader->fallacy();

				return;
			}
		}

		// Filter by manufacturer
		if ($manufacturerId = $this->getState('filter.manufacturer_id'))
		{
			$this->loader->filterValue('manufacturer_id', (int) $manufacturerId);
		}

		$storeId = $this->getState('filter.shop_uid', 0);

		if ($storeId > 0)
		{
			// This filter exists in Filter module (store filter) in multi-select mode
			$this->loader->filterValue('seller_uid', (int) $storeId);
		}

		$this->loader->addFilter(new FilterElement('>', 'is_visible', 0));
		$this->loader->addFilter(new FilterElement('!=', 'category_id', '[]'));

		$config  = ConfigHelper::getInstance('com_sellacious');
		$keyword = $this->getState('filter.search');
		$words   = SearchIndex::split($keyword);

		if (count($words) > 0)
		{
			SearchHelper::addSearchFilter($this->loader, $words);
		}
		else
		{
			$multiVariant = $config->getInt('multi_variant', 0);

			// If variants are configured to be shown as option to product but still to remain hidden
			if ($multiVariant === 3)
			{
				$this->loader->addFilter(new FilterElement('=', 'variant_id', 0));
			}

			if ($storeId)
			{
				$this->loader->addFilter(new FilterElement('=', 'is_seller_preferred', 1));
			}
			else
			{
				$this->loader->addFilter(new FilterElement('=', 'is_preferred', 1));
			}
		}

		$defaultOrdering = $config->get('products_default_ordering', 'order_max');
		$orderCol        = $this->getState('list.custom_ordering', $defaultOrdering);

		if (!in_array($orderCol, array('newest', 'rating_max', 'price_min', 'price_max', 'order_max', 'product_introtext')))
		{
			$orderCol = $defaultOrdering;
		}

		$this->loader->addSort(new TableSort('sort_' . $orderCol, TableSort::SORT_ASC));
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items  List loaded from the listQuery
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.3.0
	 */
	protected function processList($items)
	{
		$descConfig = ConfigHelper::getInstance('com_sellacious', 'descriptions');

		if ($this->getState('filter.search') && count($items) > 0)
		{
			$items = $this->helper->product->getFilteredSearchResults($items);
		}

		foreach ($items as $item)
		{
			$item->category          = is_string($item->category) ? json_decode($item->category, true) : (array) $item->category;
			$item->category_ext      = is_string($item->category_ext) ? json_decode($item->category_ext, true) : (array) $item->category_ext;
			$item->spl_category      = is_string($item->spl_category) ? json_decode($item->spl_category, true) : (array) $item->spl_category;
			$item->product_rating    = is_string($item->product_rating) ? json_decode($item->product_rating) : $item->product_rating;
			$item->product_features  = is_string($item->product_features) ? json_decode($item->product_features) : $item->product_features;

			$template = new ProductCacheDescriptionsTemplate($item);

			if (strlen(trim(strip_tags($item->product_introtext))) < 1)
			{
				$item->product_introtext = $template->parse($descConfig->get('introtext', ''));
			}
			else
			{
				$item->product_introtext = $template->parse($item->product_introtext);
			}

			$item->stock_capacity = $this->helper->product->generateRandomStockIfZero($item);

			$handler = PriceHelper::getHandler($item->pricing_type);

			$handler->processCacheProduct($item);
		}

		return $items;
	}

	/**
	 * Method to parse the filter arguments added by filter module in query string
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function checkFilterQuery()
	{
		$order = $this->app->input->get('order', '', 'string');
		$dir   = $this->app->input->get('dir', '', 'string');

		$this->app->input->set('order', null);
		$this->app->input->set('dir', null);

		if ($order)
		{
			$this->app->input->set('filter_order', $order);
			$this->app->input->set('filter_order_Dir', $dir ?: 'ASC');
		}
	}
}
