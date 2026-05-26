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

use Joomla\CMS\Object\CMSObject;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Database\Table\Sort\TableSort;
use Sellacious\Search\SearchHelper;
use Sellacious\Search\SearchIndex;

/**
 * Methods supporting a list of products records
 *
 * @since  1.0.0
 */
class SellaciousModelProducts extends SellaciousModelList
{
	/**
	 * @var   ProductsCacheReader
	 *
	 * @since   2.4.0
	 */
	protected $loader;

	/**
	 * Constructor
	 *
	 * @param   array  $config  An optional associative array of configuration settings
	 *
	 * @see     JControllerLegacy
	 *
	 * @throws  Exception
	 *
	 * @since   1.6
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'local_sku',
				'product_type',
				'product_active',
				'manufacturer_company',
				'product_title',
				'variant_count',
				'language',
				'seller_count',
				'owner_uid',
				'owner_name',
				'total_stock_capacity',
				'total_order_count',
				'total_order_units',
				'product_min_price_fx',
				'product_max_price_fx',
				'product_created',
				'product_id',
				'created_by',
				'category_title',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Get the filter form
	 *
	 * @param   array    $data      Data
	 * @param   boolean  $loadData  Load current data
	 *
	 * @return  JForm|bool  The JForm object or false
	 *
	 * @since   1.5.3
	 */
	public function getFilterForm($data = array(), $loadData = true)
	{
		$form = parent::getFilterForm($data, $loadData);

		if ($form instanceof JForm)
		{
			$config      = ConfigHelper::getInstance('com_sellacious');
			$defLanguage = JFactory::getLanguage();
			$tag         = $defLanguage->getTag();
			$languages   = JLanguageHelper::getContentLanguages();

			$languages = array_filter($languages, function ($item) use ($tag) { return ($item->lang_code != $tag); });

			if (!count($languages))
			{
				$form->removeField('language', 'filter');
			}

			if (count($config->getArray('product_unique_fields')) > 0)
			{
				$field = $form->getField('visibility', 'filter');

				$field->addOption(JText::sprintf('COM_SELLACIOUS_OPTION_SELECT_VISIBLITY_HIDDEN_DUPLICATES'), ['value' => 'hidden_duplicates']);
			}
		}

		return $form;
	}

	/**
	 * Build an SQL query to load the list data [Unused]
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   1.6
	 */
	protected function getListQuery()
	{
		return $this->getDbo()->getQuery()->select(1)->where(0);
	}

	/**
	 * Method to get an array of data items.
	 *
	 * @param   bool  $refresh
	 *
	 * @return  mixed  An array of data items on success, false on failure.
	 *
	 * @since   2.4.0
	 */
	public function getItems(bool $refresh = false)
	{
		try
		{
			$caching = JFactory::getConfig()->get('caching') >= 1;
			$jCache  = JCache::getInstance('output', array('caching' => true));

			if ($caching && !$refresh)
			{
				$key    = md5(serialize($this->getState()->getProperties()));
				$items  = $jCache->get($key, 'product_cache');

				if ($items !== false)
				{
					return $items;
				}
			}

			$res = $this->getCacheItems($refresh);

			// Count and list need to be in sync
			$total = $this->getTotal(false);

			if ($caching)
			{
				$key = $this->getCacheKey();

				$jCache->store($res, $key, 'product_cache');
				$jCache->store($total, $key . '_total', 'product_cache');
			}

			return $res;
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}
	}

	/**
	 * Method to get the total number of items for the data set.
	 * 
	 * @param   bool  $cached
	 *
	 * @return  integer  The total number of items available in the data set.
	 *
	 * @since   2.4.0
	 */
	public function getTotal(bool $cached = true)
	{
		if ($cached)
		{
			$caching = JFactory::getConfig()->get('caching') >= 1;

			if ($caching)
			{
				$key    = md5(serialize($this->getState()->getProperties()));
				$jCache = JCache::getInstance('output', array('caching' => true));
				$total  = $jCache->get($key . '_total', 'product_cache');

				if ($total !== false)
				{
					return $total;
				}
			}
		}

		if (isset($this->loader))
		{
			try
			{
				return $this->loader->getTotal();
			}
			catch (Exception $e)
			{
				$this->app->enqueueMessage($e->getMessage());

				return 0;
			}
		}

		return 0;
	}

	/**
	 * Get first page cache key which will be used to store data
	 *
	 * @return  string
	 *
	 * @since   2.6.2
	 */
	protected function getCacheKey(): string
	{
		$config  = ConfigHelper::getInstance('com_sellacious');
		$allowed = $config->get('allowed_product_type');

		$state = new CMSObject([
			'task'                   => null,
			'filter.search'          => "",
			'filter.state'           => "",
			'filter.type'            => $allowed !== 'both' ? $allowed : "",
			'filter.category'        => "",
			'filter.category_status' => "",
			'filter.manufacturer'    => "",
			'filter.visibility'      => "",
			'list.ordering'          => "",
			'list.direction'         => "",
			'list.fullordering'      => "",
			'list.limit'             => 20,
			'list.start'             => 0.0,
		]);

		return md5(serialize($state->getProperties()));
	}

	/**
	 * Get list items from products cache
	 *
	 * @param    bool   $all
	 *
	 * @return   stdClass[]
	 *
	 * @throws   Exception
	 *
	 * @since    2.4.0
	 */
	public function getCacheItems($all = false)
	{
		$this->loader = new ProductsCacheReader;

		$columns = array(
			'category',
			'category_id',
			'local_sku',
			'product_type',
			'product_active',
			'product_title',
			'manufacturer_company',
			'manufacturer_state',
			'variant_count',
			'language',
			'seller_count',
			'owner_uid',
			'owner_name',
			'total_stock_capacity',
			'total_order_count',
			'total_order_units',
			'product_min_price_fx',
			'product_max_price_fx',
			'product_created',
			'group_invalid_reasons',
			'is_visible'
		);

		$this->loader->addSelect(new SelectField('product_id'), true);

		foreach ($columns as $column)
		{
			$this->loader->addSelect(new SelectField($column));
		}

		$this->filterSearch($this->loader, $all);

		$ordering = $this->getState('list.fullordering', 'product_created DESC');
		$parts    = explode(' ', trim($ordering));

		if ($parts && $parts[0] !== '')
		{
			$dir = isset($parts[1]) && strtoupper($parts[1]) === 'DESC' ? TableSort::SORT_DESC : TableSort::SORT_ASC;

			$this->loader->addSort(new TableSort($parts[0], $dir));
		}

		$this->loader->filterValue('is_first', 1);

		$catId = $this->getState('filter.category', 1);

		if ($catId > 1)
		{
			$this->loader->setFrom('products_' . $catId);
		}

		$visibility = $this->getState('filter.visibility');

		if ($visibility)
		{
			if ($visibility === 'visible')
			{
				// As is_first = 1 will be always one of visible if exists, we wont need to filter from variants to avoid large memory consumption
				$this->loader->addFilter(new FilterElement('>', 'is_visible', 0));
			}
			else
			{
				$idsLoader = new ProductsCacheReader;

				$idsLoader->addSelect(new SelectField('product_id'));
				$this->filterSearch($idsLoader);

				if ($catId > 1)
				{
					$idsLoader->setFrom('products_' . $catId);
				}

				switch($visibility)
				{
					case 'no_mfr':
						$or = new FilterSet('or');

						$or->addElement(new FilterElement('=', 'manufacturer_id', 0));
						$or->addElement(new FilterElement('=', 'manufacturer_state', 0));

						$idsLoader->addFilter($or);
						break;
					case 'hidden':
						$idsLoader->addFilter(new FilterElement('=', 'is_visible', 0));
						break;
					case 'hidden_out_of_stock':
						$idsLoader->addFilter(new FilterElement('=', 'no_stock', 2));
						break;
					case 'hidden_insufficient_stock':
						$idsLoader->addFilter(new FilterElement('=', 'no_stock', 1));
						break;
					case 'hidden_not_listed':
						$idsLoader->addFilter(new FilterElement('!=', 'is_listed', 1));
						break;
					case 'hidden_duplicates':
						$idsLoader->addFilter(new FilterElement('>', 'duplicate_product_id', 0));
						break;
				}

				$ids = ArrayHelper::getColumn($idsLoader->getItems(), 'product_id');

				$this->loader->addFilter(new FilterElement('in', 'product_id', ArrayHelper::arrayUnique($ids)));
			}
		}

		$items = $this->loader->getItems($this->getStart(), $this->getState('list.limit'));

		return $this->processList($items);
	}

	/**
	 * Filter the list query by search text and other filters
	 *
	 * @param   ProductsCacheReader  $loader
	 * @param   bool                 $all     Load all when no match
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function filterSearch($loader, $all = false)
	{
		$search     = $this->getState('filter.search');
		$categoryId = $this->getState('filter.category');

		if ($search)
		{
			if (stripos($search, 'id:') === 0)
			{
				$loader->filterValue('product_id', (int) substr($search, 3));
			}
			elseif (stripos(strtolower($search), 'sku:') === 0)
			{
				$kw = substr($search, 4);
				$or = new FilterSet('or');

				$or->addElement(new FilterElement('str_contains', 'local_sku', $kw));
				$or->addElement(new FilterElement('str_contains', 'marketplace_sku', $kw));
				$or->addElement(new FilterElement('str_contains', 'manufacturer_sku', $kw));

				$loader->addFilter($or);
			}
			elseif (stripos(strtolower($search), 't:') === 0)
			{
				$loader->addFilter(new FilterElement('str_contains', 'product_title', substr($search, 2)));
			}
			else
			{
				try
				{
					$cache = new ProductsCacheReader;

					$cache->addSelect(new SelectField('product_id'), true);

					SearchHelper::addSearchFilter($cache, SearchIndex::split($search));

					$pks = array_unique(ArrayHelper::getColumn($cache->getItems(), 'product_id'));

					$this->loader->addFilter(new FilterElement('in', 'product_id', $pks));
				}
				catch (Exception $e)
				{
					// Ignore
				}
			}
		}

		// Filter by published state
		$state = $this->getState('filter.state');

		if (is_numeric($state))
		{
			$loader->filterValue('product_active', (int) $state);
		}
		elseif ($state === '*')
		{
			$loader->filterValue('product_active', array(-2, -1, 0, 1));
		}
		else
		{
			$loader->filterValue('product_active', array(-1, 0, 1));
		}

		// Filter by category
		if ($categoryId >= 1)
		{
			try
			{
				$suffix = $categoryId;

				if ($categoryId == 1)
				{
					$suffix = 'uncategorized';
				}
				// To detect a "table not found" error early.
				$checkLoader = new ProductsCacheReader;

				$checkLoader->setFrom('products_' . $suffix);

				$checkLoader->getItem();

				$loader->setFrom('products_' . $suffix);
			}
			catch (Exception $e)
			{
				$loader->fallacy();

				return;
			}
		}

		if ($categoryStatus = $this->getState('filter.category_status'))
		{
			$loader->filterInJsonArray('category_status', null, $categoryStatus);
		}

		if ($type = $this->getState('filter.type'))
		{
			$loader->filterValue('product_type', $type);
		}

		$manufacturerId = $this->getState('filter.manufacturer', '');

		// Zero is a filter choice, hence we need to handle the case
		if ($manufacturerId !== '')
		{
			if ($manufacturerId > 0)
			{
				$loader->filterValue('manufacturer_id', (int) $manufacturerId);
				$loader->filterValue('manufacturer_state', 1);
			}
			else
			{
				$or = new FilterSet('or');

				$or->addElement(new FilterElement('=', 'manufacturer_id', 0));
				$or->addElement(new FilterElement('=', 'manufacturer_state', 0));

				$loader->addFilter($or);
			}
		}

		$canDo  = AccessHelper::getAllowed('com_sellacious');
		$config = ConfigHelper::getInstance('com_sellacious');

		// Filter by managed by
		if ($canDo->get('product.list'))
		{
			if ($uid = $this->getState('filter.owner_uid'))
			{
				$loader->filterValue('owner_uid', (int) $uid);
			}
		}
		elseif ($canDo->get('product.list.own'))
		{
			$me = JFactory::getUser();

			// Own may include own brand (even if not actually owned)
			$or = new FilterSet('or');

			$or->addElement(new FilterElement('=', 'owner_uid', $me->id));
			$or->addElement(new FilterElement('set_contains', 'seller_list', $me->id));

			if ($config->getBool('manufacturer_allow_manage'))
			{
				$or->addElement(new FilterElement('=', 'manufacturer_id', $me->id));
			}

			$loader->addFilter($or);
		}
		elseif (!$all)
		{
			$loader->fallacy();
		}

		// Filter by language
		if ($lang = $this->getState('filter.language'))
		{
			$loader->filterValue('language', $lang);
		}
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.5.0
	 */
	protected function processList($items)
	{
		foreach ($items as &$item)
		{
			$item->categories            = array_filter(json_decode($item->category, true)) ?: [];
			$item->category_ids          = json_decode($item->category_id, true) ?: [];
			$item->group_invalid_reasons = json_decode($item->group_invalid_reasons, true) ?: [];
			$item->invalid_reasons       = [];

			foreach ($item->group_invalid_reasons as $key => $value)
			{
				$item->invalid_reasons[] = $key . ': ' . implode(',', $value);
			}
		}

		return $items;
	}
}
