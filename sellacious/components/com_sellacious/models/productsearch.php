<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Database\Table\Sort\TableSort;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of products search result
 *
 * @since  2.4.0
 */
class SellaciousModelProductSearch extends SellaciousModelList
{
	/**
	 * @var   ProductsCacheReader
	 *
	 * @since   2.4.0
	 */
	protected $loader;

	/**
	 * @var  int[]
	 *
	 * @since   2.4.0
	 */
	protected $matchedFullIds = array();

	/**
	 * Constructor
	 *
	 * @param   array  $config  An optional associative array of configuration settings
	 *
	 * @see     JControllerLegacy
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'product_id',
				'product_title',
				'seller_count',
				'range_min_price',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Method to get an array of data items.
	 *
	 * @return  mixed  An array of data items on success, false on failure.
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

		return parent::getTotal();
	}

	/**
	 * Get list items from products cache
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
		$cols         = array(
			'product_id',
			'product_title',
			'owner_uid',
			'manufacturer_id',
			'product_sku',
			'product_type',
			'product_active',
			'category',
			'language'
		);

		$this->loader->addSelect(SelectField::all($cols));
		$this->loader->addSelect(new SelectField('seller_uid', 'seller_uids', 'GROUP_CONCAT'));
		$this->loader->addSelect(new SelectField('MIN(NULLIF(range_min_price, 0))', 'range_min_price_all'));
		$this->loader->addSelect(new SelectField('MAX(NULLIF(range_max_price, 0))', 'range_max_price_all'));
		$this->loader->addSelect(new SelectField('SUM(NULLIF(is_selling, 0))', 'seller_count_all'));
		$this->loader->filterValue('variant_id', 0);
		$this->loader->addGroupBy($cols);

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
	 * Method to get listings for the product
	 *
	 * @param   int    $productId   Product Id
	 * @param   array  $sellerUids  Seller user ids
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getProductListings($productId, $sellerUids = array())
	{
		$loader = new ProductsCacheReader;
		$loader->filterValue('variant_id', 0);
		$loader->filterValue('product_id', (int) $productId);
		$loader->filterValue('is_selling', 1);

		if ($sellerUids)
		{
			$or         = new FilterSet('or');
			$sellerUids = is_string($sellerUids) ? explode(',', $sellerUids) : $sellerUids;

			foreach ($sellerUids as $sellerUid)
			{
				$or->addElement(new FilterElement('=', 'seller_uid', $sellerUid));
			}

			$loader->addFilter($or);
		}

		$loader->addSort(new TableSort('is_visible', TableSort::SORT_DESC));

		$items = $loader->getItems();

		foreach ($items as $item)
		{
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
		}

		return $items;
	}

	/**
	 * Filter the list query by search text and other filters
	 *
	 * @param   ProductsCacheReader  $loader  The Product cache storage reader
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function filterSearch($loader)
	{
		$search  = $this->getState('filter.search');
		$fallacy = true;

		if ($search)
		{
			$config              = ConfigHelper::getInstance('com_sellacious');
			$words               = array_filter(explode(' ', $search));
			$productUniqueFields = $this->getState('filter.product_unique_fields');
			$productUniqueFields = $productUniqueFields ?: $config->getArray('product_unique_fields', array());

			if (stripos($search, 'id:') === 0)
			{
				$loader->filterValue('product_id', (int) substr($search, 3));
			}
			elseif ($words && $productUniqueFields)
			{
				// Filter by unique fields
				$db     = $this->getDbo();
				$query  = $db->getQuery(true);
				$whereP = array();
				$whereB = array();
				$pks    = array();

				$matchedFullP     = array();
				$matchedFullB     = array();
				$orderByP         = array();
				$orderByB         = array();
				$hasBarcodeFields = false;
				$barcodeTable     = SellaciousTable::getInstance('PvsBarcodes');

				foreach ($words as $keyword)
				{
					$pattern = $db->q('%' . $db->escape($keyword, true) . '%', false);
					$likeP   = array();
					$likeB   = array();
					$valuesP = array($pattern);
					$valuesB = array($pattern);
					$i       = 2;
					$j       = 2;

					foreach ($productUniqueFields as $productUniqueField)
					{
						$parts = explode('.', $productUniqueField);

						if (isset($parts[2]) && $parts[1] == 'barcodes' && ($parts[0] == 'basic' || $parts[0] == 'seller'))
						{
							$hasBarcodeFields = true;
							$str              = 'a.' . $parts[2];
							$valuesB[]        = $str;
							$likeB[]          = ($parts[0] == 'seller'
									? 'a.seller_uid > 0 AND '
									: 'a.seller_uid = 0 AND ') . ('%' . $j . '$s LIKE %1$s');

							if (!isset($matchedFullB[$str]))
							{
								$matchedFullB[$str] = $str . ' = ' . $db->q($search);
								$orderByB[]         = $str . ' = ' . $db->q($search);
							}

							$j++;
						}
						elseif ($parts[0] == 'basic')
						{
							$str       = 'a.' . $parts[1];
							$valuesP[] = $str;
							$likeP[]   = '%' . $i . '$s LIKE %1$s';

							if (!isset($matchedFullP[$str]))
							{
								$matchedFullP[$str] = $str . ' = ' . $db->q($search);
								$orderByP[]         = $str . ' = ' . $db->q($search);
							}

							$i++;
						}
					}

					if ($likeP)
					{
						$whereP[] = vsprintf('(' . implode(' OR ', $likeP) . ')', $valuesP);
					}

					if ($likeB)
					{
						$prefix   = count($likeB) > 1 ? '(' : '';
						$suffix   = count($likeB) > 1 ? ')' : '';
						$whereB[] = vsprintf($prefix . '(' . implode($suffix . ' OR ' . $prefix, $likeB) . ')' . $suffix, $valuesB);
					}
				}

				// Find in products
				if ($whereP)
				{
					$query->select('a.id')->from($db->qn('#__sellacious_products', 'a'))->where($whereP);

					if ($matchedFullP)
					{
						$query->select('(' . implode(' OR ', $matchedFullP) . ') as matched_full');
					}

					// Results that are a complete match should appear first
					if ($orderByP)
					{
						$orderP = 'CASE';

						foreach ($orderByP as $o)
						{
							$orderP .= ' WHEN ' . $o . ' THEN 1';
						}

						$orderP .= ' ELSE 2 END';

						$query->order($orderP);
					}

					$products = (array) $db->setQuery($query)->loadObjectList();

					foreach ($products as $product)
					{
						$pks[] = $product->id;

						if (isset($product->matched_full) && $product->matched_full)
						{
							$this->matchedFullIds[] = $product->id;
						}
					}
				}

				// Find in barcodes
				if ($hasBarcodeFields && $whereB)
				{
					$query->clear();
					$query->select('a.product_id, a.variant_id')
						->from($db->qn($barcodeTable->getTableName(), 'a'))->where($whereB);

					if ($matchedFullB)
					{
						$query->select('(' . implode(' OR ', $matchedFullB) . ') as matched_full');
					}

					// Results that are a complete match should appear first
					if ($orderByB)
					{
						$orderB = 'CASE';

						foreach ($orderByB as $o)
						{
							$orderB .= ' WHEN ' . $o . ' THEN 1';
						}

						$orderB .= ' ELSE 2 END';

						$query->order($orderB);
					}

					$results        = $db->setQuery($query)->loadObjectList();
					$productIds     = array();
					$variantIds     = array();
					$variantProdIds = array();

					foreach ($results as $result)
					{
						$productIds[] = $result->product_id;
						$variantIds[] = $result->variant_id;

						if (isset($result->matched_full) && $result->matched_full)
						{
							$this->matchedFullIds[] = $result->product_id;
						}
					}

					if ($variantIds)
					{
						$variantProdIds = $this->helper->variant->loadColumn(array('list.select' => 'a.product_id', 'id' => $variantIds));
					}

					$pks = array_merge($pks, $productIds, $variantProdIds);
				}

				if ($pks)
				{
					$pks = array_unique(array_map('intval', $pks));

					$loader->addFilter(new FilterElement('in', 'product_id', $pks));

					// Results that are a complete match should appear first
					if ($this->matchedFullIds)
					{
						$order = 'CASE';

						foreach ($this->matchedFullIds as $matchedFullId)
						{
							$order .= ' WHEN product_id = ' . $matchedFullId . ' THEN 1';
						}

						$order .= ' ELSE 2 END';

						$loader->addSort(new TableSort($order));
					}

					$fallacy = false;
				}
			}
		}

		if ($fallacy)
		{
			// No results if search is not entered
			$loader->fallacy();
		}

		$loader->filterValue('product_active', 1);
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items  The list of all items that are retrieved and need to be processed
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function processList($items)
	{
		/**
		 * @var  $item->owned_by
		 * @var  $item->product_id
		 * @var  $item->seller_uid
		 * @var  $item->seller_uids
		 * @var  $item->code
		 * @var  $item->full_match
		 * @var  $item->type
		 * @var  $item->title
		 * @var  $item->local_sku
		 * @var  $item->category_ids
		 * @var  $item->language
		 * @var  $item->category_titles
		 * @var  $item->seller_listings
		 * @var  $item->listing_show_spl_category
		 * @var  $item->seller_count
		 * @var  $item->range_min_price
		 * @var  $item->range_max_price
		 */
		if ($items)
		{
			foreach ($items as $item)
			{
				$item->seller_uid                = explode(',', $item->seller_uids)[0];
				$item->full_match                = in_array($item->product_id, $this->matchedFullIds);
				$item->seller_listings           = $this->getProductListings($item->product_id, $item->seller_uids);
				$item->listing_show_spl_category = false;

				foreach ($item->seller_listings as $sellerListing)
				{
					if ($sellerListing->spl_categories)
					{
						$item->listing_show_spl_category = true;
						break;
					}
				}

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

				if (!isset($item->code))
				{
					$item->code = $this->helper->product->getCode($item->product_id, 0, $item->seller_uid);
				}

				$pricesAdv = isset($item->advance_prices) ? $item->advance_prices : array();
				$pricesAdv = is_string($pricesAdv) ? json_decode($pricesAdv, true) : $pricesAdv;

				$item->owned_by       = $item->owner_uid;
				$item->title          = $item->product_title;
				$item->local_sku      = $item->product_sku;
				$item->type           = $item->product_type;
				$item->state          = $item->product_active;
				$item->advance_prices = (array) $pricesAdv;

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
			}
		}

		return $items;
	}
}
