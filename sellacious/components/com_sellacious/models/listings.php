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
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Database\Table\Sort\TableSort;

/**
 * Methods supporting a list of records
 *
 * @since  1.0.0
 */
class SellaciousModelListings extends SellaciousModelList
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
				'product_id',
				'product_sku',
				'product_title',
				'product_active',
				'created_by',
				'seller_company',
				'product_price',
				'listing_start',
				'listing_end',
				'stock',
				'language',
				'category_title',
				'variant_count',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Method to auto-populate the model state
	 *
	 * This method should only be called once per instantiation and is designed
	 * to be called on the first call to the getState() method unless the model
	 * configuration flag to ignore the request is set.
	 *
	 * Note: Calling getState in this method will result in recursion
	 *
	 * @param   string  $ordering   An optional ordering field
	 * @param   string  $direction  An optional direction (asc|desc)
	 *
	 * @return  void
	 *
	 * @since   12.2
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		$productId = $this->app->input->getInt('product_id');

		if ($productId)
		{
			$this->app->setUserState($this->context . '.filter.search', 'id:' . $productId);

			JUri::getInstance()->delVar('product_id');
		}

		parent::populateState($ordering, $direction);

		$config       = ConfigHelper::getInstance('com_sellacious');
		$seller_uid   = $this->state->get('filter.seller_uid');
		$multi_seller = $config->get('multi_seller', 0);

		if (!$multi_seller && !$seller_uid)
		{
			// Removed force selection of default seller when multi-seller is off. Now it will be a fallback if not filtered by
			$seller_uid = $config->get('default_seller');

			$this->state->set('filter.seller_uid', $seller_uid);
		}

		$this->state->set('layout', $this->app->input->get('layout'));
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
			$canDo = AccessHelper::getAllowed('com_sellacious');

			if (!$canDo->some(array('listing.list', 'listing.list.product.own')))
			{
				$form->removeField('seller_uid', 'filter');
			}

			$defLanguage = JFactory::getLanguage();
			$tag         = $defLanguage->getTag();
			$languages   = JLanguageHelper::getContentLanguages();

			$languages = array_filter($languages, function ($item) use ($tag) { return ($item->lang_code != $tag); });

			if (!count($languages))
			{
				$form->removeField('language', 'filter');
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
	 * @return  false|stdClass[]  An array of data items on success, false on failure.
	 *
	 * @since   2.4.0
	 */
	public function getItems()
	{
		try
		{
			return $this->getCacheItems();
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
	 * @return  integer  The total number of items available in the data set.
	 *
	 * @since   2.4.0
	 */
	public function getTotal()
	{
		// We have to use cache for published and unpublished items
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
	 * Get list items from cache
	 *
	 * @return   stdClass[]
	 *
	 * @throws   Exception
	 *
	 * @since    2.4.0
	 */
	public function getCacheItems()
	{
		$this->loader = new ProductsCacheReader;

		$columns = array(
			'product_id',
			'seller_uid',
			'manufacturer_id',
			'category',
			'product_sku',
			'product_type',
			'seller_username',
			'seller_currency',
			'seller_active',
			'seller_store',
			'seller_mobile',
			'seller_email',
			'seller_name',
			'is_selling',
			'is_listed',
			'product_active',
			'product_title',
			'variant_count',
			'spl_category',
			'listing_active',
			'listing_start',
			'listing_end',
			'stock_capacity',
			'stock',
			'over_stock',
			'order_units',
			'pricing_type',
			'sales_price',
			'range_min_price',
			'range_max_price',
			'product_rating',
			'order_count',
			'product_price',
			'seller_company',
			'owner_uid',
			'language',
			'quantity_min'
		);

		$this->loader->addSelect(new SelectField('variant_id'), true);

		foreach ($columns as $column)
		{
			$this->loader->addSelect(new SelectField($column));
		}

		$this->loader->filterValue('variant_id', 0);

		$this->filterSearch($this->loader);

		$ordering = $this->getState('list.fullordering', 'listing_start DESC');
		$parts    = explode(' ', trim($ordering));

		if ($parts && $parts[0] !== '')
		{
			$dir = isset($parts[1]) && strtoupper($parts[1]) === 'DESC' ? TableSort::SORT_DESC : TableSort::SORT_ASC;

			$this->loader->addSort(new TableSort($parts[0], $dir));
		}

		$items = $this->loader->getItems($this->getStart(), $this->getState('list.limit'));

		$items = $this->processList($items);

		return $items;
	}

	/**
	 * Filter the list query by search text and other filters
	 *
	 * @param   ProductsCacheReader  $loader
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function filterSearch($loader)
	{
		$search     = $this->getState('filter.search');
		$categoryId = $this->getState('filter.category');

		if ($search)
		{
			if (stripos($search, 'id:') === 0)
			{
				$loader->filterValue('product_id', (int) substr($search, 3));
			}
			else
			{
				$db    = $this->getDbo();
				$query = $db->getQuery(true);
				$words = array_filter(explode(' ', $search));

				$barcodeTypes = $this->helper->product->getAllowedBarcodeTypes(array($categoryId), true);
				$barcodeTable = SellaciousTable::getInstance('PvsBarcodes');

				if (stripos(strtolower($search), 'sku:') === 0)
				{
					$where = 'local_sku LIKE ' . substr($search, 4);
				}
				elseif (stripos(strtolower($search), 't:') === 0)
				{
					$where = 'title LIKE ' . substr($search, 2);
				}
				else
				{
					$where = array();

					foreach ($words as $keyword)
					{
						$pattern = $db->q('%' . $db->escape($keyword, true) . '%', false);
						$values  = array($pattern, 'a.title', 'a.local_sku', 'a.manufacturer_sku');
						$like    = '(%2$s LIKE %1$s OR %3$s LIKE %1$s OR %4$s LIKE %1$s';

						if ($barcodeTypes)
						{
							$i = 5;

							foreach ($barcodeTypes as $barcodeType)
							{
								$parts = explode('_', $barcodeType);

								if (count($parts) == 1 || $parts[0] == 'product')
								{
									$barcodeType = count($parts) > 1 ? $parts[1] : $parts[0];

									$like     .= ' OR %' . $i . '$s LIKE %1$s';
									$values[] = 'b.' . $barcodeType;
									$i++;
								}
							}
						}

						$like    .= ')';
						$where[] = vsprintf($like, $values);
					}
				}

				$query->select('a.id')->from($db->qn('#__sellacious_products', 'a'))->where($where);

				if ($barcodeTypes)
				{
					$query->join('left', $db->qn($barcodeTable->getTableName(), 'b') . ' ON b.product_id = a.id AND b.seller_uid = 0 AND b.variant_id = 0');
				}

				$pks = (array) $db->setQuery($query)->loadColumn();
				$pks = array_map('intval', $pks);

				$loader->addFilter(new FilterElement('in', 'product_id', $pks));
			}
		}

		// Filter by price display
		$pricing_type = $this->getState('filter.pricing_type');

		if ($pricing_type)
		{
			$loader->filterValue('pricing_type', $pricing_type);
		}

		// Filter by selling state
		$selling = $this->getState('list.selling');

		if (is_numeric($selling))
		{
			if ($selling == -1)
			{
				$loader->filterValue('is_listed', 0);
			}
			else
			{
				$loader->filterValue('is_selling', (int) $selling);
			}
		}

		// Filter by published state
		$state = $this->getState('filter.state');

		if (is_numeric($state))
		{
			$loader->filterValue('product_active', (int) $state);
		}
		else
		{
			$loader->filterValue('product_active', array(0, 1));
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

		// Filter by type
		if ($type = $this->getState('filter.type'))
		{
			$loader->filterValue('product_type', $type);
		}

		// Filter by product id
		if ($pid = $this->getState('filter.product_id'))
		{
			$loader->filterValue('product_id', $pid);
		}

		// Filter by manufacturer
		if ($manufacturerId = $this->getState('filter.manufacturer'))
		{
			$loader->filterValue('manufacturer_id', (int) $manufacturerId);
		}

		// Filter by access
		$me    = JFactory::getUser();
		$canDo = AccessHelper::getAllowed('com_sellacious');
		$uid   = $this->getState('filter.seller_uid');

		if ($canDo->get('listing.list'))
		{
			if ($uid)
			{
				$loader->addFilter(new FilterElement('=', 'seller_uid', $uid));
			}
		}
		elseif ($canDo->get('listing.list.product.own'))
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			$or = new FilterSet('or');

			$or->addElement(new FilterElement('=', 'owner_uid', $me->id));

			if ($config->getBool('manufacturer_allow_manage'))
			{
				$or->addElement(new FilterElement('=', 'manufacturer_id', $me->id));
			}

			if ($canDo->get('listing.list.own'))
			{
				$or->addElement(new FilterElement('=', 'seller_uid', $me->id));
			}

			$loader->addFilter($or);

			if ($uid)
			{
				$loader->addFilter(new FilterElement('=', 'seller_uid', $uid));
			}
		}
		elseif ($canDo->get('listing.list.own'))
		{
			$loader->addFilter(new FilterElement('=', 'seller_uid', $me->id));
		}
		else
		{
			$loader->fallacy();
		}

		// Filter by language
		if ($lang = $this->getState('filter.language'))
		{
			$loader->addFilter(new FilterElement('=', 'language', $lang));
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
		if ($items)
		{
			$g_currency = $this->helper->currency->getGlobal('code_3');

			foreach ($items as &$item)
			{
				// New cache vars mapping as quick fix
				if (!isset($item->category_ids) && property_exists($item, 'category'))
				{
					$cats = (is_string($item->category) ? json_decode($item->category, true) : (array) $item->category) ?: array();

					$item->categories      = array_keys($cats);
					$item->category_ids    = implode(',', $item->categories);
					$item->category_titles = array_values($cats);
				}
				else
				{
					$item->categories      = explode(',', $item->category_ids);
					$item->category_titles = explode('|:|', $item->category_titles);
				}

				if (!isset($item->spl_category_titles) && property_exists($item, 'spl_category'))
				{
					$cat2 = (is_string($item->spl_category) ? json_decode($item->spl_category, true) : (array) $item->spl_category) ?: array();

					$item->spl_categories      = array_keys($cat2);
					$item->spl_category_titles = array_values($cat2);
				}
				else
				{
					$item->spl_categories = array();
				}

				if (!isset($item->code))
				{
					$item->code = $this->helper->product->getCode($item->product_id, 0, $item->seller_uid);
				}

				$prices_adv = isset($item->advance_prices) ? $item->advance_prices : array();
				$prices_adv = is_string($prices_adv) ? json_decode($prices_adv, true) : $prices_adv;

				$item->owned_by             = $item->owner_uid;
				$item->title                = $item->product_title;
				$item->local_sku            = $item->product_sku;
				$item->type                 = $item->product_type;
				$item->state                = $item->product_active;
				$item->listing_publish_up   = $item->listing_start;
				$item->listing_publish_down = $item->listing_end;
				$item->advance_prices       = (array) $prices_adv;

				// Translate categories
				if ($item->language)
				{
					$categoryTitles = array();

					foreach ($item->categories as $key => $category)
					{
						$transCategory        = new stdClass;
						$transCategory->id    = $category;
						$transCategory->title = $item->category_titles[$key];

						$this->helper->translation->translateRecord($transCategory, 'sellacious_categories', $item->language);

						$categoryTitles[] = $transCategory->title;
					}

					$item->category_titles = $categoryTitles;
				}

				if (!$item->seller_currency)
				{
					$item->seller_currency = $g_currency;
				}

				if (!isset($item->order_count))
				{
					$item->order_count = $this->helper->order->getOrderCount($item->product_id, 0, $item->seller_uid);
					$item->order_units = $this->helper->order->getOrderCount($item->product_id, 0, $item->seller_uid, true);
				}
			}
		}

		return $items;
	}
}
